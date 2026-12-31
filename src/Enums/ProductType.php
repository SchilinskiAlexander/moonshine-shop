<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

enum ProductType: string
{
    case Simple = 'simple';
    case Bundle = 'bundle';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.product_type.'.$this->value);
    }
}
