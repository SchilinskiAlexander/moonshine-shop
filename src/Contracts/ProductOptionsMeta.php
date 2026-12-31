<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Optional für einen ProductOptionsProvider: verborgene Positionsdaten zur Auswahl
 * (z. B. welche Option einen Aufpreis auslöst). Der Shop ruft sie nach erfolgreicher
 * Prüfung auf und legt sie in `meta` der Position ab.
 */
interface ProductOptionsMeta
{
    /**
     * @param  array<string, mixed>  $input  Rohdaten `options[...]` des Formulars
     * @return array<string, mixed>
     */
    public function meta(Product $product, Channel $channel, array $input): array;
}
