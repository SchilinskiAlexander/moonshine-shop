<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\Pages;

use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\CategoryResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;

/**
 * @extends IndexPage<CategoryResource>
 */
class CategoryIndexPage extends IndexPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Translatable::make(Label::field('name'), 'name'),
            Translatable::make(Label::field('slug'), 'slug'),
            BelongsTo::make(
                Label::field('parent'),
                'parent',
                formatted: static fn (Category $category): string => (string) $category->name,
                resource: CategoryResource::class,
            ),
            Number::make(Label::field('sort'), 'sort')->sortable(),
            Switcher::make(Label::field('is_active'), 'is_active')->updateOnPreview(),
        ];
    }

    /**
     * @return list<FieldContract>
     */
    protected function filters(): iterable
    {
        return [
            BelongsTo::make(
                Label::field('parent'),
                'parent',
                formatted: static fn (Category $category): string => (string) $category->name,
                resource: CategoryResource::class,
            )->nullable(),
        ];
    }
}
