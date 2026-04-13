<?php
namespace App\Exception;

class ProductNotFoundException extends \Exception
{
    public function __construct(string $message = "Product not found", int $code = 404, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }
}