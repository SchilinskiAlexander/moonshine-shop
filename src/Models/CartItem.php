<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Position im Warenkorb. Set-Teile verweisen über `parent_item_id` auf das Set.
 *
 * @property int $id
 * @property int $cart_id
 * @property int|null $parent_item_id
 * @property int $product_id
 * @property int $quantity
 * @property array<string, mixed>|null $options
 * @property array<string, mixed>|null $meta verborgene Positionsdaten (ProductConfigurator)
 */
class CartItem extends Model
{
    protected $table = 'shop_cart_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'options' => 'array',
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<CartItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_item_id');
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_item_id');
    }
}
