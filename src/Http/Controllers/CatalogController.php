<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShop\Contracts\CatalogQueryModifier;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Http\Controllers\Concerns\FindsBySlug;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Tag;

/**
 * Produktlisten: alle Produkte, je Kategorie (inkl. Unterkategorien), je Schlagwort.
 */
final class CatalogController
{
    use FindsBySlug;

    public function index(Request $request): View|RedirectResponse
    {
        // Gesamtliste abgeschaltet: auf die Startseite umleiten.
        if (! (bool) config('moonshine-shop.catalog_index', true)) {
            return redirect()->to(url('/'), 301);
        }

        return $this->render($request, Product::query()->published(), null, null);
    }

    public function category(Request $request, string $path): View|RedirectResponse
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        $slug = (string) end($segments);

        /** @var Category|null $category */
        $category = $this->whereSlug(Category::query()->active(), $slug)->with('parent')->first();

        abort_if($category === null, 404);

        // Kanonischer Pfad (z. B. nach Umhängen in eine andere Elternkategorie).
        if ($category->path() !== implode('/', $segments)) {
            return redirect()->to(shop_route('category', ['path' => $category->path()]), 301);
        }

        $ids = $this->descendantIds($category);
        $query = Product::query()->published()
            ->whereHas('categories', static fn (Builder $q) => $q->whereIn('shop_categories.id', $ids));

        return $this->render($request, $query, $category, null);
    }

    public function tag(Request $request, string $slug): View|RedirectResponse
    {
        // Schlagwörter abgeschaltet: alte Schlagwortseiten auf die Startseite umleiten.
        if (! (bool) config('moonshine-shop.tags', true)) {
            return redirect()->to(url('/'), 301);
        }

        /** @var Tag|null $tag */
        $tag = $this->whereSlug(Tag::query(), $slug)->first();

        abort_if($tag === null, 404);

        $query = Product::query()->published()
            ->whereHas('tags', static fn (Builder $q) => $q->where('shop_tags.id', $tag->id));

        return $this->render($request, $query, null, $tag);
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function render(Request $request, Builder $query, ?Category $category, ?Tag $tag): View
    {
        $sort = (string) $request->query('sort', 'newest');

        if ((bool) config('moonshine-shop.prefer_design_sets', false)) {
            $query->withoutSetSingles();
        }

        // Sortiment des Kanals, vor den Anpassungen der App.
        app(ChannelCatalog::class)->scope($query, app(ChannelContext::class)->current());

        // Anpassungen der App (z. B. saisonale Auswahl), vor der eigenen Sortierung.
        app(CatalogQueryModifier::class)->modify($query, $category, $tag, $sort);

        // Sets haben keinen eigenen Preis: sortiert wird nach dem Preis ihrer Pflichtteile.
        $price = "(case when shop_products.type = 'bundle' then (select coalesce(sum(part.price), 0) from shop_bundle_items item join shop_products part on part.id = item.product_id where item.bundle_id = shop_products.id and item.is_optional = 0) else shop_products.price end)";

        match ($sort) {
            'price_asc' => $query->orderByRaw($price.' asc'),
            'price_desc' => $query->orderByRaw($price.' desc'),
            'name' => $query->orderBy('name->'.app()->getLocale()),
            default => $query->orderBy('sort')->orderByDesc('published_at')->orderByDesc('id'),
        };

        $products = $query
            ->with(['media', 'bundleItems.product', 'categories.parent'])
            ->paginate((int) config('moonshine-shop.per_page', 24))
            ->withQueryString();

        $categories = Category::query()->active()->whereNull('parent_id')
            ->with(['children' => static fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort')
            ->get();

        return view('moonshine-shop::catalog.index', [
            'products' => $products,
            'category' => $category,
            'tag' => $tag,
            'categories' => $categories,
            'sort' => $sort,
        ]);
    }

    /**
     * Kategorie und alle Unterkategorien (beliebig tief).
     *
     * @return list<int>
     */
    private function descendantIds(Category $category): array
    {
        $ids = [$category->id];
        $level = [$category->id];

        for ($depth = 0; $depth < 10 && $level !== []; $depth++) {
            $level = Category::query()->whereIn('parent_id', $level)->where('is_active', true)->pluck('id')->all();
            $ids = [...$ids, ...$level];
        }

        return array_values(array_unique($ids));
    }
}
