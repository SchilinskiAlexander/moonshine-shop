<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SchilinskiAlexander\MoonShineShop\Enums\AttributeType;
use Spatie\Translatable\HasTranslations;

/**
 * Produkteigenschaft, z. B. Farbe oder Feiertag.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property AttributeType $type
 * @property int $sort
 * @property int|null $wp_id
 */
class ProductAttribute extends Model
{
    use HasTranslations;

    protected $table = 'shop_attributes';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'type' => AttributeType::class,
            'sort' => 'integer',
        ];
    }

    /**
     * @return HasMany<ProductAttributeValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class, 'attribute_id')->orderBy('sort');
    }
}
