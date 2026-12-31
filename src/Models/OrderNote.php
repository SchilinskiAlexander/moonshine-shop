<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SchilinskiAlexander\MoonShineShop\Enums\NoteAuthorType;

/**
 * Notiz zu einer Bestellung (intern oder für den Kunden sichtbar).
 *
 * @property int $id
 * @property int $order_id
 * @property NoteAuthorType $author_type
 * @property int|null $author_id
 * @property string $content
 * @property bool $is_customer_visible
 * @property int|null $wp_id
 */
class OrderNote extends Model
{
    protected $table = 'shop_order_notes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'author_type' => NoteAuthorType::class,
            'is_customer_visible' => 'boolean',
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
