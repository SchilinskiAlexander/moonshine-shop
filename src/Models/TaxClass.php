<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Steuerklasse, z. B. „Standard“.
 *
 * @property int $id
 * @property string $name
 * @property bool $is_default
 */
class TaxClass extends Model
{
    use HasTranslations;

    protected $table = 'shop_tax_classes';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * @return HasMany<TaxRate, $this>
     */
    public function rates(): HasMany
    {
        return $this->hasMany(TaxRate::class)->orderByDesc('priority');
    }

    /**
     * Passender Steuersatz für ein Land; Sätze ohne Land gelten überall.
     */
    public function rateFor(?string $country): ?TaxRate
    {
        return $this->rates
            ->sortByDesc(static fn (TaxRate $rate): int => ($rate->country !== null ? 1_000_000 : 0) + $rate->priority)
            ->first(static fn (TaxRate $rate): bool => $rate->country === null || $rate->country === $country);
    }

    public static function default(): ?self
    {
        return static::query()->where('is_default', true)->first();
    }
}
