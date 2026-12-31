<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\Pages\TaxClassFormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\Pages\TaxClassIndexPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * @extends ModelResource<TaxClass, TaxClassIndexPage, TaxClassFormPage, null>
 */
#[Icon('receipt-percent')]
#[Group('moonshine-shop::admin.menu.settings', 'cog-6-tooth', translatable: true)]
#[Order(90)]
class TaxClassResource extends ModelResource
{
    protected string $model = TaxClass::class;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return Label::resource('tax_classes');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function pages(): array
    {
        return [
            TaxClassIndexPage::class,
            TaxClassFormPage::class,
        ];
    }
}
