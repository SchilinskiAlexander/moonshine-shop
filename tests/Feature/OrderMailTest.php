<?php

declare(strict_types=1);

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\Attachment;
use Illuminate\Support\Facades\Mail;
use SchilinskiAlexander\MoonShineShop\Contracts\MailAttachmentProvider;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Mail\OrderMail;
use SchilinskiAlexander\MoonShineShop\Mail\ShopMailType;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer;

beforeEach(function (): void {
    Mail::fake();
    config(['moonshine-shop.mail.admin_address' => 'shop@example.test']);
});

function mailOrder(array $attributes = []): Order
{
    $order = Order::factory()->create([
        'number' => '40010',
        'email' => 'kunde@example.test',
        'consents' => [[
            'key' => 'digital_waiver',
            'text' => 'Ich stimme ausdrücklich zu, dass mit der Ausführung des Vertrags vor Ablauf der Widerrufsfrist begonnen wird.',
            'accepted_at' => '2026-11-18T10:15:00+01:00',
        ]],
        ...$attributes,
    ]);
    $order->items()->create([
        'name' => 'Demo_Snowflake', 'quantity' => 1, 'unit_price' => 2400, 'subtotal' => 2400, 'total' => 2400,
        'options' => ['Text im Header' => 'Radio Sonne'],
    ]);

    return $order;
}

it('schickt bei Überweisung Bestellbestätigung und Admin-Hinweis, aber nur einmal', function (): void {
    $order = mailOrder();

    $order->transitionTo(OrderStatus::OnHold);

    Mail::assertQueued(OrderMail::class, static fn (OrderMail $mail): bool => $mail->type === ShopMailType::Confirmation && $mail->hasTo('kunde@example.test'));
    Mail::assertQueued(OrderMail::class, static fn (OrderMail $mail): bool => $mail->type === ShopMailType::NewOrderAdmin && $mail->hasTo('shop@example.test'));
    expect($order->fresh()?->confirmation_sent_at)->not->toBeNull();

    $order->transitionTo(OrderStatus::Processing);

    Mail::assertQueued(OrderMail::class, 3);
    Mail::assertQueued(OrderMail::class, static fn (OrderMail $mail): bool => $mail->type === ShopMailType::PaymentReceived);
});

it('schickt bei Online-Zahlung nur die Bestätigung, keine zusätzliche Zahlungsmail', function (): void {
    $order = mailOrder(['payment_method' => 'paypal']);

    $order->markPaid('paypal', 'CAP-1', 'PayPal');

    Mail::assertQueued(OrderMail::class, 2);
    Mail::assertNotQueued(OrderMail::class, static fn (OrderMail $mail): bool => $mail->type === ShopMailType::PaymentReceived);
});

it('schickt keine Mail für Bestellungen mit offener Online-Zahlung', function (): void {
    mailOrder(['payment_method' => 'paypal']);

    Mail::assertNothingQueued();
});

it('schickt Mails bei Abschluss, Storno und Erstattung', function (OrderStatus $from, OrderStatus $to, ShopMailType $type): void {
    $order = mailOrder(['status' => $from, 'confirmation_sent_at' => now()]);

    $order->transitionTo($to);

    Mail::assertQueued(OrderMail::class, static fn (OrderMail $mail): bool => $mail->type === $type);
})->with([
    [OrderStatus::Processing, OrderStatus::Completed, ShopMailType::Completed],
    [OrderStatus::OnHold, OrderStatus::Cancelled, ShopMailType::Cancelled],
    [OrderStatus::Processing, OrderStatus::Refunded, ShopMailType::Refunded],
]);

it('enthält Bankverbindung, Positionen, Personalisierung und die Erklärungen', function (): void {
    config(['moonshine-shop.payments.bacs.iban' => 'DE02 1203 0000 0000 2020 51']);
    $order = mailOrder(['payment_method' => 'bacs', 'payment_method_title' => 'Überweisung (Vorkasse)', 'total' => 2400]);

    $mail = new OrderMail($order, ShopMailType::Confirmation);

    $mail->assertHasSubject('Deine Bestellung 40010 bei Laravel');
    $mail->assertSeeInHtml('DE02 1203 0000 0000 2020 51');
    $mail->assertSeeInHtml('Demo_Snowflake');
    $mail->assertSeeInHtml('Text im Header: Radio Sonne');
    $mail->assertSeeInHtml('Deine Erklärungen bei der Bestellung');
    $mail->assertSeeInHtml('vor Ablauf der Widerrufsfrist begonnen wird');
    $mail->assertSeeInHtml('18.11.2026 10:15');
    $mail->assertSeeInHtml(route('shop.order.received', ['key' => $order->order_key]));
});

it('hängt Dateien registrierter Anbieter an', function (): void {
    $provider = new class implements MailAttachmentProvider
    {
        public function attachmentsFor(Order $order, ShopMailType $type): array
        {
            return $type === ShopMailType::Confirmation
                ? [Attachment::fromData(static fn (): string => 'PDF', 'AGB.pdf')->withMime('application/pdf')]
                : [];
        }
    };
    app()->instance('test.attachments', $provider);
    app()->tag(['test.attachments'], MailAttachmentProvider::TAG);

    $order = mailOrder();

    (new OrderMail($order, ShopMailType::Confirmation))->assertHasAttachedData('PDF', 'AGB.pdf', ['mime' => 'application/pdf']);
    expect((new OrderMail($order, ShopMailType::Completed))->attachments())->toBe([]);
});

it('spricht Kunden mit aufbereitetem Vornamen an', function (?string $firstName, string $greeting): void {
    $order = mailOrder(['billing' => ['first_name' => $firstName, 'last_name' => 'Muster', 'country' => 'DE']]);

    (new OrderMail($order, ShopMailType::Confirmation))->assertSeeInHtml($greeting);
})->with([
    'normal' => ['Eva', 'Hallo Eva,'],
    'klein' => ['sascha', 'Hallo Sascha,'],
    'groß' => ['PETER', 'Hallo Peter,'],
    'Doppelname klein' => ['kai-uwe', 'Hallo Kai-Uwe,'],
    'zwei Vornamen' => ['Hans Guenter', 'Hallo Hans Guenter,'],
    'gemischt bleibt' => ['McKenzie', 'Hallo McKenzie,'],
    'leer' => ['', 'Hallo,'],
    'fehlt' => [null, 'Hallo,'],
    'Unsinn' => ['123', 'Hallo,'],
]);

it('unterschreibt Kundenmails mit dem eingestellten Namen', function (): void {
    $order = mailOrder();

    config(['app.name' => 'Demo-Shop', 'moonshine-shop.mail.signature' => null]);
    (new OrderMail($order, ShopMailType::Confirmation))->assertSeeInOrderInHtml(['Viele Grüße', 'Demo-Shop']);

    config(['moonshine-shop.mail.signature' => 'Demo-Shop Team']);
    (new OrderMail($order, ShopMailType::Confirmation))->assertSeeInOrderInHtml(['Viele Grüße', 'Demo-Shop Team']);
    expect((new ResetPassword('t'))->toMail(new Customer)->salutation)->toEndWith('Demo-Shop Team');
});
