<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Database\Eloquent\Builder;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Tag;

/**
 * Passt die Produktabfrage von Katalog-, Kategorie- und Schlagwortseiten an
 * (z. B. Produkte ausblenden oder vorziehen). Läuft vor der Sortierung des Shops:
 * eigene orderBy-Angaben haben also Vorrang.
 *
 * Standard: keine Änderung.
 */
interface CatalogQueryModifier
{
    /**
     * @param  Builder<Product>  $query
     */
    public function modify(Builder $query, ?Category $category, ?Tag $tag, string $sort): void;
}
