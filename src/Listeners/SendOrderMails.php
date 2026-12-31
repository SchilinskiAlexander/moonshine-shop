<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Listeners;

use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Events\OrderStatusChanged;
use SchilinskiAlexander\MoonShineShop\Mail\OrderMail;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Verschickt die Mails zu Statuswechseln einer Bestellung.
 *
 * - „Wartet auf Überweisung“ oder „In Bearbeitung“: Bestellbestätigung (einmalig) + Admin-Hinweis
 * - „In Bearbeitung“ nach bereits verschickter Bestätigung: Zahlung eingegangen
 * - „Abgeschlossen“, „Storniert“, „Erstattet“: jeweilige Mail
 *
 * Bestellungen mit offener Online-Zahlung (Status „Zahlung ausstehend“) bekommen
 * noch keine Mail, damit abgebrochene Zahlungen keine Bestätigung auslösen.
 */
final class SendOrderMails
{
    public function handle(OrderStatusChanged $event): void
    {
        if (! config('moonshine-shop.mail.enabled', true)) {
            return;
        }

        $order = $event->order;

        // Bestellungen ohne Kanal (Kasse, Admin) verschicken ihre Belege dann selbst.
        if ((bool) config('moonshine-shop.mail.only_channel_orders', false) && $order->channel === null) {
            return;
        }

        match ($event->to) {
            OrderStatus::OnHold => $this->sendConfirmation($order),
            OrderStatus::Processing => $order->confirmation_sent_at === null
                ? $this->sendConfirmation($order)
                : $this->send($order, ShopMailType::PaymentReceived),
            OrderStatus::Completed => $this->send($order, ShopMailType::Completed),
            OrderStatus::Cancelled => $this->send($order, ShopMailType::Cancelled),
            OrderStatus::Refunded => $this->send($order, ShopMailType::Refunded),
            default => null,
        };
    }

    private function sendConfirmation(Order $order): void
    {
        if ($order->confirmation_sent_at !== null) {
            return;
        }

        $order->forceFill(['confirmation_sent_at' => now()])->save();

        $this->send($order, ShopMailType::Confirmation);

        $admin = config('moonshine-shop.mail.admin_address');

        if (\is_string($admin) && $admin !== '') {
            Mail::to($admin)->locale('de')->queue(new OrderMail($order, ShopMailType::NewOrderAdmin));
        }
    }

    private function send(Order $order, ShopMailType $type): void
    {
        Mail::to($order->email, $order->customerName() !== '' ? $order->customerName() : null)
            ->queue(new OrderMail($order, $type));
    }
}
