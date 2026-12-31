<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * Sucht über einen übersetzbaren Slug: aktuelle Sprache, sonst Hauptsprache.
 */
trait FindsBySlug
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function whereSlug(Builder $query, string $slug, string $column = 'slug'): Builder
    {
        $locales = array_values(array_unique([app()->getLocale(), Locales::default()]));

        return $query->where(static function (Builder $q) use ($locales, $slug, $column): void {
            foreach ($locales as $locale) {
                $q->orWhere("{$column}->{$locale}", $slug);
            }
        });
    }
}
