<?php
namespace App\Exception;

class ProductOutOfStockException extends \Exception
{
    public function __construct(string $message = "Product is out of stock", int $code = 400, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }
}