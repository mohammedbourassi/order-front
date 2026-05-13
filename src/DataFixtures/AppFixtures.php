<?php

namespace App\DataFixtures;

use App\Entity\Orders;
use App\Entity\OrderItems;
use App\Enum\OrderStatus;
use App\Enum\ItemStatus;
use App\Enum\ItemType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();

        $services = [
            'Website Development',
            'Logo Design',
            'SEO Optimization',
            'UI/UX Design',
            'WordPress Setup',
            'Angular Frontend',
            'Symfony Backend API',
            'Mobile App Design',
            'Video Editing',
            'Social Media Marketing',
            'AI Chatbot Integration',
            'Database Optimization',
            'Bug Fixing Service',
            'Cybersecurity Audit',
            'Server Deployment',
            'Landing Page Design',
            'React Dashboard',
            'Laravel API Development',
            'E-commerce Website',
            'Performance Optimization'
        ];

        $itemStatuses = [
            ItemStatus::PENDING,
            ItemStatus::PROCESSING,
            ItemStatus::COMPLITED,
            ItemStatus::CANCELLED,
            ItemStatus::PAID,
            ItemStatus::REFUNDED,
            ItemStatus::REJECTED
        ];

        // Generate 1500 Orders
        for ($i = 0; $i < 2000; $i++) {

            $order = new Orders();

            $createdAt = \DateTimeImmutable::createFromMutable(
                $faker->dateTimeBetween('2024-01-01', 'now')
            );

            $order->setBuyerId(
                $faker->numberBetween(1, 3)
            );

            $order->setCreatedAt($createdAt);

            $totalAmount = 0;

            // Store generated item statuses
            $generatedStatuses = [];

            // Each order has 1 → 5 items
            $itemsCount = $faker->numberBetween(1, 1);

            for ($j = 0; $j < $itemsCount; $j++) {

                $item = new OrderItems();

                $price = $faker->randomFloat(2, 20, 1500);

                $quantity = $faker->numberBetween(1, 3);

                $status = $faker->randomElement($itemStatuses);

                $generatedStatuses[] = $status;

                $item->setItemType(ItemType::SERVICE);

                $item->setServiceId(
                    (string)$faker->numberBetween(1, 300)
                );

                $item->setTitle(
                    $faker->randomElement($services)
                );

                $item->setUnitPrice(
                    number_format($price, 2, '.', '')
                );

                $item->setQuantity($quantity);

                $item->setSellerProfileId(
                    (string)$faker->numberBetween(1, 15)
                );

                $item->setStatus($status);

                $item->setUpdatedAt(
                    $createdAt->modify(
                        '+' . rand(0, 20) . ' days'
                    )
                );

                $item->setOrderId($order);

                $totalAmount += ($price * $quantity);

                $manager->persist($item);
            }

            // =========================
            // ORDER STATUS LOGIC
            // =========================

            $allPending = true;
            $allCancelled = true;
            $allCompleted = true;
            $hasProcessing = false;

            foreach ($generatedStatuses as $status) {

                // Highest priority
                if ($status === ItemStatus::PROCESSING) {
                    $hasProcessing = true;
                }

                // Check pending
                if ($status !== ItemStatus::PENDING) {
                    $allPending = false;
                }

                // Check cancelled
                if ($status !== ItemStatus::CANCELLED) {
                    $allCancelled = false;
                }

                // Check completed
                if (
                    $status !== ItemStatus::COMPLITED &&
                    $status !== ItemStatus::PAID
                ) {
                    $allCompleted = false;
                }
            }

            // Apply final order status

            if ($hasProcessing) {

                $order->setStatus(
                    OrderStatus::PROCESSING
                );

            } elseif ($allPending) {

                $order->setStatus(
                    OrderStatus::PENDING
                );

            } elseif ($allCancelled) {

                $order->setStatus(
                    OrderStatus::CANCELLED
                );

            } elseif ($allCompleted) {

                $order->setStatus(
                    OrderStatus::COMPLITED
                );

            } else {

                $order->setStatus(
                    OrderStatus::PARTIAL
                );
            }

            $order->setTotalAmount(
                number_format($totalAmount, 2, '.', '')
            );

            $manager->persist($order);

            // Prevent memory issues
            if ($i % 100 === 0) {
                $manager->flush();
                $manager->clear();
            }
        }

        $manager->flush();
    }
}