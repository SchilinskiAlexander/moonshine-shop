<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Cart;

use RuntimeException;

/**
 * Fachlicher Fehler im Warenkorb, Meldung ist für Kunden lesbar.
 */
final class CartException extends RuntimeException
{
    /**
     * @param  array<string, string>  $replace
     */
    public static function because(string $key, array $replace = []): self
    {
        return new self((string) __("moonshine-shop::shop.cart.{$key}", $replace));
    }
}
