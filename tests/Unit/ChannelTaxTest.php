<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Cart\CartPricer;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;

/**
 * 200 feste, zufällig erzeugte Kombinationen aus Satz, Menge und Preis.
 *
 * @return iterable<string, array{int, int, int, int}>
 */
function taxCombinations(): iterable
{
    mt_srand(20261221);

    for ($i = 0; $i < 200; $i++) {
        $rate = [0, 700, 1900][mt_rand(0, 2)];
        $quantity = mt_rand(1, 5);
        $price = mt_rand(1, 99_999);
        $other = mt_rand(1, 99_999);

        yield "{$rate}/{$quantity}×{$price}+{$other}" => [$rate, $quantity, $price, $other];
    }
}

// @hlv commerce_tax_mode
it('rechnet Steuer je Position und Summen konsistent', function (int $rate, int $quantity, int $price, int $other): void {
    $class = TaxClass::create(['name' => ['de' => 'Satz'], 'is_default' => true]);
    $class->rates()->create(['rate' => $rate, 'name' => ['de' => 'MwSt.']]);

    $first = Product::factory()->create(['price' => $price]);
    $second = Product::factory()->create(['price' => $other]);

    $cart = Cart::query()->create(['channel' => 'b2c']);
    $cart->items()->create(['product_id' => $first->id, 'quantity' => $quantity]);
    $cart->items()->create(['product_id' => $second->id, 'quantity' => 1]);

    foreach ([true, false] as $gross) {
        config(['moonshine-shop.channels' => ['b2c' => ['prices_include_tax' => $gross]]]);
        app()->forgetInstance(ChannelRegistry::class);
        app()->forgetInstance(ChannelContext::class);

        $summary = app(CartPricer::class)->price($cart->fresh());
        $lineTotals = 0;

        foreach ($summary->lines as $line) {
            $base = $line->subtotal() - $line->discount;
            $expectedTax = $gross
                ? (int) round($base * $rate / (10_000 + $rate))
                : (int) round($base * $rate / 10_000);

            expect($line->taxAmount)->toBe($expectedTax);
            $lineTotals += $base;
        }

        expect($summary->pricesIncludeTax)->toBe($gross)
            ->and($summary->total())->toBe($gross
                ? $summary->subtotal() - $summary->discountTotal()
                : $summary->subtotal() - $summary->discountTotal() + $summary->taxTotal())
            ->and($lineTotals)->toBe($summary->subtotal() - $summary->discountTotal());
    }
})->with(taxCombinations());
