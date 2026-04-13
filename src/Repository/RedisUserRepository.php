<?php

namespace App\Repository;

use Predis\Client;

class RedisUserRepository
{
    private Client $redis;

    public function __construct(Client $redis)
    {
        $this->redis = new Client([
            'scheme' => 'tcp',
            'host' => 'redis',
            'port' => 6379
        ]);
    }

    public function set(string $key, string $value): void
    {
        $this->redis->set($key, $value);
    }

    public function getUser(string $key): ?string
    {
        return $this->redis->get($key);
    }
}