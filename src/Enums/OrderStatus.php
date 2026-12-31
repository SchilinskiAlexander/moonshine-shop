<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

use MoonShine\Support\Enums\Color;

/**
 * Status einer Bestellung und die erlaubten Übergänge.
 *
 * Ablauf bei individuell gefertigten Produkten: Zahlung offen → bezahlt, in Arbeit
 * (processing) → geliefert (completed).
 */
enum OrderStatus: string
{
    /** Bestellung angelegt, Zahlung noch nicht abgeschlossen (z. B. PayPal-Weiterleitung). */
    case Pending = 'pending';

    /** Wartet auf Überweisung. */
    case OnHold = 'on_hold';

    /** Bezahlt, wird bearbeitet. */
    case Processing = 'processing';

    /** Geliefert, Bestellung abgeschlossen. */
    case Completed = 'completed';

    case Cancelled = 'cancelled';

    case Refunded = 'refunded';

    case Failed = 'failed';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.order_status.'.$this->value);
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Pending => Color::GRAY,
            self::OnHold => Color::YELLOW,
            self::Processing => Color::BLUE,
            self::Completed => Color::GREEN,
            self::Cancelled, self::Failed => Color::RED,
            self::Refunded => Color::PURPLE,
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::OnHold, self::Processing, self::Cancelled, self::Failed],
            self::OnHold => [self::Processing, self::Cancelled],
            self::Processing => [self::Completed, self::OnHold, self::Cancelled, self::Refunded],
            self::Completed => [self::Processing, self::Refunded],
            self::Failed => [self::Pending, self::Processing, self::Cancelled],
            self::Cancelled => [self::Pending, self::Processing],
            self::Refunded => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return \in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Status, in denen die Bestellung als bezahlt gilt (für Umsatz und Downloads).
     */
    public function isPaid(): bool
    {
        return \in_array($this, [self::Processing, self::Completed], true);
    }

    /**
     * Status, die eine Bearbeitung durch den Shop-Betreiber erfordern.
     */
    public function needsAttention(): bool
    {
        return \in_array($this, [self::OnHold, self::Processing], true);
    }
}
