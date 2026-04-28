<?php

namespace App\Repository;


use App\Entity\Orders;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Orders>
 */
class OrdersRepository extends ServiceEntityRepository implements OrdersRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Orders::class);
    }

//    /**
//     * @return Orders[] Returns an array of Orders objects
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

//    public function findOneBySomeField($value): ?Orders
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
    public function save(Orders $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Orders $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function getOrders(int $userId, int $page): array
    {
        return $this->createQueryBuilder('o')
            ->select('o.id, o.total_amount, o.status, o.created_at')
            ->where('o.buyer_id = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('o.created_at', 'DESC')
            ->setFirstResult(($page - 1) * 10)
            ->setMaxResults(10)
            ->getQuery()
            ->getArrayResult();
    }

    public function countOrdersByUserId(int $userId): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.buyer_id = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findOrderFullByUser(int $orderId, int $userId): array
    {
        return $this->createQueryBuilder('o')
        ->select('PARTIAL o.{id, total_amount, status, created_at},
         PARTIAL oi.{id, item_type, service_id, title, unit_price, quantity, seller_profile_id, status, updated_at}')
        ->leftJoin('o.orderItems', 'oi')
        ->where('o.id = :orderId')
        ->setParameter('orderId', $orderId)
        ->andWhere('o.buyer_id = :userId')
        ->setParameter('userId', $userId)
        ->getQuery()
        ->getArrayResult();
    }

    public function getOrdersWithItems(int $orderId): array
    {
        return $this->createQueryBuilder('o')
        ->select('PARTIAL o.{id, total_amount, status, created_at},
         PARTIAL oi.{id, item_type, service_id, title, unit_price, quantity, seller_profile_id, status}')
        ->leftJoin('o.orderItems', 'oi')
        ->where('o.id = :orderId')
        ->setParameter('orderId', $orderId)
        ->getQuery()
        ->getArrayResult();
    }

    public function getOrdersOfUser(int $userId): array
    {
        return $this->createQueryBuilder('o')
        ->select('o.id, o.total_amount, o.status, o.created_at')
        ->where('o.buyer_id = :userId')
        ->setParameter('userId', $userId)
        ->getQuery()
        ->getArrayResult();
    }

    

    public function getClientStatistics(int $userId){
        $qb = $this->createQueryBuilder('o');

        // Total items
        $totalItems = (int) $qb->select('COUNT(o.id)')
            ->andWhere('o.buyer_id = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();

        // Total revenue

        // Items by status
        $statusCounts = $this->createQueryBuilder('o')
            ->select('o.status, COUNT(o.id) as count')
            ->andWhere('o.buyer_id = :userId')
            ->setParameter('userId', $userId)
            ->groupBy('o.status')
            ->getQuery()
            ->getArrayResult();
        
        
        return [
            'totalItems' => $totalItems,
            'statusCounts' => $statusCounts,
        ];
    }

    public function findOrderById(int $orderId): ?Orders
    {
        return $this->find($orderId);
    }

}
