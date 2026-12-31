<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Carbon\CarbonInterface;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Standard: Produktpreis mit Angebot und Aktion; in Kanälen ohne Aktionen
 * (`promotions = false`) der reguläre Preis.
 */
final class DefaultProductPriceResolver implements ProductPriceResolver
{
    public function price(Product $product, Channel $channel, ?CarbonInterface $at = null): int
    {
        return $channel->promotions ? $product->currentPrice($at) : $product->price;
    }

    public function listPrice(Product $product, Channel $channel): int
    {
        return $product->listPrice();
    }
}
