<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Cart\CartPricer;
use SchilinskiAlexander\MoonShineShop\Enums\CouponType;
use SchilinskiAlexander\MoonShineShop\Models\BundleItem;
use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\CouponRestriction;
use SchilinskiAlexander\MoonShineShop\Models\DiscountRule;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;

beforeEach(function (): void {
    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);
});

function cartWith(Product ...$products): Cart
{
    $cart = Cart::create();

    foreach ($products as $product) {
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
    }

    return $cart;
}

it('berechnet Summe und enthaltene MwSt.', function (): void {
    $cart = cartWith(Product::factory()->create(['price' => 2400]), Product::factory()->create(['price' => 1900]));

    $summary = (new CartPricer)->price($cart);

    expect($summary->subtotal())->toBe(4300)
        ->and($summary->total())->toBe(4300)
        ->and($summary->taxTotal())->toBe(383 + 303)
        ->and($summary->taxByRate())->toBe([1900 => 686]);
});

it('nutzt den Angebotspreis', function (): void {
    $cart = cartWith(Product::factory()->onSale(1900)->create(['price' => 2900]));

    expect((new CartPricer)->price($cart)->total())->toBe(1900);
});

it('entfernt nicht veröffentlichte Produkte aus der Berechnung', function (): void {
    $cart = cartWith(Product::factory()->create(['price' => 2400]), Product::factory()->draft()->create(['name' => ['de' => 'Entwurf']]));

    $summary = (new CartPricer)->price($cart);

    expect($summary->lines)->toHaveCount(1)
        ->and($summary->removedProducts)->toBe(['Entwurf']);
});

it('berechnet Sets mit festem Preis oder als Summe der Teile', function (): void {
    $partA = Product::factory()->create(['price' => 1000]);
    $partB = Product::factory()->create(['price' => 2000]);
    $bundle = Product::factory()->bundle()->create(['price' => 0]);
    BundleItem::create(['bundle_id' => $bundle->id, 'product_id' => $partA->id, 'discount' => 1000]);
    BundleItem::create(['bundle_id' => $bundle->id, 'product_id' => $partB->id]);

    $cart = Cart::create();
    $line = $cart->items()->create(['product_id' => $bundle->id, 'quantity' => 1]);
    $cart->items()->create(['product_id' => $partA->id, 'parent_item_id' => $line->id]);
    $cart->items()->create(['product_id' => $partB->id, 'parent_item_id' => $line->id]);

    $summary = (new CartPricer)->price($cart);

    expect($summary->total())->toBe(900 + 2000)
        ->and($summary->lines[0]->children)->toHaveCount(2);

    $bundle->update(['price' => 2500]);

    expect((new CartPricer)->price($cart)->total())->toBe(2500);
});

it('wendet Prozent-, Produkt- und Warenkorb-Gutscheine an', function (string $type, int $amount, int $expectedDiscount): void {
    Coupon::factory()->create(['code' => 'test', 'type' => $type, 'amount' => $amount]);
    $cart = cartWith(Product::factory()->create(['price' => 2000]), Product::factory()->create(['price' => 1000]));
    $cart->update(['coupon_codes' => ['TEST']]);

    $summary = (new CartPricer)->price($cart);

    expect($summary->couponErrors)->toBe([])
        ->and($summary->discountTotal())->toBe($expectedDiscount)
        ->and($summary->coupons['test']['discount'])->toBe($expectedDiscount)
        ->and($summary->total())->toBe(3000 - $expectedDiscount);
})->with([
    'Prozent 10 %' => [CouponType::Percent->value, 1000, 300],
    'je Produkt 5 €' => [CouponType::FixedProduct->value, 500, 1000],
    'Warenkorb 7,50 €' => [CouponType::FixedCart->value, 750, 750],
    'Warenkorb größer als Summe' => [CouponType::FixedCart->value, 99900, 3000],
]);

it('verteilt einen Warenkorb-Gutschein anteilig und ohne Rundungsverlust', function (): void {
    Coupon::factory()->create(['code' => 'drei', 'type' => CouponType::FixedCart, 'amount' => 1000]);
    $cart = cartWith(...Product::factory()->count(3)->create(['price' => 1000])->all());
    $cart->update(['coupon_codes' => ['drei']]);

    $summary = (new CartPricer)->price($cart);

    expect(array_map(static fn ($line): int => $line->discount, $summary->lines))->toBe([333, 333, 334])
        ->and($summary->total())->toBe(2000);
});

it('meldet ungültige Gutscheine', function (array $attributes, string $message): void {
    Coupon::factory()->create(['code' => 'x', ...$attributes]);
    $cart = cartWith(Product::factory()->create(['price' => 2000]));
    $cart->update(['coupon_codes' => ['x']]);

    $summary = (new CartPricer)->price($cart, email: 'kunde@example.test');

    expect($summary->couponErrors['x'] ?? null)->toBe($message)
        ->and($summary->discountTotal())->toBe(0);
})->with([
    'abgelaufen' => [['expires_at' => now()->subDay()], 'Dieser Gutschein ist nicht mehr gültig.'],
    'Mindestwert' => [['minimum_amount' => 5000], 'Der Mindestbestellwert für diesen Gutschein ist nicht erreicht.'],
    'andere E-Mail' => [['allowed_emails' => ['jemand@example.test']], 'Dieser Gutschein ist nicht für deine E-Mail-Adresse gültig.'],
]);

it('meldet unbekannte Gutscheine', function (): void {
    $cart = cartWith(Product::factory()->create());
    $cart->update(['coupon_codes' => ['gibtsnicht']]);

    expect((new CartPricer)->price($cart)->couponErrors)->toBe(['gibtsnicht' => 'Diesen Gutscheincode gibt es nicht.']);
});

it('beschränkt Gutscheine auf Kategorien und schließt Angebote aus', function (): void {
    $category = Category::factory()->create();
    $inCategory = Product::factory()->create(['price' => 2000]);
    $inCategory->categories()->attach($category);
    $other = Product::factory()->create(['price' => 2000]);
    $onSale = Product::factory()->onSale(1000)->create(['price' => 2000]);
    $onSale->categories()->attach($category);

    $coupon = Coupon::factory()->create(['code' => 'kat', 'amount' => 5000, 'exclude_sale_items' => true]);
    CouponRestriction::create(['coupon_id' => $coupon->id, 'restrictable_type' => Category::class, 'restrictable_id' => $category->id]);

    $cart = cartWith($inCategory, $other, $onSale);
    $cart->update(['coupon_codes' => ['kat']]);

    $summary = (new CartPricer)->price($cart);

    expect(array_map(static fn ($line): int => $line->discount, $summary->lines))->toBe([1000, 0, 0]);
});

it('wendet Rabattregeln auf Kategorien an, nicht zusammen mit Gutscheinen', function (): void {
    $category = Category::factory()->create();
    $product = Product::factory()->create(['price' => 2000]);
    $product->categories()->attach($category);

    DiscountRule::create([
        'name' => '15 %', 'amount' => 1500, 'is_active' => true,
        'conditions' => ['category_ids' => [$category->id]],
    ]);

    $cart = cartWith($product);
    expect((new CartPricer)->price($cart)->ruleDiscount)->toBe(300);

    Coupon::factory()->create(['code' => 'zehn', 'amount' => 1000]);
    $cart->update(['coupon_codes' => ['zehn']]);

    $summary = (new CartPricer)->price($cart);
    expect($summary->ruleDiscount)->toBe(0)
        ->and($summary->discountTotal())->toBe(200);
});

it('rechnet die Steuer aus dem rabattierten Betrag heraus', function (): void {
    Coupon::factory()->create(['code' => 'halb', 'amount' => 5000]);
    $cart = cartWith(Product::factory()->create(['price' => 2380]));
    $cart->update(['coupon_codes' => ['halb']]);

    $summary = (new CartPricer)->price($cart);

    expect($summary->total())->toBe(1190)
        ->and($summary->taxTotal())->toBe(190);
});
