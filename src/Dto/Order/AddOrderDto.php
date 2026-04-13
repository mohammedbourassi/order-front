<?php

namespace App\Dto\Order;


use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Type;

class AddOrderDto
{

    
    /**
     * @var OrderItemDto[]
     */
    #[Assert\NotBlank]
    #[Assert\Valid]
    public array $cart = [];


}