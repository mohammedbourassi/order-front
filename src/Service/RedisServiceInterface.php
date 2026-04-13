<?php

namespace App\Service;

interface RedisServiceInterface
{
    public function set(string $key, string $value): void;
    public function get(string $key): ?string;
}