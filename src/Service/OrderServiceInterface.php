<?php

namespace App\Service;

use App\Dto\Order\AddOrderDto;
use App\Entity\Orders;
use App\Enum\OrderStatus;

interface OrderServiceInterface
{
    public function createOrder(int $userId);
    public function saveOrder(Orders $order);
    public function getOrders(int $orderId, int $page);
    public function getOrder(int $orderId, int $userId);
    public function countOrdersByUserId(int $userId): int;
    public function findOrderById(int $orderId);
    public function placeOrder(int $userId, AddOrderDto $dto): void;
    public function modifyOrderStatus(int $orderId, OrderStatus $status);
    public function cancelOrder(int $orderId, int $userId);
    public function acceptOrder(int $orderId);
    public function deleteOrder(Orders $order);
    public function updateStatusBasedOnItems(int $orderId);
    public function cancelOrderItem(int $orderId, int $orderItemId, int $userId);
    public function getOrderById(int $id);
    public function getOrdersOfUser(int $userId);
    public function getClientStatistics(int $userId);
}