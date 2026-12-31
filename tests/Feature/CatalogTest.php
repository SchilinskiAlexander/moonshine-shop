<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Builder;
use SchilinskiAlexander\MoonShineShop\Contracts\CatalogQueryModifier;
use SchilinskiAlexander\MoonShineShop\Enums\ProductRelationType;
use SchilinskiAlexander\MoonShineShop\Models\BundleItem;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Tag;

it('speichert Produkte mehrsprachig', function (): void {
    $product = Product::factory()->create([
        'name' => ['de' => 'Weihnachtsdesign', 'en' => 'Christmas design'],
        'slug' => ['de' => 'weihnachtsdesign', 'en' => 'christmas-design'],
    ]);

    app()->setLocale('en');

    expect($product->fresh()->name)->toBe('Christmas design')
        ->and($product->getTranslation('slug', 'de'))->toBe('weihnachtsdesign');
});

it('zeigt nur veröffentlichte Produkte im Shop', function (): void {
    Product::factory()->create();
    Product::factory()->draft()->create();
    Product::factory()->create(['published_at' => now()->addDay()]);

    expect(Product::query()->published()->count())->toBe(1);
});

it('berücksichtigt Angebotspreis und Zeitraum', function (): void {
    $product = Product::factory()->onSale(1900)->create(['price' => 2900]);

    expect($product->currentPrice())->toBe(1900);

    $product->update(['sale_ends_at' => now()->subMinute()]);

    expect($product->fresh()->currentPrice())->toBe(2900);
});

it('ignoriert einen Angebotspreis, der nicht günstiger ist', function (): void {
    $product = Product::factory()->onSale(3500)->create(['price' => 2900]);

    expect($product->isOnSale())->toBeFalse()
        ->and($product->currentPrice())->toBe(2900);
});

it('bildet den Kategoriepfad aus den Elternkategorien', function (): void {
    $parent = Category::factory()->create(['slug' => ['de' => 'cms-classic']]);
    $child = Category::factory()->create(['slug' => ['de' => 'zum-weihnachten'], 'parent_id' => $parent->id]);

    expect($child->path('de'))->toBe('cms-classic/zum-weihnachten')
        ->and($parent->children)->toHaveCount(1);
});

it('verknüpft Kategorien, Schlagwörter und verwandte Produkte', function (): void {
    $product = Product::factory()->create();
    $upsell = Product::factory()->create();
    $category = Category::factory()->create();
    $tag = Tag::create(['name' => ['de' => 'Winter'], 'slug' => ['de' => 'winter']]);

    $product->categories()->attach($category, ['is_primary' => true]);
    $product->tags()->attach($tag);
    $product->upsells()->attach($upsell);

    $product->refresh();

    expect($product->categories->first()?->id)->toBe($category->id)
        ->and($product->tags)->toHaveCount(1)
        ->and($product->upsells->pluck('id')->all())->toBe([$upsell->id])
        ->and($product->crossSells)->toHaveCount(0)
        ->and($upsell->fresh()->upsells)->toHaveCount(0);

    expect(DB::table('shop_product_relations')->value('type'))->toBe(ProductRelationType::Upsell->value);
});

it('berechnet den Preis eines Set-Teils mit Rabatt', function (): void {
    $bundle = Product::factory()->bundle()->create();
    $part = Product::factory()->create(['price' => 1990]);

    $item = BundleItem::create([
        'bundle_id' => $bundle->id,
        'product_id' => $part->id,
        'discount' => 500,
    ]);

    expect($bundle->bundleItems)->toHaveCount(1)
        ->and($item->unitPrice())->toBe(1891);
});

it('lässt die App die Katalogabfrage anpassen', function (): void {
    $category = Category::factory()->create(['name' => ['de' => 'Sender'], 'slug' => ['de' => 'sender']]);
    $shown = Product::factory()->create(['name' => ['de' => 'Passendes Design']]);
    $hidden = Product::factory()->create(['name' => ['de' => 'Unpassendes Design']]);
    $category->products()->attach([$shown->id, $hidden->id]);

    app()->instance(CatalogQueryModifier::class, new class($hidden->id) implements CatalogQueryModifier
    {
        public function __construct(private readonly int $hiddenId) {}

        public function modify(Builder $query, ?Category $category, ?Tag $tag, string $sort): void
        {
            $query->whereKeyNot($this->hiddenId);
        }
    });

    $this->get(route('shop.category', ['path' => 'sender']))
        ->assertOk()
        ->assertSee('Passendes Design')
        ->assertDontSee('Unpassendes Design');
});

it('leitet Schlagwortseiten um, wenn Schlagwörter abgeschaltet sind', function (): void {
    $tag = Tag::query()->create(['name' => ['de' => 'Violett'], 'slug' => ['de' => 'violett']]);

    $this->get(route('shop.tag', ['slug' => 'violett']))->assertOk();

    config(['moonshine-shop.tags' => false]);

    $this->get(route('shop.tag', ['slug' => 'violett']))->assertRedirect(url('/'))->assertStatus(301);
    expect($tag->exists)->toBeTrue();
});
