<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineShop\Database\Factories\CategoryFactory;
use SchilinskiAlexander\MoonShineTranslatable\Concerns\HasTranslatableSlugs;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * Produktkategorie, verschachtelt über `parent_id`.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $sort
 * @property bool $is_active
 * @property int|null $wp_id
 */
#[UseFactory(CategoryFactory::class)]
class Category extends Model implements HasMedia
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    use HasTranslatableSlugs;
    use HasTranslations;
    use InteractsWithMedia;

    protected $table = 'shop_categories';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['name', 'slug', 'description'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'shop_category_product')->withPivot('is_primary');
    }

    /**
     * @param  Builder<Category>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Beschreibung als HTML (Markdown, HTML erlaubt; nur von Admins gepflegt).
     */
    public function descriptionHtml(): string
    {
        $content = trim((string) $this->description);

        return $content === ''
            ? ''
            : Str::markdown($content, ['html_input' => 'allow', 'allow_unsafe_links' => false]);
    }

    /**
     * Pfad aus den Slugs aller Elternkategorien, z. B. `cms-classic/zum-weihnachten`.
     */
    public function path(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $segments = [];
        $category = $this;
        $guard = 0;

        while ($category !== null && $guard++ < 20) {
            array_unshift($segments, $category->getTranslation('slug', $locale));
            $category = $category->parent;
        }

        return implode('/', $segments);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }
}
