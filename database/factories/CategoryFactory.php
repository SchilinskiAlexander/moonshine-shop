<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineShop\Models\Category;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = ucfirst($this->faker->unique()->words(2, true));

        return [
            'name' => ['de' => $name],
            'slug' => ['de' => Str::slug($name)],
            'is_active' => true,
            'sort' => 0,
        ];
    }
}
