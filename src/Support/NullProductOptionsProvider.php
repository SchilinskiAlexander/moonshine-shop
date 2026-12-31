<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use SchilinskiAlexander\MoonShineShop\Contracts\ProductOptionsProvider;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Standard ohne Personalisierung: keine Felder, keine Werte.
 */
final class NullProductOptionsProvider implements ProductOptionsProvider
{
    public function fieldsFor(Product $product): array
    {
        return [];
    }

    public function validate(Product $product, array $input): array
    {
        return [];
    }
}
