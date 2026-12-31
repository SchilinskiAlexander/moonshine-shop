<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Personalisierungsfelder eines Produkts (z. B. „Text im Header“).
 *
 * Der Shop kennt nur diese Schnittstelle. Die Umsetzung liefert das Plugin
 * `moonshine-product-options`; ohne Plugin hat kein Produkt Optionen.
 */
interface ProductOptionsProvider
{
    /**
     * Felder für die Produktseite.
     *
     * @return list<array{name: string, label: string, type: string, required: bool, placeholder?: string|null, help?: string|null, options?: array<string, string>}>
     */
    public function fieldsFor(Product $product): array;

    /**
     * Prüft die Eingaben und gibt sie bereinigt als „Beschriftung => Wert“ zurück.
     * So landen sie lesbar in Warenkorb und Bestellung.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    public function validate(Product $product, array $input): array;
}
