<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Models\CartItem;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Preis einer Position, den LinePriceAdjuster der Reihe nach anpassen.
 * Startwert ist der Kanalpreis des Produkts.
 */
final class LinePricing
{
    /** @var list<LineFee> */
    public array $fees = [];

    public function __construct(
        public readonly Product $product,
        public readonly Channel $channel,
        public readonly int $quantity,
        public readonly ?CartItem $item,
        public int $unitPrice,
    ) {}
}
