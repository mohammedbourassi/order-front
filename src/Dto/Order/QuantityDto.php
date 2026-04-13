<?php

namespace App\Dto\Order;

use Symfony\Component\Validator\Constraints as Assert;
class QuantityDto
{
    #[Assert\NotBlank]
    #[Assert\Type('int')]
    #[Assert\Range(min: 1)]
    public ?int $quantity = null;

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }
}