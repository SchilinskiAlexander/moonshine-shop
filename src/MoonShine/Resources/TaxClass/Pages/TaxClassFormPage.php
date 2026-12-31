<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\Pages;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\RelationRepeater;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Percent;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\TaxClassResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\TaxRateResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * @extends FormPage<TaxClassResource, TaxClass>
 */
class TaxClassFormPage extends FormPage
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
                Switcher::make(Label::field('is_default'), 'is_default'),
            ]),

            RelationRepeater::make(Label::field('rates'), 'rates', resource: TaxRateResource::class)
                ->fields([
                    ID::make(),
                    Text::make(Label::field('country'), 'country')
                        ->hint(Label::field('country_hint'))
                        ->customAttributes(['maxlength' => 2]),
                    Percent::make(Label::field('rate'), 'rate')->required(),
                    Translatable::make(Label::field('name'), 'name')->required(),
                    Number::make(Label::field('priority'), 'priority')->default(0),
                ])
                ->creatable(),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            ...Locales::rules('name', ['required', 'string', 'max:100']),
            'rates' => ['array'],
            'rates.*.country' => ['nullable', 'string', 'size:2'],
            'rates.*.rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
