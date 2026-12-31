<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Database\Eloquent\Builder;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Standard: jeder Kanal bietet alle Produkte an.
 */
final class NullChannelCatalog implements ChannelCatalog
{
    public function scope(Builder $query, Channel $channel): void {}

    public function isAvailable(Product $product, Channel $channel): bool
    {
        return true;
    }
}
