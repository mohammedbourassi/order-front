<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class OrderControllerTest extends WebTestCase
{
    private string $jwt = 'Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1c2VySWQiOjIyLCJyb2xlIjoiQ0xJRU5UX1JPTEUifQ.5sDe24F7MB5v4K0qCK6jtVOD58IW79kYvaJaRanLlpw';

    public function testGetOrders(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/orders', [], [], [
            'HTTP_Authorization' => $this->jwt
        ]);

        $response = $client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
    }

    public function testAddOrderSuccessfully(): void
    {
        $client = static::createClient();

        $jsonData = [
            "shipping_addresse" => "456 Another St",
            "cart" => [
                ["productId" => 1, "quantity" => 2],
                ["productId" => 2, "quantity" => 1]
            ]
        ];

        $client->request('POST', '/api/orders/add', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Authorization' => $this->jwt
        ], json_encode($jsonData));

        $response = $client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('message', $data);
        $this->assertEquals('Order added successfully', $data['message']);
    }

    public function testModifyOrderItemSuccessfully(): void
    {
        $client = static::createClient();

        $jsonData = ["quantity" => 5];

        // Replace with a real orderId and itemId from your DB after adding an order
        $client->request('POST', '/api/orders/1/items/1/modify', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Authorization' => $this->jwt
        ], json_encode($jsonData));

        $response = $client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testCancelOrderSuccessfully(): void
    {
        $client = static::createClient();

        // Replace 1 with a real orderId
        $client->request('POST', '/api/orders/1/cancel', [], [], [
            'HTTP_Authorization' => $this->jwt
        ]);

        $response = $client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testCancelOrderItemByFreelancerSuccessfully(): void
    {
        $client = static::createClient();

        // Replace with real itemId and userId
        $client->request('POST', '/api/orders/my-items/1/user/22/cancel', [], [], [
            'HTTP_Authorization' => $this->jwt
        ]);

        $response = $client->getResponse();
        $this->assertEquals(200, $response->getStatusCode());
    }
}