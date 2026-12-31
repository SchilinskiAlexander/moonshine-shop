<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bestellposition mit Momentaufnahme von Name, Preis und Steuer.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $parent_item_id
 * @property int|null $product_id
 * @property string $name
 * @property string|null $sku
 * @property int $quantity
 * @property int $unit_price
 * @property int $subtotal
 * @property int $discount
 * @property int $tax_rate
 * @property int $tax_amount
 * @property int $total
 * @property array<string, mixed>|null $options
 * @property list<array{label: string, amount: int}>|null $fees einmalige Gebühren der Position
 * @property array<string, mixed>|null $meta verborgene Positionsdaten (ProductConfigurator)
 * @property int|null $wp_id
 */
class OrderItem extends Model
{
    protected $table = 'shop_order_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'tax_rate' => 'integer',
            'tax_amount' => 'integer',
            'total' => 'integer',
            'options' => 'array',
            'fees' => 'array',
            'meta' => 'array',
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
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_item_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_item_id');
    }
}
