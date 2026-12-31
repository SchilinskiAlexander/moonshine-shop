<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * Steuersatz in Basispunkten (1900 = 19 %), optional je Land.
 *
 * @property int $id
 * @property int $tax_class_id
 * @property string|null $country
 * @property int $rate
 * @property string $name
 * @property int $priority
 */
class TaxRate extends Model
{
    use HasTranslations;

    protected $table = 'shop_tax_rates';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'rate' => 'integer',
            'priority' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TaxClass, $this>
     */
    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    /**
     * Steuersatz in Prozent, z. B. 19.0.
     */
    public function percent(): float
    {
        return $this->rate / 100;
    }
}
