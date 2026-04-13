<?php

namespace App\Service;

interface KafkaProducerServiceInterface
{
    public function send(string $topic, array $message): void;
}