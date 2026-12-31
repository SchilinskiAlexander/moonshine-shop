<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductOptionsProvider;
use SchilinskiAlexander\MoonShineShop\Contracts\QuantityPolicy;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\Concerns\FindsBySlug;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Review;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\Support\ProductConfigurators;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;
use SchilinskiAlexander\MoonShineShop\Support\Systems;

/**
 * Produktseite mit Personalisierung, Set-Inhalt und verwandten Produkten.
 */
final class ProductController
{
    use FindsBySlug;

    public function show(string $slug, ProductOptionsProvider $options): View|RedirectResponse
    {
        $channel = app(ChannelContext::class)->current();
        $catalog = app(ChannelCatalog::class);

        /** @var Product|null $product */
        $product = $this->whereSlug(Product::query()->published(), $slug)
            ->with([
                'media',
                'categories.parent',
                'bundleItems.product.media',
                'upsells' => static fn ($q) => $catalog->scope($q->published()->with('media')->getQuery(), $channel),
                'crossSells' => static fn ($q) => $catalog->scope($q->published()->with('media')->getQuery(), $channel),
                'reviews' => static fn ($q) => $q->where('is_approved', true)->latest(),
            ])
            ->when((bool) config('moonshine-shop.tags', true), static fn ($q) => $q->with('tags'))
            ->first();

        // Nicht im Sortiment des Kanals: wie ein unbekanntes Produkt.
        abort_if($product === null || ! $catalog->isAvailable($product, $channel), 404);

        // Design-Sets bevorzugen: Einzeldesign dauerhaft auf das Set mit den optionalen Extras umleiten.
        if ((bool) config('moonshine-shop.prefer_design_sets', false) && ($set = $product->designSet()) !== null) {
            return redirect()->to(shop_route('product', ['slug' => $set->slug]), 301);
        }

        // Bewertungen gelten für das Design, nicht für ein System: bei Designs mit System auch die
        // Bewertungen aller gleichnamigen Varianten (anderes System, Einzeldesign oder Set) zeigen.
        if (Systems::of($product) !== null) {
            $variantIds = Product::withTrashed()
                ->where('name->'.app()->getLocale(), $product->name)
                ->pluck('id');

            $product->setRelation('reviews', Review::query()
                ->whereIn('product_id', $variantIds->push($product->id)->unique())
                ->where('is_approved', true)
                ->latest()
                ->get());
        } elseif ($product->isDesignSet()) {
            // Design-Set ohne System: auch die Bewertungen des enthaltenen Designs.
            $designReviews = Review::query()
                ->whereIn('product_id', $product->bundleItems->where('is_optional', false)->pluck('product_id'))
                ->where('is_approved', true)
                ->get();

            $product->setRelation('reviews', $product->reviews->merge($designReviews)->sortByDesc('created_at')->values());
        }

        $taxRate = ShopConfig::smallBusiness() ? 0 : (($product->taxClass ?? TaxClass::default())
            ?->rateFor((string) config('moonshine-shop.tax.base_country', 'DE'))->rate ?? 0);

        $fields = $options->fieldsFor($product);
        $rules = app(QuantityPolicy::class)->rules($product, $channel);
        $configurator = ProductConfigurators::for($product, $channel);

        return view('moonshine-shop::product.show', [
            'product' => $product,
            'fields' => $fields,
            'taxRate' => $taxRate,
            'quantityRules' => $rules,
            // Bestellbereich eines Konfigurators (z. B. Designer) statt des Standardformulars.
            'configurator' => $configurator?->render($product, $channel, ['fields' => $fields, 'rules' => $rules, 'taxRate' => $taxRate]),
            'related' => $product->upsells->merge($product->crossSells)->unique('id')->take(8),
        ]);
    }
}
