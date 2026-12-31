<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\RelationRepeater;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Color;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Enums\AttributeType;
use SchilinskiAlexander\MoonShineShop\Models\ProductAttribute;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\ProductAttributeResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\ProductAttributeValueResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * @extends FormPage<ProductAttributeResource, ProductAttribute>
 */
class ProductAttributeFormPage extends FormPage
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
                Text::make(Label::field('slug'), 'slug')->required(),
                Enum::make(Label::field('type'), 'type')->attach(AttributeType::class)->default(AttributeType::Select->value),
                Number::make(Label::field('sort'), 'sort')->default(0),
            ]),

            RelationRepeater::make(Label::field('values'), 'values', resource: ProductAttributeValueResource::class)
                ->fields([
                    ID::make(),
                    Translatable::make(Label::field('value'), 'value')->required(),
                    Text::make(Label::field('slug'), 'slug')->required(),
                    Color::make(Label::field('color'), 'color'),
                    Number::make(Label::field('sort'), 'sort')->default(0),
                ])
                ->creatable(),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            ...Locales::rules('name', ['required', 'string', 'max:100']),
            'slug' => [
                'required', 'alpha_dash', 'max:100',
                Rule::unique('shop_attributes', 'slug')->ignore($item->getKey()),
            ],
            'type' => ['required', Rule::enum(AttributeType::class)],
            'values' => ['array'],
            'values.*.slug' => ['required', 'alpha_dash', 'max:100', 'distinct'],
        ];
    }
}
