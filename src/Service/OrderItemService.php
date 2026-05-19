<?php
namespace App\Service;

use App\Dto\Order\AddOrderDto;
use App\Dto\Order\OrderItemDto;
use App\Entity\OrderItems;
use App\Entity\Orders;
use App\Enum\ItemStatus;
use App\Enum\ItemType;
use App\Exception\HttpException;
use App\Repository\OrderItemsRepositoryInterface;
use App\Service\OrderItemServicesInterface;
use App\Service\KafkaProducerServiceInterface;
use Symfony\Component\Messenger\Transport\SetupableTransportInterface;

class OrderItemService implements OrderItemServicesInterface
{
    public function __construct(
        private OrderItemsRepositoryInterface $orderItemsRepository,
        private KafkaProducerServiceInterface $kafkaProducer,
        private float $commissionRate
    ){}

    public function addOrderItem(Orders $order, OrderItemDto $dto, ?ItemStatus $status): ?OrderItems
    {
        $orderItem = (new OrderItems())
        ->setOrderId($order)
        ->setServiceId($dto->service_id)
        ->setItemType(ItemType::from($dto->item_type))
        ->setTitle($dto->title)
        ->setQuantity($dto->quantity)
        ->setUnitPrice($dto->unit_price)
        ->setStatus($status ?? ItemStatus :: PENDING)
        ->setSellerProfileId($dto->seller_profile_id)
        ->setUpdatedAt(new \DateTimeImmutable());

        $this->orderItemsRepository->save($orderItem);

        return $orderItem;
        
    }


    public function getOrderItems(Orders $order)
    {
        return $this->orderItemsRepository->getOrderItemsByOrder($order);
    }

    public function cancelOrderItems(int $orderId, int $userId): void
    {
        $orderItems = $this->orderItemsRepository->cancelOrderItemsByOrderId($orderId);

        if (empty($orderItems)) {
            throw new HttpException('Order items not found', 404);
        }

        foreach ($orderItems as $item) {
            
            if ($item->getOrderId()->getBuyerId() !== $userId) {
                throw new HttpException('This order item does not belong to you.', 403);
            }

            if ($item->getStatus() === ItemStatus::CANCELLED || $item->getStatus() === ItemStatus::REFUNDED) {
                continue; // Skip already cancelled items
            }

            if (in_array($item->getStatus(), [ItemStatus::PENDING])) {
                $item->setStatus(ItemStatus::CANCELLED);
                $item->setUpdatedAt(new \DateTimeImmutable());
                $this->orderItemsRepository->save($item);

            } else {
                throw new HttpException('Order item cannot be cancelled', 422);
            }
        }
    }

    public function cancelOrderItem(int $orderItemId, int $userId): void
    {
        $orderItem = $this->orderItemsRepository->cancelOrderItemById($orderItemId);
        
        if (!$orderItem) {
            throw new HttpException('Order item not found', 404);
        }

        // Ownership check: either the seller or the buyer can cancel
        $buyerId = $orderItem->getOrderId()->getBuyerId();
        $sellerId = $orderItem->getSellerProfileId();
        if ($userId !== $buyerId && $userId !== $sellerId) {
            throw new HttpException('This order item does not belong to you.', 403);
        }

        if ($orderItem->getStatus() === ItemStatus::CANCELLED) {
            throw new HttpException('Order item already cancelled', 422);
        }

        if (in_array($orderItem->getStatus(), [ItemStatus::PENDING, ItemStatus::PROCESSING])) {
            $orderItem->setStatus(ItemStatus::CANCELLED);
            $orderItem->setUpdatedAt(new \DateTimeImmutable());
            $this->orderItemsRepository->save($orderItem);
        } elseif ($orderItem->getStatus() === ItemStatus::COMPLITED) {
            throw new HttpException('Order item cannot be cancelled', 422);
        }
    }

    public function getOrderItemsBySellerId(int $sellerId, ?string $status, ?string $search, int $page) : array
    {
        $orderItems = $this->orderItemsRepository->getSellerOrderItemsBySellerId($sellerId, $status, $search, $page);
        $total = $this->orderItemsRepository->countSellerOrderItemsBySellerId($sellerId, $status, $search);
        if($total == 0) {
            $pages = 1;
        }else {
            $pages = ceil($total / 10);
        }

        return [
            'orderItems' => $orderItems,
            'pages' => $pages,
        ];

    }

    

    /*public function cancelOrderItemBySeller(int $orderItemId, int $userId, int $sellerId) : void
    {
        $orderItem = $this->orderItemsRepository->getOneItemOfTheUser($orderItemId, $userId, $sellerId);
        if(!$orderItem) {
            throw new HttpException('Order item not found', 404);
        } 

        if($orderItem->getStatus() == ItemStatus::PROCESSING) {
            throw new HttpException('Order item already accepted', 422);
        }

        if($orderItem->getStatus() == ItemStatus::PENDING || $orderItem->getStatus() == ItemStatus::PROCESSING) {
            $orderItem->setStatus(ItemStatus::CANCELLED);
            $this->orderItemsRepository->save($orderItem);
        }
        else {
            throw new HttpException('Order item cannot be accepted', 422);
        }
    }*/

    public function countTheNumberOfItemsInOrder(int $orderId) : int
    {
        return $this->orderItemsRepository->countTheNumberOfItemsInOrder($orderId);
    }

    public function countTheNumberOfItemsInOrderByStatus(int $orderId, ItemStatus $status) : int
    {
        return $this->orderItemsRepository->countTheNumberOfItemsInOrderByStatus($orderId, $status);
    }

    public function getOrderItemBySellerId(int $id, int $sellerId) 
    {
        return $this->orderItemsRepository->getOrderItemBySellerId($id, $sellerId,);
    }

    public function modifyOrderItemStatus(int $orderId, int $id, int $userId, ItemStatus $status) 
    {
        $orderItem = $this->orderItemsRepository->getOrderItemByUser($orderId, $id, $userId);
        
        if(!$orderItem) {
            throw new HttpException('Order item not found', 404);
        }
        if($orderItem->getStatus() == ItemStatus::PENDING) {
            $orderItem->setStatus($status);
            $orderItem->setUpdatedAt(new \DateTimeImmutable());
            $this->orderItemsRepository->save($orderItem);
            
            /*if($status === ItemStatus::REJECTED){
            $this->kafkaProducer->send('item.refunded', [
                'itemId' => $orderItem->getId(),
                'totalAmount' => $orderItem->getUnitPrice() * $orderItem->getQuantity(),
                'freelancerId' => $orderItem->getSellerProfileId(),
                'clientId' => $orderItem->getOrderId()->getBuyerId()
            ]);
        }*/
        }
        else {
            throw new HttpException('Order item cannot be accepted', 422);
        }
        
    }

    public function modifyOrderItemStatusWithCondition(int $orderId, int $id, int $userId, ItemStatus $status, ItemStatus $condition) 
    {
        $orderItem = $this->orderItemsRepository->getOrderItemByUser($orderId, $id, $userId);
        
        if(!$orderItem) {
            throw new HttpException('Order item not found', 404);
        }
        if($orderItem->getStatus() == $condition) {
            $orderItem->setStatus($status);
            $orderItem->setUpdatedAt(new \DateTimeImmutable());
            $this->orderItemsRepository->save($orderItem);
        }
        else {
            throw new HttpException('Order item cannot be accepted', 422);
        }
    }

    public function getSellerStatistics(int $userId): array
    {
        return $this->orderItemsRepository->getSellerStatistics($userId);
    }

    public function getClientStatistics(int $userId): array
    {
        return $this->orderItemsRepository->getClientStatistics($userId);
    }

    public function getGraphData(int $userId, int $year): array
    {
        return $this->orderItemsRepository->monthlyEarnings($userId, $year);
    }

    public function getAllOrderItems(?int $userId, ?string $status, ?int $freelancerId, ?int $itemId, ?string $itemName, int $page) : array
    {
        $result = $this->orderItemsRepository->getAllOrderItems($userId, $status, $freelancerId, $itemId, $itemName, $page);
        $total = $this->orderItemsRepository->countAllOrderItems($userId, $status, $freelancerId, $itemId, $itemName);
        if($total == 0) {
            $pages = 1;
        }else {
            $pages = ceil($total / 10);
        }
        return [
            'orderItems' => $result,
            'pages' => $pages,
        ];
    }

    public function getOrderItemsById(int $id): array
    {
        return $this->orderItemsRepository->getOrderItemsById($id);
    }

    public function modifyOrderItemStatusById(int $orderItemId, ItemStatus $status)
    {
        $this->orderItemsRepository->modifyOrderItemStatusById($orderItemId, $status);
        $orderItem = $this->orderItemsRepository->getOrderItemsById($orderItemId)[0];
        if($status === ItemStatus::PAID){
            $this->kafkaProducer->send('item.paid', [
                'itemId' => $orderItem['id'],
                'totalAmount' => $orderItem['unit_price'] * $orderItem['quantity']*(1 - $this->commissionRate ),
                'freelancerId' => $orderItem['seller_profile_id'],
                'clientId' => $orderItem['buyer_id'],
                'commission_rate' => $this->commissionRate
            ]);
        }
        if($status === ItemStatus::REFUNDED){
            $this->kafkaProducer->send('item.refunded', [
                'itemId' => $orderItem['id'],
                'totalAmount' => $orderItem['unit_price'] * $orderItem['quantity'],
                'freelancerId' => $orderItem['seller_profile_id'],
                'clientId' => $orderItem['buyer_id']
            ]);
        }
    }

    public function getOrderItemsWithAllDetailsById(int $id) : array
    {
        return $this->orderItemsRepository->getOrderItemsWithAllDetailsById($id);
    }

    public function getAdminStatistics()
    {
        return [
            'data' => $this->orderItemsRepository->getAdminStatistics(),
            'totalItems' => $this->orderItemsRepository->countOrderItems(),
            'totalRevenue' => $this->orderItemsRepository->countRevenu(),
        ];
    }

    public function getAdminGraph(?int $year)
    {
        return $this->orderItemsRepository->getAdminGraph($year);
    }

    public function countOrderItems(): int
    {
        return $this->orderItemsRepository->countOrderItems();
    }
    public function countRevenu(): float
    {
        return $this->orderItemsRepository->countRevenu();
    }

}