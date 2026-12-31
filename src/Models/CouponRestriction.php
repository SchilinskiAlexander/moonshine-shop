<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Einschränkung eines Gutscheins auf ein Produkt oder eine Kategorie.
 *
 * @property int $id
 * @property int $coupon_id
 * @property string $restrictable_type
 * @property int $restrictable_id
 * @property bool $is_excluded
 */
class CouponRestriction extends Model
{
    public $timestamps = false;

    protected $table = 'shop_coupon_restrictions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_excluded' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function restrictable(): MorphTo
    {
        return $this->morphTo();
    }
}
