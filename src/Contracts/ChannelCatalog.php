<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Database\Eloquent\Builder;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Welche Produkte ein Kanal anbietet (z. B. Zuordnung je Shop im Admin).
 * Ohne eigene Umsetzung bietet jeder Kanal alle veröffentlichten Produkte an.
 */
interface ChannelCatalog
{
    /**
     * Schränkt eine Produktabfrage auf den Kanal ein; läuft vor CatalogQueryModifier.
     *
     * @param  Builder<Product>  $query
     */
    public function scope(Builder $query, Channel $channel): void;

    public function isAvailable(Product $product, Channel $channel): bool;
}
