<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use Illuminate\Database\Eloquent\Builder;
use SchilinskiAlexander\MoonShineShop\Contracts\CatalogQueryModifier;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Tag;

/**
 * Standard: Katalogabfrage unverändert.
 */
final class NullCatalogQueryModifier implements CatalogQueryModifier
{
    public function modify(Builder $query, ?Category $category, ?Tag $tag, string $sort): void {}
}
