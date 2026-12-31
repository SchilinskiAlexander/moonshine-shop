<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

enum AttributeType: string
{
    case Select = 'select';
    case Image = 'image';
    case Text = 'text';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.attribute_type.'.$this->value);
    }
}
