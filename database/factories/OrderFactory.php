<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $total = $this->faker->randomElement([1900, 2400, 2900]);

        return [
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'email' => $this->faker->safeEmail(),
            'billing' => [
                'first_name' => $this->faker->firstName(),
                'last_name' => $this->faker->lastName(),
                'address_1' => $this->faker->streetAddress(),
                'postcode' => $this->faker->postcode(),
                'city' => $this->faker->city(),
                'country' => 'DE',
            ],
            'currency' => 'EUR',
            'subtotal' => $total,
            'tax_total' => (int) round($total * 19 / 119),
            'total' => $total,
            'payment_method' => 'bacs',
            'locale' => 'de',
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
