<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;
use SchilinskiAlexander\MoonShineShop\Database\Factories\CouponFactory;
use SchilinskiAlexander\MoonShineShop\Enums\CouponType;

/**
 * Gutschein. `amount` ist bei Prozent in Basispunkten (1500 = 15 %),
 * sonst in Cent.
 *
 * @property int $id
 * @property string $code
 * @property string|null $description
 * @property CouponType $type
 * @property int $amount
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 * @property int|null $usage_limit
 * @property int|null $usage_limit_per_user
 * @property int $used_count
 * @property int|null $minimum_amount
 * @property int|null $maximum_amount
 * @property bool $individual_use
 * @property bool $exclude_sale_items
 * @property list<string>|null $allowed_emails
 * @property bool $is_active
 * @property int|null $wp_id
 */
#[UseFactory(CouponFactory::class)]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected $table = 'shop_coupons';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'amount' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'usage_limit' => 'integer',
            'usage_limit_per_user' => 'integer',
            'used_count' => 'integer',
            'minimum_amount' => 'integer',
            'maximum_amount' => 'integer',
            'individual_use' => 'boolean',
            'exclude_sale_items' => 'boolean',
            'allowed_emails' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Codes werden klein und ohne Leerzeichen gespeichert.
     *
     * @return Attribute<string, string>
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: static fn (string $value): string => mb_strtolower(trim($value)),
        );
    }

    /**
     * @return HasMany<CouponRestriction, $this>
     */
    public function restrictions(): HasMany
    {
        return $this->hasMany(CouponRestriction::class);
    }

    /**
     * Produkte, auf die der Gutschein beschränkt ist.
     *
     * @return MorphToMany<Product, $this>
     */
    public function restrictedProducts(): MorphToMany
    {
        return $this->restrictedBy(Product::class, excluded: false);
    }

    /**
     * Produkte, für die der Gutschein nicht gilt.
     *
     * @return MorphToMany<Product, $this>
     */
    public function excludedProducts(): MorphToMany
    {
        return $this->restrictedBy(Product::class, excluded: true);
    }

    /**
     * Kategorien, auf die der Gutschein beschränkt ist.
     *
     * @return MorphToMany<Category, $this>
     */
    public function restrictedCategories(): MorphToMany
    {
        return $this->restrictedBy(Category::class, excluded: false);
    }

    /**
     * Kategorien, für die der Gutschein nicht gilt.
     *
     * @return MorphToMany<Category, $this>
     */
    public function excludedCategories(): MorphToMany
    {
        return $this->restrictedBy(Category::class, excluded: true);
    }

    /**
     * Sicht auf `shop_coupon_restrictions` für einen Typ und eine Richtung.
     * `withPivotValue` filtert beim Lesen und setzt den Wert beim Anlegen,
     * dadurch berührt `sync()` nur die passenden Einträge.
     *
     * @template TRelated of Model
     *
     * @param  class-string<TRelated>  $related
     * @return MorphToMany<TRelated, $this>
     */
    private function restrictedBy(string $related, bool $excluded): MorphToMany
    {
        return $this->morphedByMany($related, 'restrictable', 'shop_coupon_restrictions', 'coupon_id', 'restrictable_id')
            ->withPivotValue('is_excluded', $excluded);
    }

    /**
     * @return HasMany<CouponUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    /**
     * @param  Builder<Coupon>  $query
     */
    #[Scope]
    protected function byCode(Builder $query, string $code): void
    {
        $query->where('code', mb_strtolower(trim($code)));
    }

    /**
     * Gültig: aktiv, im Zeitraum und Gesamtlimit nicht erreicht.
     * Kundenbezogene Prüfungen (E-Mail, Limit je Kunde, Mindestbetrag) erfolgen beim Einlösen.
     */
    public function isValid(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->lte($at))
            && ($this->expires_at === null || $this->expires_at->gte($at))
            && ($this->usage_limit === null || $this->used_count < $this->usage_limit);
    }

    public function isPercent(): bool
    {
        return $this->type === CouponType::Percent;
    }
}
