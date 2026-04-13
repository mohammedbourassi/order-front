<?php

namespace App\Repository;

use App\Entity\Orders;

interface OrdersRepositoryInterface{
    public function getClientStatistics(int $userId);
    public function getOrdersOfUser(int $userId): array;
    public function getOrdersWithItems(int $orderId): array;
    public function findOrderFullByUser(int $orderId, int $userId): array;
    public function countOrdersByUserId(int $userId): int;
    public function getOrders(int $userId, int $page): array;
    public function remove(Orders $entity, bool $flush = false): void;
    public function save(Orders $entity, bool $flush = true): void;
    public function findOrderById(int $orderId): ?Orders;

}