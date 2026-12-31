<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\DiscountRule\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineShop\Enums\DiscountRuleType;
use SchilinskiAlexander\MoonShineShop\Models\DiscountRule;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\DiscountRule\DiscountRuleResource;

/**
 * Felder kommen aus `DiscountRuleResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<DiscountRuleResource, DiscountRule>
 */
class DiscountRuleFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(DiscountRuleType::class)],
            'amount' => ['required', 'numeric', 'min:0', 'max:100'],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer', 'exists:shop_categories,id'],
            'exclude_category_ids' => ['array'],
            'exclude_category_ids.*' => ['integer', 'exists:shop_categories,id'],
            'banner_text' => ['nullable', 'string', 'max:150'],
            'banner_url' => ['nullable', 'string', 'max:255'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }
}
