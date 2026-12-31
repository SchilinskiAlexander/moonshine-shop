<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineShop\Cart\Configuration;
use SchilinskiAlexander\MoonShineShop\Cart\QuantityRules;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Übernimmt das Bestellformular eines Produkts (z. B. Online-Designer).
 * Umsetzungen werden mit TAG getaggt; der erste zuständige nach aufsteigender
 * priority() gewinnt.
 */
interface ProductConfigurator
{
    public const string TAG = 'moonshine-shop.product-configurators';

    public function priority(): int;

    public function handles(Product $product, Channel $channel): bool;

    /**
     * Bestellbereich der Produktseite. Das Formular muss an `shop_route('cart.add')`
     * senden und `product_id` sowie `quantity` enthalten.
     *
     * @param  array{fields: list<array<string, mixed>>, rules: QuantityRules, taxRate: int}  $context
     */
    public function render(Product $product, Channel $channel, array $context): Htmlable|string;

    /**
     * Prüft die Konfiguration beim Hinzufügen zum Warenkorb.
     *
     * @throws ValidationException
     */
    public function configure(Product $product, Channel $channel, Request $request): Configuration;
}
