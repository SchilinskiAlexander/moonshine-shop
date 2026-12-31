<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\Pages;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\CategoryResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * @extends FormPage<CategoryResource, Category>
 */
class CategoryFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            Box::make([
                ID::make(),
                Translatable::make(Label::field('name'), 'name')->required(),
                Translatable::make(Label::field('slug'), 'slug')->hint(Label::field('slug_hint')),
                Translatable::make(Label::field('description'), 'description')->textarea(),
                BelongsTo::make(
                    Label::field('parent'),
                    'parent',
                    formatted: static fn (Category $category): string => (string) $category->name,
                    resource: CategoryResource::class,
                )->nullable()->searchable(),
                Number::make(Label::field('sort'), 'sort')->default(0),
                Switcher::make(Label::field('is_active'), 'is_active')->default(true),
            ]),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            ...Locales::rules('name', ['required', 'string', 'max:255']),
            ...Locales::rules('slug', ['nullable', 'string', 'max:255', 'alpha_dash']),
            ...Locales::rules('description', ['nullable', 'string']),
            'parent_id' => ['nullable', 'integer', 'exists:shop_categories,id'],
            'sort' => ['nullable', 'integer'],
        ];
    }
}
