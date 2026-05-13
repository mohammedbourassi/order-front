<?php

namespace App\Repository;

use App\Entity\OrderItems;
use App\Entity\Orders;
use App\Enum\ItemStatus;

interface OrderItemsRepositoryInterface {
    public function save(OrderItems $entity, bool $flush = true): void;
    public function getSellerOrderItemsBySellerId(int $sellerId, ?string $status, ?string $search, int $page) : array;
    public function countTheNumberOfItemsInOrder(int $orderId) : int;
    public function countTheNumberOfItemsInOrderByStatus(int $orderId, ItemStatus $status) : int;
    public function getOrderItemBySellerId(int $id, int $sellerId) : array;
    public function getOrderItemByUser(int $orderId, int $id, int $userId): ?OrderItems;
    public function countSellerOrderItemsBySellerId(int $sellerId, ?string $status, ?string $search): int ;
    public function getSellerStatistics(int $userId): array;
    public function getClientStatistics(int $userId): array;
    public function monthlyEarnings(int $userId, int $year): array;
    public function getAllOrderItems(?int $userId, ?string $status, ?int $freelancerId, ?int $itemId, ?string $itemName, int $page): array;
    public function countAllOrderItems(?int $userId, ?string $status, ?int $freelancerId, ?int $itemId, ?string $itemName) : int;
    public function getOrderItemsById(int $id) : array;
    public function modifyOrderItemStatusById(int $orderItemId, ItemStatus $status);
    public function getOrderItemsByOrder(Orders $orderId) : array;
    public function cancelOrderItemsByOrderId(int $orderId);
    public function cancelOrderItemById(int $orderItemId);

    public function getOrderItemsWithAllDetailsById(int $id) : array;

    public function getAdminStatistics();

    public function getAdminGraph(?int $year);
    public function countOrderItems(): int;
    public function countRevenu(): float;

}