<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Einlösung eines Gutscheins, Grundlage für Nutzungslimits.
 *
 * @property int $id
 * @property int $coupon_id
 * @property int|null $order_id
 * @property int|null $user_id
 * @property string $email
 */
class CouponUsage extends Model
{
    protected $table = 'shop_coupon_usages';

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
