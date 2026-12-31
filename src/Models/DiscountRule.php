<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use SchilinskiAlexander\MoonShineShop\Enums\DiscountRuleType;
use SchilinskiAlexander\MoonShineShop\Support\Promotions;

/**
 * Automatische Rabattregel, z. B. 15 % auf eine Kategorie.
 *
 * @property int $id
 * @property string $name
 * @property DiscountRuleType $type
 * @property int $amount
 * @property array<string, mixed>|null $conditions
 * @property bool $is_active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property int $priority
 * @property bool $combine_with_coupons
 * @property string|null $banner_text
 * @property string|null $banner_url
 * @property bool $banner_countdown
 * @property int|null $wp_id
 */
class DiscountRule extends Model
{
    protected $table = 'shop_discount_rules';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => DiscountRuleType::class,
            'amount' => 'integer',
            'conditions' => 'array',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'priority' => 'integer',
            'combine_with_coupons' => 'boolean',
            'banner_countdown' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Geänderte Aktionen sofort berücksichtigen (z. B. Vorschau nach dem Speichern im Admin).
        $forget = static fn (): mixed => app()->resolved(Promotions::class) ? Promotions::instance()->forget() : null;
        static::saved($forget);
        static::deleted($forget);
    }

    public function isRunning(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->lte($at))
            && ($this->ends_at === null || $this->ends_at->gte($at));
    }
}
