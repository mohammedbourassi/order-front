<?php

namespace App\Service;

use App\Dto\Order\AddOrderDto;
use App\Entity\Orders;
use App\Enum\ItemStatus;
use App\Enum\OrderStatus;
use App\Enum\ProductType;
use App\Exception\HttpException;
use App\Repository\OrdersRepositoryInterface;
use App\Service\OrderServiceInterface;
use Doctrine\ORM\EntityManagerInterface;

class OrderService implements OrderServiceInterface
{
    public function __construct( 
         private OrdersRepositoryInterface $ordersRepository,
         private OrderItemServicesInterface $orderItemService,
         private EntityManagerInterface $entityManager,
         private KafkaProducerServiceInterface $kafkaProducer
     ){}

     public function createOrder(int $userId): Orders
     {
        $order = (new Orders())
        ->setBuyerId($userId)
        ->setTotalAmount(0)
        ->setStatus(OrderStatus::PENDING)
        ->setCreatedAt(new \DateTimeImmutable());
        return $order;
     }

     public function placeOrder(int $userId, AddOrderDto $dto): void
      {
         // Start transaction
         $this->entityManager->beginTransaction();

         try {

            
            $order = $this->createOrder($userId);
            
            $this->saveOrder($order);

            $totalAmount = 0;

            foreach ($dto->cart as $item) {  
                  $orderItem = $this->orderItemService->addOrderItem($order, $item, ItemStatus::PENDING); 
                  $totalAmount = $totalAmount + $orderItem->getUnitPrice() * $orderItem->getQuantity();                
            }

            
            $order->setTotalAmount($totalAmount);
            $this->saveOrder($order);

            $this->entityManager->flush(); 
            $this->entityManager->commit();
            
            $this->kafkaProducer->send('order.created', [
                'orderId' => $order->getId(),
                'userId' => $userId,
                'totalAmount' => $totalAmount
            ]);
         } catch (\Exception $e) {
            
            $this->entityManager->rollback();
            throw $e;
         }
      }
     public function saveOrder(Orders $order)
     {
        $this->ordersRepository->save($order);
     }

     public function getOrders(int $userId, int $page) : array
     {
        return $this->ordersRepository->getOrders($userId, $page);
     }

     public function getOrder(int $orderId, int $userId) : array
     {
        $order = $this->ordersRepository->findOrderFullByUser($orderId, $userId);
        if (!$order) {
            throw new HttpException('Order not found', 404);
        }
        return $order;
     }

     public function countOrdersByUserId(int $userId): int
     {
        return $this->ordersRepository->countOrdersByUserId($userId);
     }

     public function findOrderById(int $orderId) : ?Orders
     {
        $order = $this->ordersRepository->findOrderById($orderId);
        if (!$order) {
            throw new HttpException('Order not found', 404);
        }
        return $order;
     }

     public function modifyOrderStatus(int $orderId, OrderStatus $status)
     {
        $order = $this->findOrderById($orderId);
        $order->setStatus($status);
        $this->ordersRepository->save($order);
     }


     public function cancelOrder(int $orderId, int $userId)
     {
        $order = $this->findOrderById($orderId);
        if (!$order || $order->getBuyerId() !== $userId) {
            throw new HttpException('Order not found or does not belong to user', 404);
         }
        if($order->getStatus() == OrderStatus::CANCELLED ){
            throw new HttpException('Order is already cancelled', 422);
         }
        if($order->getStatus() == OrderStatus::PENDING){
            $order->setStatus(OrderStatus::CANCELLED);
            $this->ordersRepository->save($order);
            $this->orderItemService->cancelOrderItems($orderId, $userId);
        }
        else{
            throw new HttpException('Order cannot be cancelled', 422);
        }
     }

     public function acceptOrder(int $orderId)
     {
        $order = $this->findOrderById($orderId);
        if($order->getStatus() == OrderStatus::PENDING){
            $order->setStatus(OrderStatus::PROCESSING);
            $this->ordersRepository->save($order);
        }
        else{
            throw new HttpException('Order cannot be accepted', 422);
        }
     }

     public function deleteOrder(Orders $order)
     {
        $this->ordersRepository->remove($order, true);
     }
   
     public function updateStatusBasedOnItems(int $orderId): void
    {
        $order = $this->findOrderById($orderId);
        
        $totalItems = $this->orderItemService->countTheNumberOfItemsInOrder($orderId);
        $cancelledItems = $this->orderItemService->countTheNumberOfItemsInOrderByStatus($orderId, ItemStatus::CANCELLED);

        if ($totalItems === $cancelledItems) {
            $order->setStatus(OrderStatus::CANCELLED);
        } else {
            $order->setStatus(OrderStatus::PROCESSING);
        }

        $this->saveOrder($order);
    }

    public function cancelOrderItem(int $orderId, int $orderItemId, int $userId): void
    {
        $this->orderItemService->cancelOrderItem($orderItemId, $userId);
        $this->updateStatusBasedOnItems($orderId);
    }

    

    public function getOrderById(int $id)
    {
        return $this->ordersRepository->getOrdersWithItems($id);
    }

    public function getOrdersOfUser(int $userId)
    {
        return $this->ordersRepository->getOrdersOfUser($userId);
    }
    
    public function getClientStatistics(int $userId)
    {
        return $this->ordersRepository->getClientStatistics($userId);

    }

}