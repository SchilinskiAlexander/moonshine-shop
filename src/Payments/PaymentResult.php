<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Payments;

/**
 * Ergebnis einer Zahlungsanfrage: entweder Weiterleitung zum Anbieter
 * oder direkt zur Bestätigungsseite.
 */
final readonly class PaymentResult
{
    private function __construct(
        public ?string $redirectUrl,
        public ?string $message = null,
    ) {}

    public static function redirect(string $url): self
    {
        return new self($url);
    }

    /**
     * Keine Weiterleitung nötig (z. B. Überweisung): weiter zur Bestätigungsseite.
     */
    public static function completed(?string $message = null): self
    {
        return new self(null, $message);
    }
}
