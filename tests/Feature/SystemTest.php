<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Models\Cart;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Review;
use SchilinskiAlexander\MoonShineShop\Support\Systems;

beforeEach(function (): void {
    config(['moonshine-shop.system_categories' => ['cms-mobile', 'cms-fusion']]);

    $this->mobile = Category::factory()->create(['name' => ['de' => 'CMS Mobile'], 'slug' => ['de' => 'cms-mobile']]);
    $this->fusion = Category::factory()->create(['name' => ['de' => 'CMS Fusion'], 'slug' => ['de' => 'cms-fusion']]);
    $banner = Category::factory()->create(['name' => ['de' => 'Banner'], 'slug' => ['de' => 'banner']]);
    $advent = Category::factory()->create(['name' => ['de' => 'Zum Advent'], 'slug' => ['de' => 'zum-advent-mobile'], 'parent_id' => $this->mobile->id]);

    $this->mobileDesign = Product::factory()->create(['name' => ['de' => 'Demo_Advent'], 'slug' => ['de' => 'demo-advent-mobile']]);
    $this->mobileDesign->categories()->attach($advent);

    $this->fusionDesign = Product::factory()->create(['name' => ['de' => 'Demo_Advent'], 'slug' => ['de' => 'demo-advent-fusion']]);
    $this->fusionDesign->categories()->attach($this->fusion);

    $this->banner = Product::factory()->create(['name' => ['de' => 'Banner Advent'], 'slug' => ['de' => 'banner-advent']]);
    $this->banner->categories()->attach($banner);
});

it('erkennt das System eines Designs und seine Varianten', function (): void {
    expect(Systems::of($this->mobileDesign)?->is($this->mobile))->toBeTrue()
        ->and(Systems::of($this->banner))->toBeNull();

    $variants = Systems::variants($this->mobileDesign);

    expect($variants)->toHaveCount(2)
        ->and($variants[0]['system']->is($this->mobile))->toBeTrue()
        ->and($variants[0]['current'])->toBeTrue()
        ->and($variants[1]['product']->is($this->fusionDesign))->toBeTrue();
});

it('legt ein Design nur mit bestätigtem System in den Warenkorb', function (): void {
    $this->from('/produkt/demo-advent-mobile')
        ->post(route('shop.cart.add'), ['product_id' => $this->mobileDesign->id])
        ->assertRedirect('/produkt/demo-advent-mobile')
        ->assertSessionHasErrors(['confirm_system' => 'Bitte bestätige, dass dein System CMS Mobile ist. Für ein anderes System wähle oben die passende Variante.']);

    expect(Cart::query()->count())->toBe(0);

    $this->post(route('shop.cart.add'), ['product_id' => $this->mobileDesign->id, 'confirm_system' => '1'])
        ->assertRedirect(route('shop.cart'))
        ->assertCookieMissing('shop_system');

    $item = Cart::query()->sole()->items()->sole();

    expect($item->options)->toBe(['System' => 'CMS Mobile (vom Kunden bestätigt)']);
});

it('verlangt keine Bestätigung für Produkte ohne System', function (): void {
    $this->post(route('shop.cart.add'), ['product_id' => $this->banner->id])
        ->assertRedirect(route('shop.cart'))
        ->assertSessionHasNoErrors();
});

it('verlinkt im Systemschalter die Varianten für andere Systeme', function (): void {
    $this->get('/produkt/demo-advent-mobile')
        ->assertOk()
        ->assertSee('/produkt/demo-advent-fusion', false)
        ->assertSee('name="confirm_system"', false);
});

it('zeigt Bewertungen eines Designs bei allen Systemen', function (): void {
    Review::query()->create(['product_id' => $this->fusionDesign->id, 'author_name' => 'Max Muster', 'rating' => 5, 'content' => 'Läuft super unter Fusion', 'is_approved' => true]);
    Review::query()->create(['product_id' => $this->banner->id, 'author_name' => 'Erika Muster', 'rating' => 3, 'content' => 'Anderes Produkt', 'is_approved' => true]);

    $this->get('/produkt/demo-advent-mobile')
        ->assertOk()
        ->assertSee('Läuft super unter Fusion')
        ->assertDontSee('Anderes Produkt');
});
