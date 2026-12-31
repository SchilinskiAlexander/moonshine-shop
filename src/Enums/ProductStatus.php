<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

use MoonShine\Support\Enums\Color;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Private = 'private';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.product_status.'.$this->value);
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Draft => Color::GRAY,
            self::Published => Color::GREEN,
            self::Private => Color::YELLOW,
        };
    }
}
