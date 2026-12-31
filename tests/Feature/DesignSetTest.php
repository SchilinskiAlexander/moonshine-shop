<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Enums\ProductType;
use SchilinskiAlexander\MoonShineShop\Models\BundleItem;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Review;

beforeEach(function (): void {
    config(['moonshine-shop.prefer_design_sets' => true]);

    $this->single = Product::factory()->create(['name' => ['de' => 'Demo_Pirate'], 'slug' => ['de' => 'demo-pirate'], 'price' => 2900]);
    $this->extra = Product::factory()->create(['name' => ['de' => 'Banner-Set Demo_Pirate'], 'slug' => ['de' => 'banner-set-demo-pirate'], 'price' => 1200]);
    $this->set = Product::factory()->create(['name' => ['de' => 'Demo_Pirate'], 'slug' => ['de' => 'demo-pirate-bd'], 'type' => ProductType::Bundle, 'price' => 0]);
    BundleItem::query()->create(['bundle_id' => $this->set->id, 'product_id' => $this->single->id, 'is_optional' => false]);
    BundleItem::query()->create(['bundle_id' => $this->set->id, 'product_id' => $this->extra->id, 'is_optional' => true, 'discount' => 1000]);

    $this->cheap = Product::factory()->create(['name' => ['de' => 'Demo_Billig'], 'slug' => ['de' => 'demo-billig'], 'price' => 1500]);
});

it('erkennt Design-Sets und leitet das Einzeldesign dauerhaft auf das Set um', function (): void {
    expect($this->set->fresh()->isDesignSet())->toBeTrue()
        ->and($this->single->designSet()?->is($this->set))->toBeTrue();

    $this->get('/produkt/demo-pirate')->assertRedirect('/produkt/demo-pirate-bd')->assertStatus(301);
    $this->get('/produkt/demo-pirate-bd')->assertOk()->assertSee('Banner-Set Demo_Pirate');
});

it('zeigt im Katalog nur das Set statt des Einzeldesigns und sortiert Sets nach ihrem Designpreis', function (): void {
    $this->get('/alle-produkte?sort=price_asc')
        ->assertOk()
        ->assertDontSee('/produkt/demo-pirate"', false)
        ->assertSeeInOrder(['/produkt/banner-set-demo-pirate', '/produkt/demo-billig', '/produkt/demo-pirate-bd'], false);
});

it('zeigt ohne Einstellung weiterhin beide Fassungen', function (): void {
    config(['moonshine-shop.prefer_design_sets' => false]);

    $this->get('/produkt/demo-pirate')->assertOk();
    $this->get('/alle-produkte')->assertSee('/produkt/demo-pirate"', false)->assertSee('/produkt/demo-pirate-bd"', false);
});

it('zeigt auf dem Design-Set auch die Bewertungen des enthaltenen Designs', function (): void {
    Review::query()->create(['product_id' => $this->single->id, 'author_name' => 'Max Muster', 'rating' => 5, 'content' => 'Tolles Design am Einzelprodukt', 'is_approved' => true]);
    Review::query()->create(['product_id' => $this->set->id, 'author_name' => 'Erika Muster', 'rating' => 4, 'content' => 'Tolles Set', 'is_approved' => true]);

    $this->get('/produkt/demo-pirate-bd')
        ->assertOk()
        ->assertSee('Tolles Design am Einzelprodukt')
        ->assertSee('Tolles Set');
});
