<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Channels;

/**
 * Ein Online-Shop innerhalb der Anwendung (z. B. B2C und B2B), Eintrag aus
 * `moonshine-shop.channels`. Kanäle teilen Produkte, Kundenkonten und
 * Bestellnummern, haben aber eigene Routen, Warenkörbe und Einstellungen.
 */
final readonly class Channel
{
    /**
     * @param  list<string>  $middleware  alle Routen des Kanals
     * @param  list<string>  $storefrontMiddleware  Katalog, Produkt, Warenkorb, Kasse, Bestellung
     * @param  list<string>  $accountMiddleware  Anmelden, Registrieren, Kundenkonto
     * @param  list<string>  $bannerPartials  Views oben im Shop-Layout (erhalten `$channel`)
     * @param  list<string>|null  $paymentMethods  erlaubte Zahlarten (IDs), null = alle
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $prefix,
        public string $routeName,
        public string $cartCookie,
        public bool $isDefault,
        public array $middleware = [],
        public array $storefrontMiddleware = [],
        public array $accountMiddleware = [],
        public array $bannerPartials = [],
        public bool $pricesIncludeTax = true,
        public bool $promotions = true,
        public ?array $paymentMethods = null,
        public ?string $orderNumberPrefix = null,
    ) {}
}
