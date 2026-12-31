<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use SchilinskiAlexander\MoonShineShop\Cart\CartPricer;
use SchilinskiAlexander\MoonShineShop\Contracts\LinePriceAdjuster;
use SchilinskiAlexander\MoonShineShop\Contracts\QuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Mail\OrderMail;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderItemResource;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeFeeAdjuster;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeQuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\FakeTierAdjuster;

beforeEach(function (): void {
    FakeQuantityPolicy::$rules = [];
    FakeTierAdjuster::$tiers = [];
    FakeFeeAdjuster::$fees = [];
    FakeFeeAdjuster::$seenUnitPrice = null;

    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);

    twoChannels(['prices_include_tax' => false]);

    $this->band = Product::factory()->create([
        'name' => ['de' => 'Stoffarmband'],
        'slug' => ['de' => 'stoffarmband'],
        'price' => 120,
        'sold_individually' => false,
    ]);
});

/**
 * Bindet die Test-Umsetzungen von Mengenregeln, Staffel und Gebühr.
 */
function bindLinePricingFakes(): void
{
    app()->bind(QuantityPolicy::class, FakeQuantityPolicy::class);
    // Absichtlich in umgekehrter Reihenfolge registriert: die Priorität entscheidet.
    app()->tag([FakeFeeAdjuster::class, FakeTierAdjuster::class], LinePriceAdjuster::TAG);
}

function linePricingCart(): ?Cart
{
    return Cart::query()->latest('id')->first();
}

/**
 * Legt das Produkt in den Warenkorb des Kanals und schickt die Kasse ab.
 */
function linePricingCheckout(Product $product, int $quantity, string $prefix = ''): TestResponse
{
    $test = test();
    $test->post($prefix.'/warenkorb', ['product_id' => $product->id, 'quantity' => $quantity]);
    $cookie = $prefix === '' ? 'shop_cart' : 'shop_cart_b2b';

    return $test->withCookie($cookie, (string) linePricingCart()?->token)->post($prefix.'/kasse', [
        'email' => 'kunde@example.test',
        ...guardFields(),
        'billing' => ['first_name' => 'Max', 'last_name' => 'Muster', 'address_1' => 'Weg 1', 'postcode' => '55116', 'city' => 'Mainz', 'country' => 'DE'],
        'payment_method' => 'bacs',
        'consents' => ['terms' => '1'],
    ]);
}

// @hlv pricing_default_unchanged
it('verhält sich ohne Erweiterungen wie bisher', function (): void {
    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 3])->assertRedirect();

    $line = app(CartPricer::class)->price(linePricingCart())->lines[0];

    expect($line->unitPrice)->toBe(120)
        ->and($line->quantity)->toBe(3)
        ->and($line->fees)->toBe([])
        ->and($line->subtotal())->toBe(360);

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 100])
        ->assertSessionHas('error', __('moonshine-shop::shop.cart.quantity_above_maximum', ['max' => 99]));

    expect(linePricingCart()?->items()->count())->toBe(1);
});

// @hlv QUANTITY_BELOW_MINIMUM
it('lehnt Mengen unter der Mindestmenge ab', function (): void {
    bindLinePricingFakes();
    FakeQuantityPolicy::$rules[$this->band->id] = [100, 1, null];

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 50])
        ->assertRedirect()
        ->assertSessionHas('error', __('moonshine-shop::shop.cart.quantity_below_minimum', ['min' => 100]));

    expect(linePricingCart()?->items()->count() ?? 0)->toBe(0);
});

// @hlv QUANTITY_NOT_IN_STEP
it('lehnt Mengen außerhalb der Schrittweite ab', function (): void {
    bindLinePricingFakes();
    FakeQuantityPolicy::$rules[$this->band->id] = [100, 50, null];

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 120])
        ->assertSessionHas('error', __('moonshine-shop::shop.cart.quantity_not_in_step', ['min' => 100, 'step' => 50]));
    expect(linePricingCart()?->items()->count() ?? 0)->toBe(0);

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 150])->assertSessionHas('success');
    expect(linePricingCart()?->items()->sole()->quantity)->toBe(150);
});

// @hlv QUANTITY_ABOVE_MAXIMUM
it('lehnt Mengen über der Höchstmenge auch beim Ändern ab', function (): void {
    bindLinePricingFakes();
    FakeQuantityPolicy::$rules[$this->band->id] = [100, 100, 1000];

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 500]);
    $item = linePricingCart()?->items()->sole();
    $cookie = (string) linePricingCart()?->token;

    $this->withCookie('shop_cart', $cookie)
        ->patch('/warenkorb', ['quantities' => [$item->id => 1500]])
        ->assertSessionHas('error', __('moonshine-shop::shop.cart.quantity_above_maximum', ['max' => 1000]));

    expect($item->fresh()->quantity)->toBe(500);
});

// @hlv pricing_quantity_rules
it('prüft Mengenregeln beim Ändern und entfernt bei Menge 0', function (): void {
    bindLinePricingFakes();
    FakeQuantityPolicy::$rules[$this->band->id] = [100, 1, null];

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 200]);
    $item = linePricingCart()?->items()->sole();
    $cookie = (string) linePricingCart()?->token;

    $this->withCookie('shop_cart', $cookie)
        ->patch('/warenkorb', ['quantities' => [$item->id => 50]])
        ->assertSessionHas('error');
    expect($item->fresh()->quantity)->toBe(200);

    $this->withCookie('shop_cart', $cookie)
        ->patch('/warenkorb', ['quantities' => [$item->id => 0]])
        ->assertSessionHas('success');
    expect($item->fresh())->toBeNull();
});

// @hlv pricing_adjusters_ordered
it('wendet Anpassungen nach Priorität an', function (): void {
    bindLinePricingFakes();
    FakeTierAdjuster::$tiers[$this->band->id] = [100 => 96, 200 => 69];
    FakeFeeAdjuster::$fees[$this->band->id] = ['Korrekturabzug', 500];

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 200]);
    $line = app(CartPricer::class)->price(linePricingCart())->lines[0];

    expect($line->unitPrice)->toBe(69)
        ->and(FakeFeeAdjuster::$seenUnitPrice)->toBe(69)
        ->and(array_map(static fn ($fee): array => [$fee->label, $fee->amount], $line->fees))->toBe([['Korrekturabzug', 500]]);
});

// @hlv pricing_subtotal_includes_fees
it('rechnet Gebühren in Zwischensumme, Rabatt und Steuer ein', function (): void {
    bindLinePricingFakes();
    FakeTierAdjuster::$tiers[$this->band->id] = [100 => 96];
    FakeFeeAdjuster::$fees[$this->band->id] = ['Korrekturabzug', 500];
    Coupon::factory()->create(['code' => 'zehn', 'amount' => 1000]);

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 100]);
    $cart = linePricingCart();
    $cart?->update(['coupon_codes' => ['zehn']]);

    $summary = app(CartPricer::class)->price($cart);
    $line = $summary->lines[0];

    expect($line->subtotal())->toBe(10100)
        ->and($line->discount)->toBe(1010)
        ->and($line->taxAmount)->toBe((int) round(9090 * 1900 / (10_000 + 1900)));
});

// @hlv pricing_order_snapshot
it('friert Stückpreis und Gebühren in der Bestellung ein', function (): void {
    bindLinePricingFakes();
    FakeTierAdjuster::$tiers[$this->band->id] = [100 => 96];
    FakeFeeAdjuster::$fees[$this->band->id] = ['Korrekturabzug', 500];

    linePricingCheckout($this->band, 100)->assertRedirect();

    FakeTierAdjuster::$tiers[$this->band->id] = [100 => 10];
    $item = Order::query()->sole()->items()->sole();

    expect($item->unit_price)->toBe(96)
        ->and($item->fees)->toBe([['label' => 'Korrekturabzug', 'amount' => 500]])
        ->and($item->subtotal)->toBe(10100);
});

// @hlv pricing_fee_display
it('zeigt Gebühren in Warenkorb, Kasse, Bestätigung, Mail und Admin', function (): void {
    bindLinePricingFakes();
    FakeTierAdjuster::$tiers[$this->band->id] = [100 => 96];
    FakeFeeAdjuster::$fees[$this->band->id] = ['Korrekturabzug', 500];

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 100]);
    $token = (string) linePricingCart()?->token;

    $this->withCookie('shop_cart', $token)->get('/warenkorb')->assertOk()->assertSeeText('Korrekturabzug')->assertSeeText('5,00');
    $this->withCookie('shop_cart', $token)->get('/kasse')->assertOk()->assertSeeText('Korrekturabzug');

    $response = linePricingCheckout($this->band, 100);
    $order = Order::query()->latest('id')->first();

    $this->followRedirects($response)->assertSeeText('Korrekturabzug');

    expect((new OrderMail($order, ShopMailType::Confirmation))->render())->toContain('Korrekturabzug')
        ->and(OrderItemResource::formatFees($order->items()->first()->fees))->toContain('Korrekturabzug');
});

// @hlv pricing_quantity_inputs
it('setzt Mengenfelder nach den Regeln', function (): void {
    bindLinePricingFakes();
    FakeQuantityPolicy::$rules[$this->band->id] = [100, 50, 5000];

    $this->get('/produkt/stoffarmband')
        ->assertOk()
        ->assertSee('value="100" min="100" step="50" max="5000"', false);

    $this->post('/warenkorb', ['product_id' => $this->band->id, 'quantity' => 100]);

    $this->withCookie('shop_cart', (string) linePricingCart()?->token)
        ->get('/warenkorb')
        ->assertSee('min="0" step="50" max="5000"', false);
});
