<?php

namespace App\Exception;

class OrderNotFoundException extends \Exception
{
    public function __construct(string $message = "Order not found", int $code = 404, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }
}