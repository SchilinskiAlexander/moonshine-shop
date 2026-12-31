<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Database\Eloquent\Collection;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Systeme (z. B. CMS): Hauptkategorien aus `moonshine-shop.system_categories`, für die es
 * Designs in eigenen Varianten gibt. Liefert das System eines Produkts, die gleichnamigen
 * Varianten für andere Systeme.
 */
final class Systems
{
    /**
     * Alle konfigurierten Systeme in Konfigurationsreihenfolge.
     *
     * @return Collection<int, Category>
     */
    public static function all(): Collection
    {
        $slugs = array_values(array_filter((array) config('moonshine-shop.system_categories', []), 'is_string'));

        if ($slugs === []) {
            return new Collection;
        }

        $categories = Category::query()->whereNull('parent_id')->get()
            ->filter(static fn (Category $category): bool => in_array($category->slug, $slugs, true))
            ->sortBy(static fn (Category $category): int|false => array_search($category->slug, $slugs, true))
            ->values();

        return new Collection($categories->all());
    }

    /**
     * System eines Produkts (Hauptkategorie aus der Systemliste), sonst null.
     */
    public static function of(Product $product): ?Category
    {
        $systems = self::all();

        if ($systems->isEmpty()) {
            return null;
        }

        $ids = $systems->modelKeys();
        $categories = $product->relationLoaded('categories') ? $product->categories : $product->categories()->get();

        foreach ($categories as $category) {
            $rootId = $category->parent_id ?? $category->id;

            if (in_array($rootId, $ids, true)) {
                return $systems->firstWhere('id', $rootId);
            }
        }

        return null;
    }

    /**
     * Gleichnamige, veröffentlichte Produkte gleicher Art je System (inkl. des Produkts selbst).
     *
     * @return list<array{system: Category, product: Product, current: bool}>
     */
    public static function variants(Product $product): array
    {
        if (self::of($product) === null) {
            return [];
        }

        $candidates = Product::query()
            ->published()
            ->where('name->'.app()->getLocale(), $product->name)
            ->where('type', $product->type)
            ->with('categories')
            ->get();

        $variants = [];

        foreach (self::all() as $system) {
            $match = $candidates->first(static fn (Product $candidate): bool => self::of($candidate)?->is($system) === true && $candidate->is($product))
                ?? $candidates->first(static fn (Product $candidate): bool => self::of($candidate)?->is($system) === true);

            if ($match !== null) {
                $variants[] = ['system' => $system, 'product' => $match, 'current' => $match->is($product)];
            }
        }

        return $variants;
    }
}
