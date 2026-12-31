<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Review\Pages;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineShop\Models\Review;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Review\ReviewResource;

/**
 * Felder kommen aus `ReviewResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<ReviewResource, Review>
 */
class ReviewFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:shop_products,id'],
            'author_name' => ['required', 'string', 'max:255'],
            'author_email' => ['nullable', 'email'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'content' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
