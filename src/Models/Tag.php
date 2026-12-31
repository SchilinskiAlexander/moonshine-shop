<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use SchilinskiAlexander\MoonShineTranslatable\Concerns\HasTranslatableSlugs;
use Spatie\Translatable\HasTranslations;

/**
 * Produkt-Schlagwort.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int|null $wp_id
 */
class Tag extends Model
{
    use HasTranslatableSlugs;
    use HasTranslations;

    protected $table = 'shop_tags';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['name', 'slug'];

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'shop_product_tag');
    }
}
