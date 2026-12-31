<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\Pages;

use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Switcher;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\TaxClassResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;

/**
 * @extends IndexPage<TaxClassResource>
 */
class TaxClassIndexPage extends IndexPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Translatable::make(Label::field('name'), 'name'),
            Switcher::make(Label::field('is_default'), 'is_default')->updateOnPreview(),
        ];
    }
}
