<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use SchilinskiAlexander\MoonShineShop\Cart\CartPricer;
use SchilinskiAlexander\MoonShineShop\Enums\CouponType;
use SchilinskiAlexander\MoonShineShop\Enums\DiscountRuleType;
use SchilinskiAlexander\MoonShineShop\Enums\ProductStatus;
use SchilinskiAlexander\MoonShineShop\Enums\ProductType;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\DiscountRule;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Support\Promotions;

function promoCart(Product $product, array $coupons = []): Cart
{
    $cart = Cart::create(['coupon_codes' => $coupons ?: null]);
    $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

    return $cart;
}

function promotion(array $attributes = []): DiscountRule
{
    return DiscountRule::query()->create([
        'name' => 'Black Friday',
        'type' => DiscountRuleType::AllPercent,
        'amount' => 1000,
        'is_active' => true,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDays(6)->addHours(4),
        'banner_text' => 'Black Friday – 10 % auf alles',
        'banner_countdown' => true,
        ...$attributes,
    ]);
}

it('senkt den aktuellen Preis um den Aktionsrabatt und zeigt den Listenpreis durchgestrichen', function (): void {
    $product = Product::factory()->create(['price' => 2400, 'status' => ProductStatus::Published]);
    promotion();

    expect($product->currentPrice())->toBe(2160)
        ->and($product->listPrice())->toBe(2400)
        ->and($product->isReduced())->toBeTrue()
        ->and($product->isOnSale())->toBeFalse();

    $html = view('moonshine-shop::partials.price', ['product' => $product])->render();

    expect($html)->toContain('<del')->toContain('24,00')->toContain('21,60');
});

it('rechnet den Aktionsrabatt zusätzlich auf den Angebotspreis', function (): void {
    $product = Product::factory()->create(['price' => 3000, 'sale_price' => 2000, 'status' => ProductStatus::Published]);
    promotion();

    expect($product->currentPrice())->toBe(1800)
        ->and($product->listPrice())->toBe(3000);
});

it('gilt nicht außerhalb des Zeitraums, nicht inaktiv und nicht für ausgenommene Kategorien', function (): void {
    $excluded = Category::factory()->create();
    $product = Product::factory()->create(['price' => 2400, 'status' => ProductStatus::Published]);
    $other = Product::factory()->create(['price' => 2400, 'status' => ProductStatus::Published]);
    $other->categories()->attach($excluded);

    $rule = promotion(['conditions' => ['exclude_category_ids' => [$excluded->id]]]);

    expect($product->currentPrice())->toBe(2160)
        ->and($other->fresh()->currentPrice())->toBe(2400)
        ->and($product->currentPrice(now()->addDays(7)))->toBe(2400);

    $rule->update(['is_active' => false]);

    expect($product->fresh()->currentPrice())->toBe(2400);
});

it('reduziert Design-Sets über ihre Teile und zeigt den Streichpreis', function (): void {
    $design = Product::factory()->create(['price' => 2400, 'status' => ProductStatus::Published]);
    $set = Product::factory()->create(['price' => 0, 'type' => ProductType::Bundle, 'status' => ProductStatus::Published]);
    $set->bundleItems()->create(['product_id' => $design->id, 'is_optional' => false, 'min_quantity' => 1, 'max_quantity' => 1]);
    promotion();

    $set->load('bundleItems.product');

    expect($set->displayPrice())->toBe(2160)
        ->and($set->listPrice())->toBe(2400)
        ->and($set->isReduced())->toBeTrue();
});

it('übernimmt den Aktionspreis in den Warenkorb ohne zusätzliche Rabattzeile', function (): void {
    $product = Product::factory()->create(['price' => 2400, 'status' => ProductStatus::Published]);
    promotion();

    $summary = (new CartPricer)->price(promoCart($product));

    expect($summary->total())->toBe(2160)
        ->and($summary->ruleDiscount)->toBe(0);
});

it('wendet „nicht für Angebotsartikel“-Gutscheine nicht auf Aktionsartikel an', function (): void {
    $product = Product::factory()->create(['price' => 2400, 'status' => ProductStatus::Published]);
    promotion();
    Coupon::query()->create(['code' => 'extra5', 'type' => CouponType::Percent, 'amount' => 500, 'exclude_sale_items' => true, 'is_active' => true]);

    $summary = (new CartPricer)->price(promoCart($product, ['extra5']));

    expect($summary->total())->toBe(2160);
});

it('zeigt das Banner mit Countdown, solange die Aktion läuft', function (): void {
    $this->travelTo(Carbon::parse('2026-11-24 12:00:00'));
    promotion(['ends_at' => Carbon::parse('2026-11-30 16:12:00'), 'banner_url' => '/produkt-kategorie/cms-classic']);

    $html = view('moonshine-shop::partials.promo-banner')->render();

    expect($html)->toContain('Black Friday – 10 % auf alles')
        ->toContain('href="/produkt-kategorie/cms-classic"')
        ->toContain('noch 6 Tage 4 Std. 12 Min.')
        ->toContain('data-promo-countdown="'.Carbon::parse('2026-11-30 16:12:00')->getTimestamp().'"');

    // Nach Ende kein Banner mehr.
    $this->travelTo(Carbon::parse('2026-12-01 00:00:00'));
    app()->forgetScopedInstances();

    expect(trim(view('moonshine-shop::partials.promo-banner')->render()))->toBe('');
});

it('formatiert die Restzeit unter einem Tag mit Sekunden', function (): void {
    $now = Carbon::parse('2026-11-24 12:00:00');

    expect(Promotions::remaining($now->copy()->addHours(4)->addMinutes(12)->addSeconds(30), $now))->toBe('noch 4 Std. 12 Min. 30 Sek.')
        ->and(Promotions::remaining($now->copy()->addDay()->addMinute(), $now))->toBe('noch 1 Tag 0 Std. 1 Min.');
});

it('zeigt eine Kategorie-Regel ohne Banner nicht im Kopf und rabattiert sie weiter im Warenkorb', function (): void {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['price' => 2000, 'status' => ProductStatus::Published]);
    $product->categories()->attach($category);
    DiscountRule::query()->create([
        'name' => 'Ostern', 'type' => DiscountRuleType::CategoryPercent, 'amount' => 1500, 'is_active' => true,
        'conditions' => ['category_ids' => [$category->id]],
    ]);

    expect(trim(view('moonshine-shop::partials.promo-banner')->render()))->toBe('')
        ->and($product->fresh()->currentPrice())->toBe(2000);

    expect((new CartPricer)->price(promoCart($product))->ruleDiscount)->toBe(300);
});
