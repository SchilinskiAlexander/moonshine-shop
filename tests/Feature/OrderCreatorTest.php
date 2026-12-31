<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SchilinskiAlexander\MoonShineShop\Cart\CartException;
use SchilinskiAlexander\MoonShineShop\Checkout\CheckoutData;
use SchilinskiAlexander\MoonShineShop\Checkout\OrderCreator;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;

beforeEach(function (): void {
    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);
});

function checkoutData(array $overrides = []): CheckoutData
{
    return new CheckoutData(...[
        'email' => 'Kunde@Example.test',
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'de'],
        'paymentMethod' => 'bacs',
        ...$overrides,
    ]);
}

it('legt eine Bestellung mit Momentaufnahme, Nummer und Gutschein an', function (): void {
    Event::fake([OrderPlaced::class]);
    config(['moonshine-shop.order_number.start' => 40001]);

    $product = Product::factory()->create(['name' => ['de' => 'Demo_Snowflake'], 'sku' => 'DEMO-1', 'price' => 2400]);
    $coupon = Coupon::factory()->create(['code' => 'zehn', 'amount' => 1000]);

    $cart = Cart::create(['coupon_codes' => ['zehn']]);
    $cart->items()->create(['product_id' => $product->id, 'options' => ['Text im Header' => 'Radio Sonne']]);

    ['order' => $order, 'payment' => $payment] = app(OrderCreator::class)->create($cart, checkoutData());

    $order->refresh();
    $item = $order->items->first();

    expect($order->number)->toBe('40001')
        ->and($order->order_key)->toStartWith('wd_')
        ->and($order->status)->toBe(OrderStatus::OnHold)
        ->and($order->email)->toBe('kunde@example.test')
        ->and($order->billing_country)->toBe('DE')
        ->and($order->subtotal)->toBe(2400)
        ->and($order->discount_total)->toBe(240)
        ->and($order->total)->toBe(2160)
        ->and($order->tax_total)->toBe(345)
        ->and($order->payment_method_title)->toBe('Überweisung (Vorkasse)')
        ->and($item?->name)->toBe('Demo_Snowflake')
        ->and($item?->options)->toBe(['Text im Header' => 'Radio Sonne'])
        ->and($item?->tax_rate)->toBe(1900)
        ->and($order->coupons->first()?->discount)->toBe(240)
        ->and($coupon->fresh()?->used_count)->toBe(1)
        ->and($product->fresh()?->sales_count)->toBe(1)
        ->and($payment->redirectUrl)->toBeNull();

    Event::assertDispatched(OrderPlaced::class);
});

it('vergibt fortlaufende Bestellnummern', function (): void {
    $product = Product::factory()->create();

    $numbers = collect([1, 2])->map(function () use ($product): string {
        $cart = Cart::create();
        $cart->items()->create(['product_id' => $product->id]);

        return (string) app(OrderCreator::class)->create($cart, checkoutData())['order']->number;
    });

    expect($numbers->all())->toBe(['1', '2']);
});

it('lehnt leere Warenkörbe, ungültige Gutscheine und unbekannte Zahlarten ab', function (Closure $prepare, array $overrides): void {
    $cart = Cart::create();
    $prepare($cart);

    app(OrderCreator::class)->create($cart, checkoutData($overrides));
})->with([
    'leer' => [fn () => null, []],
    'Gutschein' => [function (Cart $cart): void {
        $cart->items()->create(['product_id' => Product::factory()->create()->id]);
        $cart->update(['coupon_codes' => ['gibtsnicht']]);
    }, []],
    'Zahlart' => [function (Cart $cart): void {
        $cart->items()->create(['product_id' => Product::factory()->create()->id]);
    }, ['paymentMethod' => 'bitcoin']],
])->throws(CartException::class);
