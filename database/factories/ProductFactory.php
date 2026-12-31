<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineShop\Enums\ProductStatus;
use SchilinskiAlexander\MoonShineShop\Enums\ProductType;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = 'Demo_'.Str::studly($this->faker->unique()->word());

        return [
            'type' => ProductType::Simple,
            'status' => ProductStatus::Published,
            'name' => ['de' => $name],
            'slug' => ['de' => Str::slug($name)],
            'sku' => strtoupper(Str::random(8)),
            'price' => $this->faker->randomElement([1900, 2400, 2900, 3400]),
            'is_virtual' => true,
            'sold_individually' => true,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => ProductStatus::Draft]);
    }

    public function bundle(): static
    {
        return $this->state(['type' => ProductType::Bundle]);
    }

    public function onSale(int $salePrice): static
    {
        return $this->state(['sale_price' => $salePrice]);
    }
}
