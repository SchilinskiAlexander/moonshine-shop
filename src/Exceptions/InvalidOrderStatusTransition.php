<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Exceptions;

use RuntimeException;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;

/**
 * Unzulässiger Statuswechsel einer Bestellung.
 */
final class InvalidOrderStatusTransition extends RuntimeException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self((string) __('moonshine-shop::messages.invalid_transition', [
            'from' => $from->toString(),
            'to' => $to->toString(),
        ]));
    }
}
