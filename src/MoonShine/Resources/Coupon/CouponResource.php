<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon\Pages\CouponFormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon\Pages\CouponIndexPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * @extends ModelResource<Coupon, CouponIndexPage, CouponFormPage, null>
 */
#[Icon('ticket')]
#[Group('moonshine-shop::admin.menu.marketing', 'megaphone', translatable: true)]
#[Order(31)]
class CouponResource extends ModelResource
{
    protected string $model = Coupon::class;

    protected string $column = 'code';

    public function getTitle(): string
    {
        return Label::resource('coupons');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function pages(): array
    {
        return [
            CouponIndexPage::class,
            CouponFormPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'code', 'description'];
    }
}
