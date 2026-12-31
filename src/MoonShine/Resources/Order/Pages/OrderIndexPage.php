<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\Pages;

use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Metrics\Wrapped\ValueMetric;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\DateRange;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Enums\OrderStatus;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineShop\Support\SalesStatistics;

/**
 * @extends IndexPage<OrderResource>
 */
class OrderIndexPage extends IndexPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return array_values(array_filter([
            ID::make()->sortable(),
            Text::make(Label::field('number'), 'number'),
            // Shop-Spalte nur, wenn es mehrere Kanäle gibt.
            self::multipleChannels() ? Text::make(Label::field('channel'), 'channel', static fn (Order $order): string => $order->channelLabel()) : null,
            Date::make(Label::field('created_at'), 'created_at')->format('d.m.Y H:i')->sortable(),
            Text::make(Label::field('customer'), 'billing', static fn (Order $order): string => $order->customerName()),
            Email::make(Label::field('email'), 'email'),
            Enum::make(Label::field('status'), 'status')->attach(OrderStatus::class),
            Money::make(Label::field('total'), 'total')->sortable(),
            Text::make(Label::field('payment_method'), 'payment_method_title'),
        ]));
    }

    /**
     * Kopier-Knopf (Bestellinhalt als Text) in jeder Zeile.
     *
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        return parent::buttons()->prepend($this->getResourceOrFail()->copyButton(compact: true));
    }

    /**
     * @return list<FieldContract>
     */
    protected function filters(): iterable
    {
        return array_filter([
            Enum::make(Label::field('status'), 'status')->attach(OrderStatus::class)->nullable(),
            DateRange::make(Label::field('created_at'), 'created_at'),
            Email::make(Label::field('email'), 'email'),
            self::multipleChannels() ? Select::make(Label::field('channel'), 'channel')->options(self::channelOptions())->nullable() : null,
        ]);
    }

    private static function multipleChannels(): bool
    {
        return app(ChannelRegistry::class)->count() > 1;
    }

    /**
     * @return array<string, string>
     */
    private static function channelOptions(): array
    {
        return array_map(static fn (Channel $channel): string => $channel->label, app(ChannelRegistry::class)->all());
    }

    /**
     * @return list<ComponentContract>
     */
    protected function metrics(): array
    {
        $stats = new SalesStatistics;

        return [
            ValueMetric::make(Label::metric('revenue_month'))
                ->value(static fn (): string => SalesStatistics::format($stats->revenueThisMonth()))
                ->icon('banknotes')
                ->columnSpan(3),
            ValueMetric::make(Label::metric('revenue_year'))
                ->value(static fn (): string => SalesStatistics::format($stats->revenueThisYear()))
                ->icon('chart-bar')
                ->columnSpan(3),
            ValueMetric::make(Label::metric('open_orders'))
                ->value(static fn (): int => $stats->countByStatus(OrderStatus::Processing))
                ->icon('paint-brush')
                ->iconColor(Color::BLUE)
                ->columnSpan(3),
            ValueMetric::make(Label::metric('awaiting_payment'))
                ->value(static fn (): int => $stats->countByStatus(OrderStatus::OnHold))
                ->icon('clock')
                ->iconColor(Color::YELLOW)
                ->columnSpan(3),
        ];
    }
}
