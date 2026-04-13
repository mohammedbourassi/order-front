<?php

namespace App\Dto\Order;

use App\Enum\ItemType;
use Symfony\Component\Validator\Constraints as Assert;

class OrderItemDto
{
    #[Assert\NotBlank(message: "Item type can't be empty")]
    #[Assert\Choice(['product', 'service'], message: "Item type must be either product or service")]
    public ?string $item_type;
    
    #[Assert\NotNull(message: "Service id can't be Null")]
    #[Assert\Positive(message: "Service id must be positive")]
    public ?int $service_id;

    #[Assert\NotBlank(message: "Title can't be empty")]
    #[Assert\Regex(pattern: "/^[a-zA-Z0-9\s]+$/", message: "Title can only contain letters, numbers, and spaces")]
    public ?string $title;

    #[Assert\NotNull(message: "Unit price can't be Null")]
    #[Assert\Positive(message: "Unit price must be positive")]
    public ?float $unit_price;

    #[Assert\NotNull(message: "Quantity can't be Null")]
    #[Assert\Positive(message: "Quantity must be positive")]
    public ?int $quantity = 1;

    #[Assert\NotNull(message: "Seller profile id can't be Null")]
    #[Assert\Positive(message: "Seller profile id must be positive")]
    public ?int $seller_profile_id;

}