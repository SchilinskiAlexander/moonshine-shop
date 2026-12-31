<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

/**
 * Einmalige Gebühr einer Position (z. B. Korrekturabzug). Betrag in Cent für die
 * ganze Position, im Preismodus des Kanals.
 */
final readonly class LineFee
{
    public function __construct(
        public string $label,
        public int $amount,
    ) {}

    /**
     * @return array{label: string, amount: int}
     */
    public function toArray(): array
    {
        return ['label' => $this->label, 'amount' => $this->amount];
    }
}
