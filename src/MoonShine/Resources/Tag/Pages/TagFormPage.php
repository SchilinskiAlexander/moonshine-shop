<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Tag\Pages;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineShop\Models\Tag;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Tag\TagResource;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * Felder kommen aus `TagResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<TagResource, Tag>
 */
class TagFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        return [
            ...Locales::rules('name', ['required', 'string', 'max:255']),
            ...Locales::rules('slug', ['nullable', 'string', 'max:255', 'alpha_dash']),
        ];
    }
}
