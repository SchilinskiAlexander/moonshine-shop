<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use Carbon\CarbonInterface;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Support\DefaultProductPriceResolver;

/**
 * Feste Preise aus `$prices[kanal][produkt-id]`, sonst wie der Standard.
 */
final class FakePriceResolver implements ProductPriceResolver
{
    /** @var array<string, array<int, int>> */
    public static array $prices = [];

    public function __construct(private readonly DefaultProductPriceResolver $default) {}

    public function price(Product $product, Channel $channel, ?CarbonInterface $at = null): int
    {
        return self::$prices[$channel->key][$product->id] ?? $this->default->price($product, $channel, $at);
    }

    public function listPrice(Product $product, Channel $channel): int
    {
        return self::$prices[$channel->key][$product->id] ?? $this->default->listPrice($product, $channel);
    }
}
