<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductConfigurator;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Findet den zuständigen ProductConfigurator eines Produkts im Kanal.
 */
final class ProductConfigurators
{
    public static function for(Product $product, Channel $channel): ?ProductConfigurator
    {
        /** @var list<ProductConfigurator> $configurators */
        $configurators = iterator_to_array(app()->tagged(ProductConfigurator::TAG), false);
        usort($configurators, static fn (ProductConfigurator $a, ProductConfigurator $b): int => $a->priority() <=> $b->priority());

        foreach ($configurators as $configurator) {
            if ($configurator->handles($product, $channel)) {
                return $configurator;
            }
        }

        return null;
    }
}
