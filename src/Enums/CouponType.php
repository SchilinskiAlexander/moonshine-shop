<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

enum CouponType: string
{
    case Percent = 'percent';
    case FixedCart = 'fixed_cart';
    case FixedProduct = 'fixed_product';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.coupon_type.'.$this->value);
    }
}
