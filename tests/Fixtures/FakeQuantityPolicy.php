<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use SchilinskiAlexander\MoonShineShop\Cart\QuantityRules;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\QuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Regeln aus `$rules[produkt-id] = [min, step, max]`, sonst 1 / 1 ohne Höchstmenge.
 */
final class FakeQuantityPolicy implements QuantityPolicy
{
    /** @var array<int, array{0: int, 1: int, 2: int|null}> */
    public static array $rules = [];

    public function rules(Product $product, Channel $channel): QuantityRules
    {
        [$min, $step, $max] = self::$rules[$product->id] ?? [1, 1, null];

        return new QuantityRules($min, $step, $max);
    }
}
