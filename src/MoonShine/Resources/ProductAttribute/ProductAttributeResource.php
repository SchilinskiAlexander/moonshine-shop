<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShop\Models\ProductAttribute;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\Pages\ProductAttributeFormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\Pages\ProductAttributeIndexPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * @extends ModelResource<ProductAttribute, ProductAttributeIndexPage, ProductAttributeFormPage, null>
 */
#[Icon('swatch')]
#[Group('moonshine-shop::admin.menu.catalog', 'shopping-bag', translatable: true)]
#[Order(24)]
class ProductAttributeResource extends ModelResource
{
    protected string $model = ProductAttribute::class;

    protected string $column = 'name';

    protected string $sortColumn = 'sort';

    public function getTitle(): string
    {
        return Label::resource('attributes');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function pages(): array
    {
        return [
            ProductAttributeIndexPage::class,
            ProductAttributeFormPage::class,
        ];
    }
}
