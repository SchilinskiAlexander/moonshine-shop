<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Warenkorb, für Gäste über ein Token im Cookie, für Kunden über `user_id`.
 *
 * @property int $id
 * @property string $token
 * @property string $channel
 * @property int|null $user_id
 * @property list<string>|null $coupon_codes
 * @property Carbon|null $expires_at
 */
class Cart extends Model
{
    protected $table = 'shop_carts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'coupon_codes' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (Cart $cart): void {
            $cart->token = $cart->token ?: Str::random(64);
            $cart->expires_at ??= now()->addDays((int) config('moonshine-shop.cart_lifetime_days', 30));
        });
    }

    /**
     * Alle Positionen, einschließlich Set-Teilen.
     *
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Positionen der obersten Ebene (ohne Set-Teile).
     *
     * @return HasMany<CartItem, $this>
     */
    public function lineItems(): HasMany
    {
        return $this->items()->whereNull('parent_item_id');
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(ShopConfig::userModel(), 'user_id');
    }

    public function isEmpty(): bool
    {
        return ! $this->items()->exists();
    }
}
