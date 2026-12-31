<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\SkipMenu;
use SchilinskiAlexander\MoonShineShop\Models\ProductAttributeValue;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Werte einer Eigenschaft, nur innerhalb der Eigenschaft bearbeitet.
 *
 * @extends ModelResource<ProductAttributeValue>
 */
#[SkipMenu]
class ProductAttributeValueResource extends ModelResource
{
    protected string $model = ProductAttributeValue::class;

    protected string $column = 'value';

    public function getTitle(): string
    {
        return Label::field('values');
    }
}
