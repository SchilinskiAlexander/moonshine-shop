<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Builder;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Blendet die Produkte aus `$hidden[kanal]` im jeweiligen Kanal aus.
 */
final class FakeChannelCatalog implements ChannelCatalog
{
    /** @var array<string, list<int>> */
    public static array $hidden = [];

    public function scope(Builder $query, Channel $channel): void
    {
        $query->whereNotIn($query->getModel()->qualifyColumn('id'), self::$hidden[$channel->key] ?? []);
    }

    public function isAvailable(Product $product, Channel $channel): bool
    {
        return ! \in_array($product->id, self::$hidden[$channel->key] ?? [], true);
    }
}
