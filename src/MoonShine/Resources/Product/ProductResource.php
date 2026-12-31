<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\Pages\ProductFormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\Pages\ProductIndexPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * @extends ModelResource<Product, ProductIndexPage, ProductFormPage, null>
 */
#[Icon('shopping-bag')]
#[Group('moonshine-shop::admin.menu.catalog', 'shopping-bag', translatable: true)]
#[Order(21)]
class ProductResource extends ModelResource
{
    protected string $model = Product::class;

    protected string $column = 'name';

    /** @var list<string> */
    protected array $with = ['categories'];

    /**
     * Vorab geladene Beziehungen, ergänzt um die der Erweiterungen.
     *
     * @return string[]
     */
    public function getWith(): array
    {
        $with = $this->with;

        foreach (ProductFormPage::extensions() as $extension) {
            array_push($with, ...$extension->with());
        }

        return array_values(array_unique($with));
    }

    public function getTitle(): string
    {
        return Label::resource('products');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function pages(): array
    {
        return [
            ProductIndexPage::class,
            ProductFormPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'sku', 'name'];
    }
}
