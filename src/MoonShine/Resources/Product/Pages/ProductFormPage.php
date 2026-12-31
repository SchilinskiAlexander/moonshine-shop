<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Fields\Relationships\BelongsToMany;
use MoonShine\Laravel\Fields\Relationships\RelationRepeater;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Tabs;
use MoonShine\UI\Components\Tabs\Tab;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductAdminExtension;
use SchilinskiAlexander\MoonShineShop\Enums\ProductStatus;
use SchilinskiAlexander\MoonShineShop\Enums\ProductType;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\ProductAttributeValue;
use SchilinskiAlexander\MoonShineShop\Models\Tag;
use SchilinskiAlexander\MoonShineShop\Models\TaxClass;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\MediaImages;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Percent;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\CategoryResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\BundleItemResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\ProductAttribute\ProductAttributeValueResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Tag\TagResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\TaxClass\TaxClassResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

/**
 * @extends FormPage<ProductResource, Product>
 */
class ProductFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            Box::make([
                ID::make(),
                Tabs::make([
                    Tab::make(Label::tab('general'), [
                        Translatable::make(Label::field('name'), 'name')->required(),
                        Translatable::make(Label::field('slug'), 'slug')->hint(Label::field('slug_hint')),
                        Translatable::make(Label::field('short_description'), 'short_description')->textarea(),
                        Translatable::make(Label::field('description'), 'description')->textarea(),
                        Grid::make([
                            Column::make([
                                Enum::make(Label::field('type'), 'type')
                                    ->attach(ProductType::class)
                                    ->default(ProductType::Simple->value),
                            ])->columnSpan(4),
                            Column::make([
                                Enum::make(Label::field('status'), 'status')
                                    ->attach(ProductStatus::class)
                                    ->default(ProductStatus::Draft->value),
                            ])->columnSpan(4),
                            Column::make([
                                Text::make(Label::field('sku'), 'sku'),
                            ])->columnSpan(4),
                        ]),
                        Date::make(Label::field('published_at'), 'published_at')->withTime(),
                    ])->icon('information-circle'),

                    Tab::make(Label::tab('images'), [
                        MediaImages::forCollection(Label::field('images'), 'images')
                            ->multiple()
                            ->hint(Label::field('images_hint')),
                    ])->icon('photo'),

                    Tab::make(Label::tab('prices'), [
                        Grid::make([
                            Column::make([
                                Money::make(Label::field('price'), 'price')->required(),
                            ])->columnSpan(6),
                            Column::make([
                                Money::make(Label::field('sale_price'), 'sale_price')->nullable(),
                            ])->columnSpan(6),
                            Column::make([
                                Date::make(Label::field('sale_starts_at'), 'sale_starts_at')->withTime()->nullable(),
                            ])->columnSpan(6),
                            Column::make([
                                Date::make(Label::field('sale_ends_at'), 'sale_ends_at')->withTime()->nullable(),
                            ])->columnSpan(6),
                        ]),
                        BelongsTo::make(
                            Label::field('tax_class'),
                            'taxClass',
                            formatted: static fn (TaxClass $class): string => (string) $class->name,
                            resource: TaxClassResource::class,
                        )->nullable(),
                    ])->icon('currency-euro'),

                    Tab::make(Label::tab('assignment'), [
                        BelongsToMany::make(
                            Label::field('categories'),
                            'categories',
                            formatted: static fn (Category $category): string => $category->parent !== null
                                ? $category->parent->name.' › '.$category->name
                                : $category->name,
                            resource: CategoryResource::class,
                        )->selectMode(),
                        // Schlagwörter nur, wenn eingeschaltet (ohne registrierte Ressource gäbe es sonst einen Fehler).
                        ...((bool) config('moonshine-shop.tags', true) ? [
                            BelongsToMany::make(
                                Label::field('tags'),
                                'tags',
                                formatted: static fn (Tag $tag): string => (string) $tag->name,
                                resource: TagResource::class,
                            )->selectMode(),
                        ] : []),
                        BelongsToMany::make(
                            Label::field('attribute_values'),
                            'attributeValues',
                            formatted: static fn (ProductAttributeValue $value): string => $value->attribute->name.': '.$value->value,
                            resource: ProductAttributeValueResource::class,
                        )->selectMode(),
                        Grid::make([
                            Column::make([
                                Switcher::make(Label::field('is_virtual'), 'is_virtual')->default(true),
                                Switcher::make(Label::field('is_downloadable'), 'is_downloadable'),
                                Switcher::make(Label::field('sold_individually'), 'sold_individually')->default(true),
                            ])->columnSpan(6),
                            Column::make([
                                Switcher::make(Label::field('is_featured'), 'is_featured'),
                                Switcher::make(Label::field('reviews_allowed'), 'reviews_allowed')->default(true),
                                Number::make(Label::field('sort'), 'sort')->default(0),
                            ])->columnSpan(6),
                        ]),
                    ])->icon('rectangle-group'),

                    Tab::make(Label::tab('bundle'), [
                        RelationRepeater::make(Label::field('bundle_items'), 'bundleItems', resource: BundleItemResource::class)
                            ->fields([
                                ID::make(),
                                BelongsTo::make(
                                    Label::field('product'),
                                    'product',
                                    formatted: static fn (Product $product): string => (string) $product->name,
                                    resource: ProductResource::class,
                                )->asyncSearch(),
                                Percent::make(Label::field('discount'), 'discount')->default(0),
                                Switcher::make(Label::field('is_optional'), 'is_optional'),
                                Switcher::make(Label::field('is_hidden'), 'is_hidden'),
                                Number::make(Label::field('min_quantity'), 'min_quantity')->default(1)->min(0),
                                Number::make(Label::field('max_quantity'), 'max_quantity')->default(1)->min(1),
                                Number::make(Label::field('sort'), 'sort')->default(0),
                            ])
                            ->creatable(),
                    ])->icon('squares-plus'),

                    Tab::make(Label::tab('related'), [
                        BelongsToMany::make(
                            Label::field('upsells'),
                            'upsells',
                            formatted: static fn (Product $product): string => (string) $product->name,
                            resource: ProductResource::class,
                        )->selectMode()->asyncSearch(),
                        BelongsToMany::make(
                            Label::field('cross_sells'),
                            'crossSells',
                            formatted: static fn (Product $product): string => (string) $product->name,
                            resource: ProductResource::class,
                        )->selectMode()->asyncSearch(),
                    ])->icon('link'),
                    ...$this->extensionTabs(),
                ]),
            ]),
        ];
    }

    /**
     * @return list<Tab>
     */
    private function extensionTabs(): array
    {
        $tabs = [];

        foreach (self::extensions() as $extension) {
            array_push($tabs, ...$extension->formTabs());
        }

        return $tabs;
    }

    /**
     * Registrierte Erweiterungen (z. B. Shop-Zuordnung aus moonshine-shop-channels).
     *
     * @return list<ProductAdminExtension>
     */
    public static function extensions(): array
    {
        return array_values(array_filter(
            iterator_to_array(app()->tagged(ProductAdminExtension::TAG), false),
            static fn (mixed $extension): bool => $extension instanceof ProductAdminExtension,
        ));
    }

    protected function rules(DataWrapperContract $item): array
    {
        $extra = [];

        foreach (self::extensions() as $extension) {
            $extra = [...$extra, ...$extension->rules($item)];
        }

        return [
            ...$extra,
            ...Locales::rules('name', ['required', 'string', 'max:255']),
            ...Locales::rules('slug', ['nullable', 'string', 'max:255', 'alpha_dash']),
            ...Locales::rules('short_description', ['nullable', 'string']),
            ...Locales::rules('description', ['nullable', 'string']),
            'type' => ['required', Rule::enum(ProductType::class)],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('shop_products', 'sku')->ignore($item->getKey())],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'sale_ends_at' => ['nullable', 'date', 'after_or_equal:sale_starts_at'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:10240'],
            'bundleItems' => ['array'],
            'bundleItems.*.product_id' => ['required', 'integer', 'distinct', 'exists:shop_products,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationMessages(): array
    {
        $extra = [];

        foreach (self::extensions() as $extension) {
            $extra = [...$extra, ...$extension->messages()];
        }

        return [
            ...$extra,
            'images.*.image' => Label::field('images_invalid'),
            'images.*.max' => Label::field('images_too_large'),
        ];
    }
}
