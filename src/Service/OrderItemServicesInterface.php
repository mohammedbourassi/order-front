<?php

namespace App\Service;

use App\Dto\Order\OrderItemDto;
use App\Entity\OrderItems;
use App\Entity\Orders;
use App\Enum\ItemStatus;

interface OrderItemServicesInterface
{
    public function getOrderItems(Orders $order);
    public function addOrderItem(Orders $order, OrderItemDto $product, ?ItemStatus $status): ?OrderItems;
    public function cancelOrderItems(int $orderId, int $userId) : void;
    public function cancelOrderItem(int $orderItemId, int $userId) : void;
    //public function cancelOrderItemBySeller(int $orderItemId, int $userId, int $sellerId) : void;
    public function getOrderItemsBySellerId(int $sellerId, ?string $status, ?string $search, int $page) : array;
    public function countTheNumberOfItemsInOrder(int $orderId) : int;
    public function countTheNumberOfItemsInOrderByStatus(int $orderId, ItemStatus $status) : int;
    public function getOrderItemBySellerId(int $id, int $sellerId) ;
    public function modifyOrderItemStatus(int $orderId,int $id, int $userId, ItemStatus $status) ;
    public function modifyOrderItemStatusWithCondition(int $orderId, int $id, int $userId, ItemStatus $status, ItemStatus $condition);
    public function getSellerStatistics(int $userId);
    public function getClientStatistics(int $userId);
    public function getGraphData(int $userId, int $year): array;

    public function getAllOrderItems(?int $userId, ?string $status, ?int $freelancerId, ?int $itemId, ?string $itemName, int $page) : array;
    public function getOrderItemsById(int $id) : array;
    public function modifyOrderItemStatusById(int $orderItemId, ItemStatus $status) ;
    public function getOrderItemsWithAllDetailsById(int $id) : array;

    public function getAdminStatistics();

    public function getAdminGraph(?int $year);

}