<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use SchilinskiAlexander\MoonShineShop\Cart\QuantityRules;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\QuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Ohne Erweiterung: 1 bis `moonshine-shop.max_quantity` (Standard 99).
 */
final class NullQuantityPolicy implements QuantityPolicy
{
    public function rules(Product $product, Channel $channel): QuantityRules
    {
        return new QuantityRules(1, 1, (int) config('moonshine-shop.max_quantity', 99));
    }
}
