<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon\Pages;

use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Enums\CouponType;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon\CouponResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineShop\Support\SalesStatistics;

/**
 * @extends IndexPage<CouponResource>
 */
class CouponIndexPage extends IndexPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make(Label::field('code'), 'code'),
            Enum::make(Label::field('type'), 'type')->attach(CouponType::class),
            Text::make(Label::field('amount'), 'amount', static fn (Coupon $coupon): string => $coupon->isPercent()
                ? number_format($coupon->amount / 100, 2, ',', '.').' %'
                : SalesStatistics::format($coupon->amount)),
            Date::make(Label::field('expires_at'), 'expires_at')->format('d.m.Y')->sortable(),
            Number::make(Label::field('used_count'), 'used_count')->sortable(),
            Number::make(Label::field('usage_limit'), 'usage_limit'),
            Switcher::make(Label::field('is_active'), 'is_active')->updateOnPreview(),
        ];
    }

    /**
     * @return list<FieldContract>
     */
    protected function filters(): iterable
    {
        return [
            Enum::make(Label::field('type'), 'type')->attach(CouponType::class)->nullable(),
            Switcher::make(Label::field('is_active'), 'is_active'),
        ];
    }
}
