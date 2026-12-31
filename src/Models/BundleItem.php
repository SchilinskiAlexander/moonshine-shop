<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teil eines Sets mit optionalem Rabatt auf den Einzelpreis.
 *
 * @property int $id
 * @property int $bundle_id
 * @property int $product_id
 * @property int $sort
 * @property bool $is_optional
 * @property bool $is_hidden
 * @property int $discount Rabatt in Basispunkten (500 = 5 %)
 * @property int $min_quantity
 * @property int $max_quantity
 */
class BundleItem extends Model
{
    protected $table = 'shop_bundle_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_optional' => 'boolean',
            'is_hidden' => 'boolean',
            'discount' => 'integer',
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bundle_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Einzelpreis des Teils im Set in Cent, nach Rabatt (kaufmännisch gerundet).
     */
    public function unitPrice(): int
    {
        $price = $this->product->currentPrice();

        return (int) round($price * (10_000 - $this->discount) / 10_000);
    }

    /**
     * Einzelpreis im Set ohne Angebots- und Aktionspreis (für den Streichpreis).
     */
    public function listUnitPrice(): int
    {
        return (int) round($this->product->price * (10_000 - $this->discount) / 10_000);
    }
}
