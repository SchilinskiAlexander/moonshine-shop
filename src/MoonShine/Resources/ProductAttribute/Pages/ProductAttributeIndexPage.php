<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\Pages;

use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Enums\AttributeType;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\ProductAttributeResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;

/**
 * @extends IndexPage<ProductAttributeResource>
 */
class ProductAttributeIndexPage extends IndexPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Translatable::make(Label::field('name'), 'name'),
            Text::make(Label::field('slug'), 'slug'),
            Enum::make(Label::field('type'), 'type')->attach(AttributeType::class),
            Number::make(Label::field('sort'), 'sort')->sortable(),
        ];
    }
}
