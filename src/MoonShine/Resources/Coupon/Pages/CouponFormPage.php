<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsToMany;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineShop\Enums\CouponType;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Coupon;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Decimal;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\CategoryResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Coupon\CouponResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * @extends FormPage<CouponResource, Coupon>
 */
class CouponFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            Box::make([
                ID::make(),
                Grid::make([
                    Column::make([
                        Text::make(Label::field('code'), 'code')->required(),
                        Enum::make(Label::field('type'), 'type')
                            ->attach(CouponType::class)
                            ->default(CouponType::Percent->value),
                        Decimal::make(Label::field('amount'), 'amount')
                            ->hint(Label::field('amount_hint'))
                            ->required(),
                        Text::make(Label::field('description'), 'description'),
                        Switcher::make(Label::field('is_active'), 'is_active')->default(true),
                    ])->columnSpan(6),
                    Column::make([
                        Date::make(Label::field('starts_at'), 'starts_at')->withTime()->nullable(),
                        Date::make(Label::field('expires_at'), 'expires_at')->withTime()->nullable(),
                        Number::make(Label::field('usage_limit'), 'usage_limit')->min(1)->nullable(),
                        Number::make(Label::field('usage_limit_per_user'), 'usage_limit_per_user')->min(1)->nullable(),
                        Number::make(Label::field('used_count'), 'used_count')->readonly(),
                    ])->columnSpan(6),
                ]),
            ]),
            Box::make(Label::tab('restrictions'), [
                Grid::make([
                    Column::make([
                        Money::make(Label::field('minimum_amount'), 'minimum_amount')->nullable(),
                        Money::make(Label::field('maximum_amount'), 'maximum_amount')->nullable(),
                    ])->columnSpan(6),
                    Column::make([
                        Switcher::make(Label::field('individual_use'), 'individual_use'),
                        Switcher::make(Label::field('exclude_sale_items'), 'exclude_sale_items'),
                    ])->columnSpan(6),
                ]),
                Textarea::make(Label::field('allowed_emails'), 'allowed_emails')
                    ->changeFill(static fn (Coupon $coupon): string => implode("\n", $coupon->allowed_emails ?? []))
                    ->onApply(static function (Coupon $coupon, mixed $value): Coupon {
                        $emails = preg_split('/[\s,;]+/', mb_strtolower((string) $value)) ?: [];
                        $emails = array_values(array_unique(array_filter($emails)));
                        $coupon->allowed_emails = $emails !== [] ? $emails : null;

                        return $coupon;
                    }),
            ]),
            Box::make(Label::tab('restriction_items'), [
                Grid::make([
                    Column::make([
                        $this->productSelect('restricted_products', 'restrictedProducts')
                            ->hint(Label::field('restrictions_hint')),
                        $this->categorySelect('restricted_categories', 'restrictedCategories'),
                    ])->columnSpan(6),
                    Column::make([
                        $this->productSelect('excluded_products', 'excludedProducts'),
                        $this->categorySelect('excluded_categories', 'excludedCategories'),
                    ])->columnSpan(6),
                ]),
            ]),
        ];
    }

    private function productSelect(string $label, string $relation): BelongsToMany
    {
        return BelongsToMany::make(
            Label::field($label),
            $relation,
            formatted: static fn (Product $product): string => (string) $product->name,
            resource: ProductResource::class,
        )->selectMode()->asyncSearch();
    }

    private function categorySelect(string $label, string $relation): BelongsToMany
    {
        return BelongsToMany::make(
            Label::field($label),
            $relation,
            formatted: static fn (Category $category): string => $category->parent !== null
                ? $category->parent->name.' › '.$category->name
                : (string) $category->name,
            resource: CategoryResource::class,
        )->selectMode();
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            'code' => [
                'required', 'string', 'max:100',
                Rule::unique('shop_coupons', 'code')->ignore($item->getKey()),
            ],
            'type' => ['required', Rule::enum(CouponType::class)],
            'amount' => request('type') === CouponType::Percent->value
                ? ['required', 'numeric', 'min:0', 'max:100']
                : ['required', 'numeric', 'min:0'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'minimum_amount' => ['nullable', 'numeric', 'min:0'],
            'maximum_amount' => ['nullable', 'numeric', 'min:0', 'gte:minimum_amount'],
        ];
    }
}
