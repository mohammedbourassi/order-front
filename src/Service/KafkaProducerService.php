<?php

namespace App\Service;

use RdKafka\Producer;

class KafkaProducerService implements KafkaProducerServiceInterface
{
    private Producer $producer;

    public function __construct()
    {
        $this->producer = new Producer();

        // IMPORTANT: use docker service name
        $this->producer->addBrokers('kafka:9092');
    }

    public function send(string $topic, array $message): void
    {
        $topicObj = $this->producer->newTopic($topic);

        $topicObj->produce(
            RD_KAFKA_PARTITION_UA,
            0,
            json_encode($message)
        );

        $this->producer->flush(1000);
    }
}