<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Mail;

/**
 * Arten von Shop-Mails; bestimmen Betreff, Text und Anhänge.
 */
enum ShopMailType: string
{
    /** Bestellbestätigung (bei Überweisung mit Bankverbindung). */
    case Confirmation = 'confirmation';

    /** Zahlung eingegangen, Bestellung wird bearbeitet. */
    case PaymentReceived = 'payment_received';

    /** Bestellung abgeschlossen. */
    case Completed = 'completed';

    case Cancelled = 'cancelled';

    case Refunded = 'refunded';

    /** Benachrichtigung an den Shop-Betreiber. */
    case NewOrderAdmin = 'new_order_admin';
}
