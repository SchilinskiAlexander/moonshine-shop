<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use SchilinskiAlexander\MoonShineShop\Cart\LinePricing;
use SchilinskiAlexander\MoonShineShop\Contracts\LinePriceAdjuster;

/**
 * Stückpreis aus `$tiers[produkt-id] = [ab-menge => preis]` (höchste passende Stufe).
 */
final class FakeTierAdjuster implements LinePriceAdjuster
{
    /** @var array<int, array<int, int>> */
    public static array $tiers = [];

    public function priority(): int
    {
        return 10;
    }

    public function adjust(LinePricing $pricing): void
    {
        foreach (self::$tiers[$pricing->product->id] ?? [] as $from => $price) {
            if ($pricing->quantity >= $from) {
                $pricing->unitPrice = $price;
            }
        }
    }
}
