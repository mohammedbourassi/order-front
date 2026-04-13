<?php

namespace App\Exception;

class OrderDontBelongToUserException extends \Exception
{
    public function __construct(string $message = "Order does not belong to user", int $code = 403, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }
}