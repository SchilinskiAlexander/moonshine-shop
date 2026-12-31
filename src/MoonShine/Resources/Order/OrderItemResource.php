<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order;

use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Models\OrderItem;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineShop\Support\Price;

/**
 * Bestellpositionen, nur lesend innerhalb der Bestellung.
 *
 * @extends ModelResource<OrderItem>
 */
#[SkipMenu]
class OrderItemResource extends ModelResource
{
    protected string $model = OrderItem::class;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return Label::tab('items');
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, []);
    }

    protected function indexFields(): iterable
    {
        return [
            Text::make(Label::field('name'), 'name',
                static fn (OrderItem $item): string => ($item->parent_item_id !== null ? '└ ' : '').$item->name),
            Text::make(Label::field('sku'), 'sku'),
            Number::make(Label::field('quantity'), 'quantity'),
            Money::make(Label::field('unit_price'), 'unit_price'),
            Money::make(Label::field('total'), 'total'),
            Preview::make(Label::field('options'), 'options', static fn (OrderItem $item): string => self::formatOptions($item->options)),
            Preview::make(Label::field('fees'), 'fees', static fn (OrderItem $item): string => self::formatFees($item->fees)),
        ];
    }

    /**
     * Einmalige Gebühren als „Bezeichnung: Betrag“-Zeilen.
     *
     * @param  list<array{label: string, amount: int}>|null  $fees
     */
    public static function formatFees(?array $fees): string
    {
        return implode('<br>', array_map(
            static fn (array $fee): string => e($fee['label']).': '.e(Price::format((int) $fee['amount'])),
            $fees ?? [],
        ));
    }

    /**
     * Personalisierung als „Feld: Wert“-Zeilen.
     *
     * @param  array<string, mixed>|null  $options
     */
    public static function formatOptions(?array $options): string
    {
        if ($options === null || $options === []) {
            return '';
        }

        $lines = [];

        foreach ($options as $label => $value) {
            $text = \is_scalar($value) ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE);
            $lines[] = e($label).': '.e($text);
        }

        return implode('<br>', $lines);
    }
}
