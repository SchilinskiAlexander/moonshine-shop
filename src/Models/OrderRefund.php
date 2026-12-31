<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Erstattung zu einer Bestellung, Betrag in Cent.
 *
 * @property int $id
 * @property int $order_id
 * @property int $amount
 * @property string|null $reason
 * @property int|null $refunded_by
 * @property string|null $payment_reference
 * @property int|null $wp_id
 * @property Carbon|null $created_at
 */
class OrderRefund extends Model
{
    protected $table = 'shop_order_refunds';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
