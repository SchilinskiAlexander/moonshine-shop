<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\SkipMenu;
use SchilinskiAlexander\MoonShineShop\Models\TaxRate;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Steuersätze, nur innerhalb der Steuerklasse bearbeitet.
 *
 * @extends ModelResource<TaxRate>
 */
#[SkipMenu]
class TaxRateResource extends ModelResource
{
    protected string $model = TaxRate::class;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return Label::field('rates');
    }
}
