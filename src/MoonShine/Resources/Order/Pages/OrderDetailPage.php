<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\Pages;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Badge;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Metrics\Wrapped\ValueMetric;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineShop\Contracts\OrderAdminExtension;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Enums\PaymentStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\CustomerResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderItemResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderNoteResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineShop\Support\OrderPurger;
use SchilinskiAlexander\MoonShineShop\Support\Price;

/**
 * @extends DetailPage<OrderResource>
 */
class OrderDetailPage extends DetailPage
{
    public function getTitle(): string
    {
        $item = $this->getResource()?->getItem();

        return $item instanceof Order && filled($item->number)
            ? (string) __('moonshine-shop::admin.order_card.title', ['number' => $item->number])
            : parent::getTitle();
    }

    /**
     * Kopf über den Feldern: Status, Zahlung, Datum, Kunde und Kennzahlen.
     *
     * @return list<ComponentContract>
     */
    protected function topLayer(): array
    {
        $order = $this->getResourceOrFail()->getItem();

        if (! $order instanceof Order) {
            return parent::topLayer();
        }

        $t = static fn (string $key, array $replace = []): string => (string) __('moonshine-shop::admin.order_card.'.$key, $replace);
        $metric = static fn (string $label, string $value, string $icon): ValueMetric => ValueMetric::make($label)->value($value)->icon($icon)->columnSpan(3, 6);

        return [
            ...parent::topLayer(),
            Grid::make([
                Column::make([Box::make([
                    FlexibleRender::make(self::headline($order)),
                    // Oben statt unter den Feldern: am Handy ohne Scrollen erreichbar.
                    $this->getResourceOrFail()->copyButton()
                        ->setData($this->getResourceOrFail()->getCaster()->cast($order))
                        ->class('mt-4'),
                ])]),
                $metric($t('total'), Price::format($order->total), 'banknotes'),
                $metric($t('items'), (string) $order->items()->whereNull('parent_item_id')->sum('quantity'), 'shopping-bag'),
                $metric($t('payment'), $order->payment_method_title ?: '–', 'credit-card'),
                $metric($t('paid_at'), $order->paid_at?->format('d.m.Y') ?? $t('unpaid'), 'calendar'),
            ]),
        ];
    }

    /**
     * „Testbestellung löschen“ neben Bearbeiten; mit Bestätigung per Bestellnummer.
     *
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        $t = static fn (string $key, array $replace = []): string => (string) __('moonshine-shop::admin.actions.'.$key, $replace);

        return parent::buttons()->add(
            ActionButton::make($t('purge'))
                ->icon('trash')
                ->error()
                ->method('purgeTestOrder')
                ->withConfirm(
                    title: static fn (mixed $order): string => $t('purge_title', ['number' => $order instanceof Order ? (string) $order->number : '']),
                    content: $t('purge_text'),
                    button: $t('purge'),
                    fields: [Text::make($t('purge_confirm'), 'confirm_number')->required()],
                ),
        );
    }

    #[AsyncMethod]
    public function purgeTestOrder(Request $request, OrderPurger $purger): JsonResponse
    {
        $t = static fn (string $key, array $replace = []): string => (string) __('moonshine-shop::admin.actions.'.$key, $replace);

        $order = Order::query()->findOrFail($request->integer('resourceItem'));
        $number = (string) $order->number;

        if (trim($request->string('confirm_number')->value()) !== $number) {
            return (new JsonResponse)->toast($t('purge_mismatch'), ToastType::ERROR);
        }

        $purger->purge($order);

        return (new JsonResponse)
            ->toast($t('purged', ['number' => $number]), ToastType::SUCCESS)
            ->redirect($this->getResourceOrFail()->getIndexPageUrl());
    }

    private static function headline(Order $order): string
    {
        $customer = $order->user;
        $who = $customer instanceof Model
            ? '<a href="'.e(app(CustomerResource::class)->getDetailPageUrl($customer->getKey())).'" style="font-weight:600">'.e((string) $customer->getAttribute('name')).'</a>'
            : '<span style="font-weight:600">'.e($order->customerName()).'</span> <span style="opacity:.6">· '.e((string) __('moonshine-shop::admin.order_card.guest')).'</span>';

        return '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem">'
            .'<div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">'
            .Badge::make($order->status->toString(), $order->status->getColor())->render()
            .Badge::make($order->payment_status->toString(), $order->payment_status->getColor())->render()
            .'<span style="opacity:.8">'.e((string) __('moonshine-shop::admin.order_card.placed', ['date' => $order->created_at->format('d.m.Y H:i')])).'</span>'
            .'</div>'
            .'<div>'.$who.' <span style="opacity:.8">· <a href="mailto:'.e($order->email).'">'.e($order->email).'</a></span></div>'
            .'</div>';
    }

    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make(),
            Text::make(Label::field('number'), 'number'),
            Date::make(Label::field('created_at'), 'created_at')->format('d.m.Y H:i'),
            Enum::make(Label::field('status'), 'status')->attach(OrderStatus::class),
            Enum::make(Label::field('payment_status'), 'payment_status')->attach(PaymentStatus::class),
            Text::make(Label::field('payment_method'), 'payment_method_title'),
            Text::make(Label::field('transaction_id'), 'transaction_id'),
            Date::make(Label::field('paid_at'), 'paid_at')->format('d.m.Y H:i'),
            Date::make(Label::field('completed_at'), 'completed_at')->format('d.m.Y H:i'),
            Email::make(Label::field('email'), 'email'),
            BelongsTo::make(
                Label::field('customer'),
                'user',
                formatted: static fn (Model $user): string => $user->getAttribute('name').' ('.$user->getAttribute('email').')',
                resource: CustomerResource::class,
            )->nullable(),
            Preview::make(Label::field('billing'), 'billing', static fn (Order $order): string => self::formatAddress($order)),
            Textarea::make(Label::field('customer_note'), 'customer_note'),
            Preview::make(Label::field('consents'), 'consents', static fn (Order $order): string => implode('<br>', array_map(
                static fn (array $consent): string => '✓ '.e($consent['text']).' <span class="text-xs opacity-70">('.e(date('d.m.Y H:i', (int) strtotime($consent['accepted_at']))).')</span>',
                $order->consents ?? [],
            ))),
            Money::make(Label::field('subtotal'), 'subtotal'),
            Money::make(Label::field('discount_total'), 'discount_total'),
            Money::make(Label::field('total'), 'total'),
            Money::make(Label::field('tax_total'), 'tax_total'),

            HasMany::make(Label::tab('items'), 'items', resource: OrderItemResource::class)
                ->withoutModals(),

            HasMany::make(Label::tab('notes'), 'notes', resource: OrderNoteResource::class)
                ->creatable(),

            ...$this->extensionFields(),
        ];
    }

    /**
     * Felder aus Plugins (z. B. Design-Dateien).
     *
     * @return list<ComponentContract|FieldContract>
     */
    private function extensionFields(): array
    {
        $fields = [];

        /** @var iterable<OrderAdminExtension> $extensions */
        $extensions = app()->tagged(OrderAdminExtension::TAG);

        foreach ($extensions as $extension) {
            $fields = [...$fields, ...$extension->detailFields()];
        }

        return $fields;
    }

    private static function formatAddress(Order $order): string
    {
        $b = $order->billing;

        $lines = array_filter([
            $b['company'] ?? null,
            $order->customerName(),
            $b['address_1'] ?? null,
            $b['address_2'] ?? null,
            trim(($b['postcode'] ?? '').' '.($b['city'] ?? '')),
            $b['country'] ?? null,
            $b['phone'] ?? null,
        ], static fn (?string $line): bool => $line !== null && trim($line) !== '');

        return implode('<br>', array_map(static fn (string $line): string => e($line), $lines));
    }
}
