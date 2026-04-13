<?php

namespace App\Service;

use App\Repository\RedisUserRepository;

class RedisService implements RedisServiceInterface
{
    private RedisUserRepository $redisUserRepository;

    public function __construct(RedisUserRepository $redisUserRepository)
    {
        $this->redisUserRepository = $redisUserRepository;
    }

    public function set(string $key, string $value): void
    {
        $this->redisUserRepository->set($key, $value);
    }

    public function get(string $key): ?string
    {
        return $this->redisUserRepository->getUser($key);
    }
}