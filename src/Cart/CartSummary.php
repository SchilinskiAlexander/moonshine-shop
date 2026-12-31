<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

use SchilinskiAlexander\MoonShineShop\Models\Coupon;

/**
 * Ergebnis der Preisberechnung eines Warenkorbs. Beträge in Cent, im Preismodus
 * des Kanals: brutto (Steuer enthalten) oder netto (Steuer kommt in total() dazu).
 */
final class CartSummary
{
    /** Preise enthalten die Steuer (Brutto-Kanal). */
    public bool $pricesIncludeTax = true;

    /** Grund einer Steuerbefreiung (TaxExemption), dann alle Sätze 0. */
    public ?string $taxExemption = null;

    /** @var list<int> Warenkorbpositionen nicht mehr verfügbarer Produkte */
    public array $removedItemIds = [];

    /** @var list<CartLine> */
    public array $lines = [];

    /** @var array<string, array{coupon: Coupon, discount: int}> eingelöste Gutscheine je Code */
    public array $coupons = [];

    /** @var array<string, string> Fehlermeldung je nicht einlösbarem Code */
    public array $couponErrors = [];

    /** Rabatt aus automatischen Rabattregeln in Cent. */
    public int $ruleDiscount = 0;

    /** @var list<string> Namen entfernter, nicht mehr verfügbarer Produkte */
    public array $removedProducts = [];

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function subtotal(): int
    {
        return array_sum(array_map(static fn (CartLine $line): int => $line->subtotal(), $this->lines));
    }

    public function discountTotal(): int
    {
        return array_sum(array_map(static fn (CartLine $line): int => $line->discount, $this->lines));
    }

    /**
     * Zu zahlender Gesamtbetrag (im Netto-Kanal inklusive aufgeschlagener Steuer).
     */
    public function total(): int
    {
        return array_sum(array_map(static fn (CartLine $line): int => $line->grandTotal(), $this->lines));
    }

    public function taxTotal(): int
    {
        return array_sum(array_map(static fn (CartLine $line): int => $line->taxAmount, $this->lines));
    }

    /**
     * Enthaltene Steuer je Satz (Basispunkte => Cent), für die Anzeige „inkl. 19 % MwSt.“.
     *
     * @return array<int, int>
     */
    public function taxByRate(): array
    {
        $result = [];

        foreach ($this->lines as $line) {
            $result[$line->taxRate] = ($result[$line->taxRate] ?? 0) + $line->taxAmount;
        }

        ksort($result);

        return $result;
    }

    public function itemCount(): int
    {
        return array_sum(array_map(static fn (CartLine $line): int => $line->quantity, $this->lines));
    }
}
