<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SchilinskiAlexander\MoonShineShop\Database\Factories\ProductFactory;
use SchilinskiAlexander\MoonShineShop\Enums\ProductRelationType;
use SchilinskiAlexander\MoonShineShop\Enums\ProductStatus;
use SchilinskiAlexander\MoonShineShop\Enums\ProductType;
use SchilinskiAlexander\MoonShineShop\Support\Promotions;
use SchilinskiAlexander\MoonShineTranslatable\Concerns\HasTranslatableSlugs;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * Produkt (einfach oder Set). Preise in Cent, brutto.
 *
 * @property int $id
 * @property ProductType $type
 * @property ProductStatus $status
 * @property string $name
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $sku
 * @property int $price
 * @property int|null $sale_price
 * @property Carbon|null $sale_starts_at
 * @property Carbon|null $sale_ends_at
 * @property int|null $tax_class_id
 * @property bool $is_virtual
 * @property bool $is_downloadable
 * @property bool $sold_individually
 * @property bool $is_featured
 * @property bool $reviews_allowed
 * @property int $sort
 * @property int $sales_count
 * @property float $rating_avg
 * @property int $rating_count
 * @property Carbon|null $published_at
 * @property int|null $wp_id
 */
#[UseFactory(ProductFactory::class)]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasTranslatableSlugs;
    use HasTranslations;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $table = 'shop_products';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['name', 'slug', 'short_description', 'description'];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => ProductStatus::class,
            'price' => 'integer',
            'sale_price' => 'integer',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'is_virtual' => 'boolean',
            'is_downloadable' => 'boolean',
            'sold_individually' => 'boolean',
            'is_featured' => 'boolean',
            'reviews_allowed' => 'boolean',
            'rating_avg' => 'float',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'shop_category_product')->withPivot('is_primary');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'shop_product_tag');
    }

    /**
     * @return BelongsToMany<ProductAttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductAttributeValue::class, 'shop_attribute_value_product', 'product_id', 'attribute_value_id');
    }

    /**
     * @return BelongsTo<TaxClass, $this>
     */
    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    /**
     * Teile eines Sets.
     *
     * @return HasMany<BundleItem, $this>
     */
    public function bundleItems(): HasMany
    {
        return $this->hasMany(BundleItem::class, 'bundle_id')->orderBy('sort');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function upsells(): BelongsToMany
    {
        return $this->relatedProducts(ProductRelationType::Upsell);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function crossSells(): BelongsToMany
    {
        return $this->relatedProducts(ProductRelationType::CrossSell);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    private function relatedProducts(ProductRelationType $type): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'shop_product_relations', 'product_id', 'related_id')
            ->wherePivot('type', $type->value)
            ->withPivotValue('type', $type->value)
            ->orderByPivot('sort');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Im Shop sichtbare Produkte.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ProductStatus::Published)
            ->where(static fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * Ohne Einzelprodukte, die als „Design-Set“ (siehe isDesignSet) angeboten werden:
     * Der Katalog zeigt dann nur das Set mit den optionalen Extras.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function withoutSetSingles(Builder $query): void
    {
        $query->whereNotIn($this->qualifyColumn('id'), self::setSinglesQuery());
    }

    /**
     * IDs der Einzelprodukte, die einziges Pflichtteil eines veröffentlichten Sets sind.
     */
    public static function setSinglesQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('shop_bundle_items as item')
            ->select('item.product_id')
            ->join('shop_products as bundle', 'bundle.id', '=', 'item.bundle_id')
            ->where('item.is_optional', false)
            ->where('bundle.type', ProductType::Bundle->value)
            ->where('bundle.status', ProductStatus::Published->value)
            ->whereNull('bundle.deleted_at')
            ->where(static fn ($q) => $q->whereNull('bundle.published_at')->orWhere('bundle.published_at', '<=', now()))
            ->whereRaw('(select count(*) from shop_bundle_items required where required.bundle_id = item.bundle_id and required.is_optional = 0) = 1');
    }

    public function isBundle(): bool
    {
        return $this->type === ProductType::Bundle;
    }

    /**
     * Nur in Menge 1: am Produkt eingestellt oder shopweit (`moonshine-shop.single_quantity`).
     */
    public function hasSingleQuantity(): bool
    {
        return $this->sold_individually || (bool) config('moonshine-shop.single_quantity', false);
    }

    /**
     * Set aus genau einem Pflichtteil plus optionalen Extras (z. B. Design mit
     * Mittelbildern, Banner, Wallpaper). Im Shop die eigentliche Fassung des Designs.
     */
    public function isDesignSet(): bool
    {
        return $this->isBundle()
            && $this->bundleItems->where('is_optional', false)->count() === 1;
    }

    /**
     * Veröffentlichtes Design-Set, dessen einziges Pflichtteil dieses Produkt ist.
     */
    public function designSet(): ?self
    {
        if ($this->isBundle()) {
            return null;
        }

        return self::query()
            ->published()
            ->where('type', ProductType::Bundle)
            ->whereHas('bundleItems', fn (Builder $q) => $q->where('product_id', $this->id)->where('is_optional', false))
            ->with('bundleItems')
            ->get()
            ->first(static fn (self $set): bool => $set->isDesignSet());
    }

    public function isPublished(): bool
    {
        return $this->status === ProductStatus::Published
            && ($this->published_at === null || $this->published_at->isPast());
    }

    public function isOnSale(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->sale_price !== null
            && $this->sale_price < $this->price
            && ($this->sale_starts_at === null || $this->sale_starts_at->lte($at))
            && ($this->sale_ends_at === null || $this->sale_ends_at->gte($at));
    }

    /**
     * Aktueller Bruttopreis in Cent: Angebotspreis, falls aktiv, abzüglich eines
     * laufenden Aktionsrabatts (z. B. „10 % auf alles“, siehe Promotions).
     * Warenkorb, Bestellung und Anzeige nutzen alle diesen Preis.
     */
    public function currentPrice(?CarbonInterface $at = null): int
    {
        $price = $this->isOnSale($at) ? (int) $this->sale_price : $this->price;
        $promotion = $this->promotionPercent($at);

        return $promotion > 0 ? (int) round($price * (10_000 - $promotion) / 10_000) : $price;
    }

    /**
     * Laufender Aktionsrabatt in Basispunkten (0 = keiner).
     */
    public function promotionPercent(?CarbonInterface $at = null): int
    {
        return Promotions::percentFor($this, $at);
    }

    /**
     * Preis ohne Angebot und Aktion (Streichpreis); bei Sets ohne festen Preis die Pflichtteile.
     */
    public function listPrice(): int
    {
        if (! $this->isBundle() || $this->price > 0) {
            return $this->price;
        }

        return (int) $this->bundleItems
            ->where('is_optional', false)
            ->sum(static fn (BundleItem $item): int => $item->listUnitPrice() * max(1, $item->min_quantity));
    }

    /**
     * Günstiger als der Listenpreis (Angebot oder Aktion) – dann mit Streichpreis anzeigen.
     */
    public function isReduced(): bool
    {
        return $this->displayPrice() < $this->listPrice();
    }

    /**
     * Beschreibung als HTML. Markdown wird umgewandelt; HTML ist erlaubt, da nur
     * Admins die Texte pflegen (übernommene WordPress-Texte sind HTML).
     */
    public function html(string $attribute = 'description'): string
    {
        $content = trim((string) $this->getAttribute($attribute));

        return $content === ''
            ? ''
            : Str::markdown($content, ['html_input' => 'allow', 'allow_unsafe_links' => false]);
    }

    /**
     * Preis für die Anzeige: bei Sets ohne festen Preis die Summe der Pflichtteile.
     */
    public function displayPrice(): int
    {
        if (! $this->isBundle() || $this->currentPrice() > 0) {
            return $this->currentPrice();
        }

        return (int) $this->bundleItems
            ->where('is_optional', false)
            ->sum(static fn (BundleItem $item): int => $item->unitPrice() * max(1, $item->min_quantity));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images');
        $this->addMediaCollection('downloads')->useDisk((string) config('moonshine-shop.downloads_disk', 'local'));
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('images')
            ->fit(Fit::Contain, 400, 400)
            ->format('webp');

        $this->addMediaConversion('large')
            ->performOnCollections('images')
            ->fit(Fit::Max, 1600, 1600)
            ->format('webp');
    }
}
