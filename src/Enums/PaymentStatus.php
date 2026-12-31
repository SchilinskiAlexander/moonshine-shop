<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

use MoonShine\Support\Enums\Color;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Failed = 'failed';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.payment_status.'.$this->value);
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Unpaid => Color::YELLOW,
            self::Paid => Color::GREEN,
            self::PartiallyRefunded, self::Refunded => Color::PURPLE,
            self::Failed => Color::RED,
        };
    }
}
