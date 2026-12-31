<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

/**
 * Erlaubte Mengen einer Position: ab `min` in Schritten von `step`, höchstens `max`.
 */
final readonly class QuantityRules
{
    public int $min;

    public int $step;

    public ?int $max;

    public function __construct(int $min = 1, int $step = 1, ?int $max = null)
    {
        $this->min = max(1, $min);
        $this->step = max(1, $step);
        $this->max = $max !== null ? max($this->min, $max) : null;
    }

    /**
     * Prüft eine Menge (> 0) und wirft bei Verstoß eine lesbare Fehlermeldung.
     *
     * @throws CartException
     */
    public function assertAllows(int $quantity): void
    {
        if ($quantity < $this->min) {
            throw CartException::because('quantity_below_minimum', ['min' => (string) $this->min]);
        }

        if ($this->max !== null && $quantity > $this->max) {
            throw CartException::because('quantity_above_maximum', ['max' => (string) $this->max]);
        }

        if (($quantity - $this->min) % $this->step !== 0) {
            throw CartException::because('quantity_not_in_step', ['min' => (string) $this->min, 'step' => (string) $this->step]);
        }
    }
}
