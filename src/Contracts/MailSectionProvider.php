<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Zusätzliche Abschnitte in Shop-Mails, z. B. Download-Links für fertige
 * Designs (moonshine-order-files). Jeder Abschnitt ist Markdown; Werte von
 * Kunden müssen vom Anbieter escaped werden.
 *
 * Umsetzungen werden mit `$app->tag([...], MailSectionProvider::TAG)` registriert.
 */
interface MailSectionProvider
{
    public const string TAG = 'moonshine-shop.mail-sections';

    /**
     * @return list<string>
     */
    public function sectionsFor(Order $order, ShopMailType $type): array;
}
