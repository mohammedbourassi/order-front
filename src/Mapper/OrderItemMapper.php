<?php

namespace App\Mapper;

use App\Entity\OrderItems;
use Symfony\Component\Serializer\SerializerInterface;

class OrderItemMapper
{
    public function __construct(
        private SerializerInterface $serializer
    )
    {
        throw new \Exception('Not implemented');
    }
    
    
}