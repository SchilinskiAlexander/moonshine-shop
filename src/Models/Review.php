<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SchilinskiAlexander\MoonShineShop\Support\ShopConfig;

/**
 * Produktbewertung (1–5 Sterne).
 *
 * @property int $id
 * @property int $product_id
 * @property int|null $user_id
 * @property string $author_name
 * @property string|null $author_email
 * @property int $rating
 * @property string|null $content
 * @property bool $is_approved
 * @property bool $is_verified_owner
 * @property int|null $wp_id
 */
class Review extends Model
{
    protected $table = 'shop_reviews';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_approved' => 'boolean',
            'is_verified_owner' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(ShopConfig::userModel(), 'user_id');
    }
}
