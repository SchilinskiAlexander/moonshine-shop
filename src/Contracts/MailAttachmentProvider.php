<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use Illuminate\Mail\Attachment;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Liefert Anhänge für Shop-Mails, z. B. Rechnung (moonshine-invoices) oder
 * AGB und Widerrufsbelehrung (moonshine-legal-de).
 *
 * Umsetzungen werden mit `$app->tag([...], MailAttachmentProvider::TAG)` registriert.
 */
interface MailAttachmentProvider
{
    public const string TAG = 'moonshine-shop.mail-attachments';

    /**
     * @return list<Attachment>
     */
    public function attachmentsFor(Order $order, ShopMailType $type): array;
}
