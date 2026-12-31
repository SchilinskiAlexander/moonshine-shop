<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SchilinskiAlexander\MoonShineShop\Enums\CouponType;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->unique()->bothify('RABATT-####')),
            'type' => CouponType::Percent,
            'amount' => 1000,
            'is_active' => true,
        ];
    }
}
