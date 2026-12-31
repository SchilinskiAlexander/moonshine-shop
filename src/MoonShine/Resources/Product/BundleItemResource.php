<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\SkipMenu;
use SchilinskiAlexander\MoonShineShop\Models\BundleItem;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Teile eines Sets, nur innerhalb des Produkts bearbeitet.
 *
 * @extends ModelResource<BundleItem>
 */
#[SkipMenu]
class BundleItemResource extends ModelResource
{
    protected string $model = BundleItem::class;

    public function getTitle(): string
    {
        return Label::field('bundle_items');
    }
}
