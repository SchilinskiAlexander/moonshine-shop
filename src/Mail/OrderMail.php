<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShop\Contracts\MailAttachmentProvider;
use SchilinskiAlexander\MoonShineShop\Contracts\MailSectionProvider;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Eine Mail zu einer Bestellung. Art (Bestätigung, Zahlung eingegangen …)
 * bestimmt Betreff und Text; Anhänge kommen von den registrierten Anbietern.
 */
class OrderMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly ShopMailType $type,
    ) {
        $this->locale($order->locale);
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: (string) __("moonshine-shop::mail.{$this->type->value}.subject", [
                'number' => $this->order->number,
                'shop' => config('app.name'),
            ]),
            replyTo: $this->type === ShopMailType::NewOrderAdmin ? [$this->order->email] : [],
        );
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing('lineItems.children', 'coupons');

        return new Content(
            markdown: 'moonshine-shop::mail.order',
            with: [
                'order' => $order,
                'type' => $this->type,
                'bank' => $order->payment_method === 'bacs' && ! $order->isPaid() ? (array) config('moonshine-shop.payments.bacs') : null,
                'orderUrl' => ChannelUrl::forOrder($order, 'order.received', ['key' => $order->order_key]),
                'sections' => $this->sections($order),
            ],
        );
    }

    /**
     * Abschnitte aus Plugins (Markdown).
     *
     * @return list<string>
     */
    private function sections(Order $order): array
    {
        $sections = [];

        /** @var iterable<MailSectionProvider> $providers */
        $providers = app()->tagged(MailSectionProvider::TAG);

        foreach ($providers as $provider) {
            $sections = [...$sections, ...$provider->sectionsFor($order, $this->type)];
        }

        return $sections;
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];

        /** @var iterable<MailAttachmentProvider> $providers */
        $providers = app()->tagged(MailAttachmentProvider::TAG);

        foreach ($providers as $provider) {
            $attachments = [...$attachments, ...$provider->attachmentsFor($this->order, $this->type)];
        }

        return $attachments;
    }
}
