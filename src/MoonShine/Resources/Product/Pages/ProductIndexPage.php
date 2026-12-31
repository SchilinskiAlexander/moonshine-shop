<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\Pages;

use Illuminate\Http\Request;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Laravel\Fields\Relationships\BelongsToMany;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\AlpineJs;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\JsEvent;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Enums\ProductStatus;
use SchilinskiAlexander\MoonShineShop\Enums\ProductType;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Category\CategoryResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;

/**
 * Produktliste: Status je Zeile direkt änderbar, für markierte Produkte gesammelt.
 *
 * @extends IndexPage<ProductResource>
 */
class ProductIndexPage extends IndexPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make()->sortable(),
            Translatable::make(Label::field('name'), 'name'),
            Text::make(Label::field('sku'), 'sku'),
            Enum::make(Label::field('type'), 'type')->attach(ProductType::class),
            // Status direkt in der Liste änderbar.
            Enum::make(Label::field('status'), 'status')->attach(ProductStatus::class)->updateOnPreview(),
            Money::make(Label::field('price'), 'price')->sortable(),
            Money::make(Label::field('sale_price'), 'sale_price'),
            // Gleichnamige Unterkategorien verschiedener Hauptkategorien nur einmal.
            Text::make(Label::field('categories'), 'categories', static fn (Product $product): string => $product->categories
                ->map(static fn (Category $category): string => (string) $category->name)
                ->unique()
                ->implode(', ')),
            Switcher::make(Label::field('is_featured'), 'is_featured')->updateOnPreview(),
            ...self::extensionFields(),
        ];
    }

    /**
     * Spalten der Erweiterungen (z. B. zugeordnete Shops).
     *
     * @return list<FieldContract>
     */
    private static function extensionFields(): array
    {
        $fields = [];

        foreach (ProductFormPage::extensions() as $extension) {
            array_push($fields, ...$extension->indexFields());
        }

        return $fields;
    }

    /**
     * Sammelaktionen „Auswahl: Veröffentlicht / Privat / Entwurf“ für markierte Produkte.
     *
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        $buttons = parent::buttons();

        foreach (ProductStatus::cases() as $status) {
            $buttons->add(
                ActionButton::make((string) __('moonshine-shop::admin.actions.set_status', ['status' => $status->toString()]))
                    ->method('setStatus', ['status' => $status->value], events: [
                        AlpineJs::event(JsEvent::TABLE_UPDATED, $this->getListComponentName()),
                    ])
                    ->bulk(),
            );
        }

        return $buttons;
    }

    #[AsyncMethod]
    public function setStatus(Request $request): JsonResponse
    {
        $status = ProductStatus::tryFrom($request->string('status')->value()) ?? abort(422);
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        if ($ids === []) {
            return (new JsonResponse)->toast((string) __('moonshine-shop::admin.actions.nothing_selected'), ToastType::ERROR);
        }

        // Einzeln speichern, damit Modell-Ereignisse (z. B. Suchindex, Cache) greifen.
        $count = 0;
        Product::query()->whereKey($ids)->each(static function (Product $product) use ($status, &$count): void {
            $product->update(['status' => $status]);
            $count++;
        });

        return (new JsonResponse)->toast((string) __('moonshine-shop::admin.actions.products_status_changed', [
            'count' => $count,
            'status' => $status->toString(),
        ]), ToastType::SUCCESS);
    }

    /**
     * @return list<FieldContract>
     */
    protected function filters(): iterable
    {
        return [
            Enum::make(Label::field('status'), 'status')->attach(ProductStatus::class)->nullable(),
            Enum::make(Label::field('type'), 'type')->attach(ProductType::class)->nullable(),
            BelongsToMany::make(
                Label::field('categories'),
                'categories',
                formatted: static fn (Category $category): string => (string) $category->name,
                resource: CategoryResource::class,
            )->selectMode(),
        ];
    }
}
