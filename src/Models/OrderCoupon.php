<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * In einer Bestellung eingelöster Gutschein mit Rabatt in Cent.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $coupon_id
 * @property string $code
 * @property int $discount
 */
class OrderCoupon extends Model
{
    protected $table = 'shop_order_coupons';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'discount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
