<?php

namespace App\Mapper;

use App\Dto\Order\AddOrderDto;
use App\Dto\Order\OrderItemDto;

class OrderMapper
{
    public static function cartToDto(array $data): AddOrderDto
    {
        if (!isset($data['cart']) || !is_array($data['cart'])) {
            throw new \InvalidArgumentException('Cart is required and must be an array');
        }

        if (count($data['cart']) === 0) {
            throw new \InvalidArgumentException('Cart cannot be empty');
        }

        $items = [];

        foreach ($data['cart'] as $index => $item) {

            // Validate structure
            $requiredFields = [
                'item_type',
                'service_id',
                'title',
                'unit_price',
                'quantity',
                'seller_profile_id'
            ];

            foreach ($requiredFields as $field) {
                if (!array_key_exists($field, $item)) {
                    throw new \InvalidArgumentException(
                        "Missing field '{$field}' in cart item at index {$index}"
                    );
                }
            }

            $dto = new OrderItemDto();

            $dto->item_type = (string) $item['item_type'];
            $dto->service_id = (int) $item['service_id'];
            $dto->title = (string) $item['title'];
            $dto->unit_price = round((float) $item['unit_price'], 2);
            $dto->quantity = (int) $item['quantity'];
            $dto->seller_profile_id = (int) $item['seller_profile_id'];

            $items[] = $dto;
        }

        $dto = new AddOrderDto();
        $dto->cart = $items;

        return $dto;
    }
}