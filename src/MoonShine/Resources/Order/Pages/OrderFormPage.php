<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\Pages;

use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Bearbeiten einer Bestellung = Status weiterschalten mit optionaler Notiz.
 * Erlaubt sind nur die Übergänge aus `OrderStatus::allowedTransitions()`.
 *
 * @extends FormPage<OrderResource, Order>
 */
class OrderFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        $order = $this->getResource()?->getItem();
        $current = $order instanceof Order ? $order->status : OrderStatus::Pending;

        return [
            Box::make(Label::action('change_status'), [
                ID::make(),
                Select::make(Label::action('new_status'), 'status')
                    ->options(self::statusOptions($current))
                    ->onApply(static function (Order $item, mixed $value): Order {
                        $status = OrderStatus::tryFrom((string) $value);
                        $note = request()->string('status_note')->trim()->value();

                        if ($status !== null) {
                            $item->transitionTo($status, $note !== '' ? $note : null, (int) auth('moonshine')->id() ?: null);
                        }

                        return $item;
                    }),
                Textarea::make(Label::action('note'), 'status_note')->canApply(static fn (): bool => false),
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(OrderStatus $current): array
    {
        $options = [$current->value => $current->toString()];

        foreach ($current->allowedTransitions() as $status) {
            $options[$status->value] = $status->toString();
        }

        return $options;
    }

    protected function rules(DataWrapperContract $item): array
    {
        $current = $item->getOriginal()->status;

        return [
            'status' => ['required', Rule::in(array_keys(self::statusOptions($current)))],
            'status_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
