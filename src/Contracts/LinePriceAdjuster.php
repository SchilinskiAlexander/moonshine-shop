<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use SchilinskiAlexander\MoonShineShop\Cart\LinePricing;

/**
 * Passt den Preis einer Warenkorb-Position an (Stückpreis je Menge, einmalige Gebühren).
 * Umsetzungen werden mit TAG getaggt und laufen nach aufsteigender priority().
 */
interface LinePriceAdjuster
{
    public const string TAG = 'moonshine-shop.line-price-adjusters';

    public function priority(): int;

    public function adjust(LinePricing $pricing): void;
}
