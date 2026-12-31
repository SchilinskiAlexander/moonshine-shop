<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

/**
 * Ergebnis eines ProductConfigurator: lesbare Optionen für Kunden und verborgene
 * Positionsdaten (`meta`), die bis in die Bestellung mitgehen.
 */
final readonly class Configuration
{
    /**
     * @param  array<string, string>  $options
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public array $options = [],
        public array $meta = [],
    ) {}
}
