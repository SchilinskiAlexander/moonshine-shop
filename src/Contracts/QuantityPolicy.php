<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use SchilinskiAlexander\MoonShineShop\Cart\QuantityRules;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Mengenregeln je Produkt und Kanal (z. B. Mindestmenge aus Staffelpreisen).
 * Standard: 1 bis `moonshine-shop.max_quantity` in Einerschritten.
 */
interface QuantityPolicy
{
    public function rules(Product $product, Channel $channel): QuantityRules;
}
