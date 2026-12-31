<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Fields;

/**
 * Prozentwert: gespeichert in Basispunkten (1900), angezeigt als „19,00 %“.
 */
class Percent extends ScaledNumber
{
    protected function booted(): void
    {
        parent::booted();

        $this->max(100);
    }

    protected function unitSymbol(): string
    {
        return '%';
    }
}
