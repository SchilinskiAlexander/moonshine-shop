<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

use SchilinskiAlexander\MoonShineShop\Models\CartItem;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Berechnete Warenkorb-Position. Beträge in Cent, im Preismodus des Kanals.
 * Set-Teile hängen als `children` am Set und haben keinen eigenen Preis.
 */
final class CartLine
{
    /** Rabatt in Cent (Rabattregel + Gutscheine). */
    public int $discount = 0;

    /** Steuersatz in Basispunkten. */
    public int $taxRate = 0;

    /** Steuer in Cent: enthalten (Brutto-Kanal) oder aufgeschlagen (Netto-Kanal). */
    public int $taxAmount = 0;

    /** Steuer kommt zu total() hinzu (Netto-Kanal). */
    public bool $taxAdded = false;

    /** Mengenregeln der Position (für die Mengenfelder im Warenkorb). */
    public ?QuantityRules $rules = null;

    /**
     * @param  array<string, string>  $options
     * @param  list<CartLine>  $children
     * @param  list<LineFee>  $fees  einmalige Gebühren (LinePriceAdjuster)
     */
    public function __construct(
        public readonly ?CartItem $item,
        public readonly Product $product,
        public readonly int $quantity,
        public readonly int $unitPrice,
        public readonly array $options = [],
        public readonly array $children = [],
        public readonly array $fees = [],
    ) {}

    /**
     * Stückpreis × Menge plus einmalige Gebühren.
     */
    public function subtotal(): int
    {
        return $this->unitPrice * $this->quantity + $this->feesTotal();
    }

    public function feesTotal(): int
    {
        return array_sum(array_map(static fn (LineFee $fee): int => $fee->amount, $this->fees));
    }

    public function total(): int
    {
        return max(0, $this->subtotal() - $this->discount);
    }

    /**
     * Zu zahlender Betrag der Position inklusive Steuer (auch im Netto-Kanal).
     */
    public function grandTotal(): int
    {
        return $this->total() + ($this->taxAdded ? $this->taxAmount : 0);
    }

    /**
     * Betrag, der für weitere Rabatte noch zur Verfügung steht.
     */
    public function remaining(): int
    {
        return $this->total();
    }

    public function addDiscount(int $cents): int
    {
        $applied = min(max(0, $cents), $this->remaining());
        $this->discount += $applied;

        return $applied;
    }
}
