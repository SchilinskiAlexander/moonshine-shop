<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\Pages\CategoryFormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\Pages\CategoryIndexPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * @extends ModelResource<Category, CategoryIndexPage, CategoryFormPage, null>
 */
#[Icon('folder')]
#[Group('moonshine-shop::admin.menu.catalog', 'shopping-bag', translatable: true)]
#[Order(22)]
class CategoryResource extends ModelResource
{
    protected string $model = Category::class;

    protected string $column = 'name';

    /** @var list<string> */
    protected array $with = ['parent'];

    protected string $sortColumn = 'sort';

    public function getTitle(): string
    {
        return Label::resource('categories');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function pages(): array
    {
        return [
            CategoryIndexPage::class,
            CategoryFormPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'name', 'slug'];
    }
}
