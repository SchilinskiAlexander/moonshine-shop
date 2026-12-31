<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

enum ProductRelationType: string
{
    case Upsell = 'upsell';
    case CrossSell = 'cross_sell';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.product_relation_type.'.$this->value);
    }
}
