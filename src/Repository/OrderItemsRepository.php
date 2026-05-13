<?php

namespace App\Repository;

use App\Entity\OrderItems;
use App\Entity\Orders;
use App\Enum\ItemStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Order;
use Doctrine\Persistence\ManagerRegistry;
use App\Repository\OrderItemsRepositoryInterface;

/**
 * @extends ServiceEntityRepository<OrderItems>
 */
class OrderItemsRepository extends ServiceEntityRepository implements OrderItemsRepositoryInterface
{
    private float $commissionRate;

    public function __construct(ManagerRegistry $registry, float $commissionRate)
    {
        parent::__construct($registry, OrderItems::class);
        $this->commissionRate = $commissionRate;
    }

//    /**
//     * @return OrderItems[] Returns an array of OrderItems objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('o.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?OrderItems
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
    public function save(OrderItems $entity, bool $flush = true): void
    {
        
        $this->getEntityManager()->persist($entity);
        
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function getSellerOrderItemsBySellerId(int $sellerId, ?string $status, ?string $search, int $page) : array
    {
        
        $qb = $this->createQueryBuilder('oi')
        ->select('oi.id, oi.item_type, oi.service_id, oi.title, oi.unit_price, oi.quantity, oi.status, o.buyer_id, o.created_at')
        ->leftJoin('oi.order_id', 'o')
        ->andWhere('oi.seller_profile_id = :sellerId')
        ->orderBy('o.created_at', 'DESC')
        ->setParameter('sellerId', $sellerId);

        if ($status !== null && $status !== '' && $status !== 'ALL') {
            $qb->andWhere('oi.status = :status')
            ->setParameter('status', $status);
        }

        if ($search !== null && $search !== '') {
            $qb->andWhere('oi.title LIKE :search')
            ->setParameter('search', '%' . $search . '%');
        }

        $qb->setFirstResult(($page - 1) * 10)
        ->setMaxResults(10);
        

        return $qb->getQuery()->getArrayResult();
        

    }


    public function countTheNumberOfItemsInOrder(int $orderId) : int
    {
        return (int) $this->createQueryBuilder('oi')
        ->select('COUNT(oi.id)')
        ->andWhere('oi.order_id = :orderId')
        ->setParameter('orderId', $orderId)
        ->getQuery()
        ->getSingleScalarResult();
    }

    public function countTheNumberOfItemsInOrderByStatus(int $orderId, ItemStatus $status) : int
    {
        return (int) $this->createQueryBuilder('oi')
        ->select('COUNT(oi.id)')
        ->andWhere('oi.order_id = :orderId')
        ->andWhere('oi.status = :status')
        ->setParameter('orderId', $orderId)
        ->setParameter('status', $status)
        ->getQuery()
        ->getSingleScalarResult();
    }

    public function getOrderItemBySellerId(int $id, int $sellerId) : array
    {
        return $this->createQueryBuilder('oi')
        ->select('oi.id, oi.item_type, oi.service_id, oi.title, oi.unit_price, oi.quantity, oi.seller_profile_id, oi.status, o.buyer_id, o.created_at, o.id AS orderId')
        ->leftJoin('oi.order_id', 'o')
        ->andWhere('oi.id = :id') 
        ->andWhere('oi.seller_profile_id = :sellerId')
        ->setParameter('id', $id)
        ->setParameter('sellerId', $sellerId)
        ->getQuery()
        ->getOneOrNullResult();
    }

    public function getOrderItemByUser(int $orderId, int $id, int $userId): ?OrderItems
    {
        return $this->createQueryBuilder('oi')
            ->leftJoin('oi.order_id', 'o')
            ->andWhere('o.id = :orderId')
            ->andWhere('oi.id = :id')
            ->andWhere('oi.seller_profile_id = :userId') 
            ->setParameter('orderId', $orderId)
            ->setParameter('id', $id)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countSellerOrderItemsBySellerId(int $sellerId, ?string $status, ?string $search): int {
        $qb = $this->createQueryBuilder('oi')
            ->select('COUNT(oi.id)')
            ->andWhere('oi.seller_profile_id = :sellerId')
            ->setParameter('sellerId', $sellerId);

        if (!empty($status) && $status !== 'ALL') {
            $qb->andWhere('oi.status = :status')
            ->setParameter('status', $status);
        }

        if (!empty($search)) {
            $qb->andWhere('oi.title LIKE :search')
            ->setParameter('search', '%' . $search . '%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getSellerStatistics(int $userId): array
    {
        $qb = $this->createQueryBuilder('oi');

        // Total items
        $totalItems = (int) $qb->select('COUNT(oi.id)')
            ->andWhere('oi.seller_profile_id = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        // Total revenue
        $totalRevenue = (float) $this->createQueryBuilder('oi')
            ->select('SUM(oi.unit_price * oi.quantity)')
            ->andWhere('oi.seller_profile_id = :userId')
            ->andWhere('oi.status = :status')
            ->setParameter('status', ItemStatus::PAID)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        $unpaid = (float) $this->createQueryBuilder('oi')
            ->select('SUM(oi.unit_price * oi.quantity)')
            ->andWhere('oi.status IN (:statuses)')
            ->setParameter('statuses', ['PROCESSING', 'COMPLITED'])
            ->getQuery()
            ->getSingleScalarResult();


        // Items by status
        $statusCounts = $this->createQueryBuilder('oi')
            ->select('oi.status, COUNT(oi.id) as count')
            ->andWhere('oi.seller_profile_id = :userId')
            ->setParameter('userId', $userId)
            ->groupBy('oi.status')
            ->getQuery()
            ->getArrayResult();

        return [
            'totalItems' => $totalItems,
            'totalRevenue' => $totalRevenue,
            'statusCounts' => $statusCounts,
        ];
    }
    
    public function getClientStatistics(int $userId): array
    {
        $qb = $this->createQueryBuilder('oi');

        // Total revenue
        $totalPay = (float) $this->createQueryBuilder('oi')
            ->select('SUM(oi.unit_price * oi.quantity)')
            ->leftJoin('oi.order_id', 'o')
            ->andWhere('o.buyer_id = :userId')
            ->andWhere('oi.status != :status')
            ->setParameter('status', ItemStatus::REFUNDED)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
        
        $refunded = (float) $this->createQueryBuilder('oi')
            ->select('SUM(oi.unit_price * oi.quantity)')
            ->andWhere('oi.status IN (:statuses)')
            ->setParameter('statuses', ['REFUNDED'])
            ->getQuery()
            ->getSingleScalarResult();

        // Items by status
        $statusRefundedCounts = $this->createQueryBuilder('oi')
            ->select('oi.status, COUNT(oi.id) as count')
            ->leftJoin('oi.order_id', 'o')
            ->andWhere('o.buyer_id = :userId')
            ->andWhere('oi.status = :status')
            ->setParameter('status', ItemStatus::REFUNDED)
            ->setParameter('userId', $userId)
            ->groupBy('oi.status')
            ->getQuery()
            ->getArrayResult();

        return [
            
            'totalPay' => $totalPay,
            'statusRefundedCounts' => $statusRefundedCounts,
            'refundedAmount' => $refunded
        ];
    }


    public function monthlyEarnings(int $userId, int $year): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT 
                YEAR(updated_at) as year,
                MONTH(updated_at) as month,
                ROUND(
                    COALESCE(
                        SUM((unit_price * quantity) - (unit_price * quantity * :commission_rate)),
                        0
                    ),
                2) as total
            FROM order_items
            WHERE seller_profile_id = :userId
            AND status = :status
            AND YEAR(updated_at) = :year
            GROUP BY year, month
            ORDER BY month ASC
        ";

        return $conn->executeQuery($sql, [
            'userId' => $userId,
            'status' => ItemStatus::PAID->value,
            'year' => $year,
            'commission_rate' => $this->commissionRate
        ])->fetchAllAssociative();
    }

    public function getAllOrderItems(?int $userId, ?string $status, ?int $freelancerId, ?int $itemId, ?string $itemName, int $page): array
    {
        $qb = $this->createQueryBuilder('oi')
            ->select('oi.id, oi.item_type, oi.title, oi.unit_price, oi.status, oi.seller_profile_id, o.buyer_id')
            ->leftJoin('oi.order_id', 'o');

        
        if ($status === 'ALL') {
            $status = null;
        }

        if ($userId === 0) {
            $userId = null;
        }

        if ($freelancerId === 0) {
            $freelancerId = null;
        }

        if($itemId === 0) {
            $itemId = null;
        }

        if ($itemName !== null) {
            $qb->andWhere('LOWER(oi.title) LIKE LOWER(:itemName)')
            ->setParameter('itemName', '%' . $itemName . '%');
        }

        // ✅ Filters
        if ($userId !== null) {
            $qb->andWhere('o.buyer_id = :userId')
            ->setParameter('userId', $userId);
        }

        if ($status !== null && $status !== '') {
            $qb->andWhere('LOWER(oi.status) = LOWER(:status)') // ✅ avoids case issues
            ->setParameter('status', $status);
        }

        if ($freelancerId !== null) {
            $qb->andWhere('oi.seller_profile_id = :freelancerId')
            ->setParameter('freelancerId', $freelancerId);
        }

        if ($itemId !== null) {
            $qb->andWhere('oi.id = :itemId')
            ->setParameter('itemId', $itemId);
        }

        // ✅ Pagination safety
        $page = max(1, $page);

        $qb->orderBy('o.created_at', 'DESC')
        ->setFirstResult(($page - 1) * 10)
        ->setMaxResults(10);

        return $qb->getQuery()->getArrayResult();
    }


    public function countAllOrderItems(?int $userId, ?string $status, ?int $freelancerId, ?int $itemId, ?string $itemName) : int
    {
        $qb = $this->createQueryBuilder('oi')
        ->select('COUNT(oi.id)')
        ->leftJoin('oi.order_id', 'o');
        
        
        if ($userId) {
            $qb->andWhere('o.buyer_id = :userId')
            ->setParameter('userId', $userId);
        }

        if ($status) {
            $qb->andWhere('oi.status = :status')
            ->setParameter('status', $status);
        }

        if ($freelancerId) {
            $qb->andWhere('oi.seller_profile_id = :freelancerId')
            ->setParameter('freelancerId', $freelancerId);
        }

        if ($itemId) {
            $qb->andWhere('oi.id = :itemId')
            ->setParameter('itemId', $itemId);
        }

        if($itemName) {
            $qb->andWhere('LOWER(oi.title) LIKE LOWER(:itemName)')
            ->setParameter('itemName', '%' . $itemName . '%');
        }

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function getOrderItemsById(int $id) : array
    {
        return $this->createQueryBuilder('oi')
        ->select('oi.id, oi.item_type, oi.service_id, oi.title, oi.unit_price, oi.quantity, oi.status, oi.seller_profile_id, o.buyer_id, o.created_at')
        ->leftJoin('oi.order_id', 'o')
        ->andWhere('oi.id = :id')
        ->setParameter('id', $id)
        ->getQuery()
        ->getArrayResult();
    }

    public function modifyOrderItemStatusById(int $orderItemId, ItemStatus $status)
    {
        return $this->createQueryBuilder('oi')
            ->update()
            ->set('oi.status', ':status')
            ->set('oi.updated_at', 'CURRENT_TIMESTAMP()')
            ->where('oi.id = :id')
            ->setParameter('id', $orderItemId)
            ->setParameter('status', $status->value) 
            ->getQuery()
            ->execute();
    } 

    public function getOrderItemsByOrder(Orders $order): array
    {
        return $this->findBy(['order_id' => $order]);
    }

    public function cancelOrderItemsByOrderId(int $orderId)
    {
        return $this->findBy(['order_id' => $orderId]);
    }

    public function cancelOrderItemById(int $orderItemId)
    {
        return $this->find($orderItemId);
    }

    public function getOrderItemsWithAllDetailsById(int $id) : array
    {
        return $this->createQueryBuilder('oi')
        ->select('oi, o')
        ->leftJoin('oi.order_id', 'o')
        ->andWhere('oi.id = :id')
        ->setParameter('id', $id)
        ->getQuery()
        ->getArrayResult();
    }

    public function getAdminStatistics()
    {
        return $this->createQueryBuilder('oi')
            ->select('oi.status, COUNT(oi.id) as count')
            ->groupBy('oi.status')
            ->getQuery()
            ->getArrayResult();
    }

    public function getAdminGraph(?int $year)
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT 
                YEAR(updated_at) as year,
                MONTH(updated_at) as month,
                ROUND(
                    COALESCE(
                        SUM(unit_price * quantity * :commission_rate),
                        0
                    ),
                2) as total
            FROM order_items
            WHERE status = :status
            AND YEAR(updated_at) = :year
            GROUP BY year, month
            ORDER BY month ASC
        ";

        return $conn->executeQuery($sql, [
            'status' => ItemStatus::PAID->value,
            'year' => $year,
            'commission_rate' => $this->commissionRate
        ])->fetchAllAssociative();
    }

    public function countOrderItems(): int
    {
        return (int) $this->createQueryBuilder('oi')
            ->select('COUNT(oi.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countRevenu(): float
    {
        return (float) $this->createQueryBuilder('oi')
            ->select('SUM(oi.unit_price * oi.quantity * :commission_rate)')
            ->andWhere('oi.status = :status')
            ->setParameter('status', ItemStatus::PAID)
            ->setParameter('commission_rate', $this->commissionRate)
            ->getQuery()
            ->getSingleScalarResult();
    }
    
}
