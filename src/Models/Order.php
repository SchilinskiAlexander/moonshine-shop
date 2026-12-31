<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Database\Factories\OrderFactory;
use SchilinskiAlexander\MoonShineShop\Enums\NoteAuthorType;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Events\OrderStatusChanged;
use SchilinskiAlexander\MoonShineShop\Exceptions\InvalidOrderStatusTransition;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Bestellung. Beträge in Cent.
 *
 * @property int $id
 * @property string|null $number
 * @property string|null $channel Kanal (Shop), null bei Kasse und Admin
 * @property string|null $order_key
 * @property string|null $billing_country
 * @property int|null $user_id
 * @property OrderStatus $status
 * @property string $email
 * @property array<string, string|null> $billing
 * @property string $currency
 * @property int $subtotal
 * @property int $discount_total
 * @property int $tax_total
 * @property int $total
 * @property bool $prices_include_tax
 * @property string|null $tax_exemption Grund einer Steuerbefreiung, z. B. reverse_charge
 * @property string|null $payment_method
 * @property string|null $payment_method_title
 * @property PaymentStatus $payment_status
 * @property string|null $transaction_id
 * @property Carbon|null $paid_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $confirmation_sent_at
 * @property string|null $customer_note
 * @property list<array{key: string, text: string, accepted_at: string}>|null $consents
 * @property string $locale
 * @property string|null $ip
 * @property string|null $user_agent
 * @property int|null $wp_id
 * @property Carbon $created_at
 */
#[UseFactory(OrderFactory::class)]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $table = 'shop_orders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'billing' => 'array',
            'consents' => 'array',
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'tax_total' => 'integer',
            'total' => 'integer',
            'prices_include_tax' => 'boolean',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (Order $order): void {
            $order->order_key ??= 'wd_'.Str::random(32);
            $order->billing_country ??= $order->billing['country'] ?? null;
        });
    }

    /**
     * Alle Positionen, einschließlich Set-Teilen.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Positionen der obersten Ebene (ohne Set-Teile).
     *
     * @return HasMany<OrderItem, $this>
     */
    public function lineItems(): HasMany
    {
        return $this->items()->whereNull('parent_item_id');
    }

    /**
     * @return HasMany<OrderNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest();
    }

    /**
     * @return HasMany<OrderRefund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(OrderRefund::class);
    }

    /**
     * @return HasMany<OrderCoupon, $this>
     */
    public function coupons(): HasMany
    {
        return $this->hasMany(OrderCoupon::class);
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(ShopConfig::userModel(), 'user_id');
    }

    /**
     * Anzeigename des Kanals; „—“ für Bestellungen ohne Kanal (Kasse, Admin).
     */
    public function channelLabel(): string
    {
        if ($this->channel === null) {
            return '—';
        }

        return app(ChannelRegistry::class)->find($this->channel)->label ?? $this->channel;
    }

    public function customerName(): string
    {
        return trim(($this->billing['first_name'] ?? '').' '.($this->billing['last_name'] ?? ''));
    }

    public function refundedTotal(): int
    {
        return (int) $this->refunds()->sum('amount');
    }

    /**
     * Wechselt den Status, protokolliert ihn als Notiz und löst ein Event aus.
     *
     * @throws InvalidOrderStatusTransition
     */
    public function transitionTo(OrderStatus $status, ?string $note = null, ?int $adminId = null): void
    {
        $from = $this->status;

        if ($from === $status) {
            return;
        }

        if (! $from->canTransitionTo($status)) {
            throw InvalidOrderStatusTransition::between($from, $status);
        }

        $this->status = $status;

        if ($status->isPaid() && $this->paid_at === null) {
            $this->paid_at = now();
            $this->payment_status = PaymentStatus::Paid;
        }

        if ($status === OrderStatus::Completed) {
            $this->completed_at ??= now();
        }

        $this->save();

        $this->addNote(
            trim(__('moonshine-shop::messages.status_changed', ['from' => $from->toString(), 'to' => $status->toString()]).' '.($note ?? '')),
            $adminId !== null ? NoteAuthorType::Admin : NoteAuthorType::System,
            $adminId,
        );

        event(new OrderStatusChanged($this, $from, $status));
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid || $this->paid_at !== null;
    }

    /**
     * Bestellung kann (erneut) bezahlt werden, z. B. nach abgebrochener Zahlung.
     */
    public function needsPayment(): bool
    {
        return ! $this->isPaid()
            && \in_array($this->status, [OrderStatus::Pending, OrderStatus::OnHold, OrderStatus::Failed], true);
    }

    /**
     * Zahlung eingegangen: Status „In Bearbeitung“, Zahlungsdaten setzen.
     * Mehrfache Aufrufe (Rücksprung und Webhook) sind unschädlich.
     */
    public function markPaid(string $gateway, ?string $transactionId = null, ?string $gatewayTitle = null): void
    {
        if ($this->isPaid()) {
            return;
        }

        $this->forceFill([
            'payment_method' => $gateway,
            'payment_method_title' => $gatewayTitle ?? $this->payment_method_title,
            'transaction_id' => $transactionId ?? $this->transaction_id,
        ])->save();

        $note = (string) __('moonshine-shop::messages.payment_received', [
            'gateway' => $gatewayTitle ?? $gateway,
            'reference' => $transactionId ?? '–',
        ]);

        // Nur unbezahlte Bestellungen weiterschalten; abgeschlossene bleiben abgeschlossen.
        $unpaid = [OrderStatus::Pending, OrderStatus::OnHold, OrderStatus::Failed, OrderStatus::Cancelled];

        if (\in_array($this->status, $unpaid, true) && $this->status->canTransitionTo(OrderStatus::Processing)) {
            $this->transitionTo(OrderStatus::Processing, $note);

            return;
        }

        $this->forceFill(['payment_status' => PaymentStatus::Paid, 'paid_at' => now()])->save();
        $this->addNote($note);
    }

    public function markPaymentFailed(string $reason): void
    {
        if ($this->isPaid()) {
            return;
        }

        $this->forceFill(['payment_status' => PaymentStatus::Failed])->save();

        if ($this->status->canTransitionTo(OrderStatus::Failed)) {
            $this->transitionTo(OrderStatus::Failed, $reason);

            return;
        }

        $this->addNote($reason);
    }

    public function addNote(string $content, NoteAuthorType $author = NoteAuthorType::System, ?int $authorId = null, bool $customerVisible = false): OrderNote
    {
        return $this->notes()->create([
            'content' => $content,
            'author_type' => $author,
            'author_id' => $authorId,
            'is_customer_visible' => $customerVisible,
        ]);
    }
}
