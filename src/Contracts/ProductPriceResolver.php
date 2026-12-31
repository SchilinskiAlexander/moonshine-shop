<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Carbon\CarbonInterface;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Preis eines Produkts in einem Kanal (z. B. eigener B2B-Preis). Beträge in
 * Cent, im Preismodus des Kanals (brutto oder netto).
 */
interface ProductPriceResolver
{
    /**
     * Aktueller Preis, den Warenkorb und Bestellung verwenden.
     */
    public function price(Product $product, Channel $channel, ?CarbonInterface $at = null): int;

    /**
     * Listenpreis (Streichpreis, wenn höher als der aktuelle Preis).
     */
    public function listPrice(Product $product, Channel $channel): int;
}
