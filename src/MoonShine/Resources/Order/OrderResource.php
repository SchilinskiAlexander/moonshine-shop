<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use SchilinskiAlexander\MoonShineShop\Models\Order as OrderModel;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\Pages\OrderDetailPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\Pages\OrderFormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\Pages\OrderIndexPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineShop\Support\OrderClipboard;

/**
 * Bestellungen. Angelegt werden sie über den Checkout; im Admin werden sie
 * angesehen, kommentiert und im Status weitergeschaltet.
 *
 * @extends ModelResource<OrderModel, OrderIndexPage, OrderFormPage, OrderDetailPage>
 */
#[Icon('clipboard-document-list')]
#[Group('moonshine-shop::admin.menu.sales', 'banknotes', translatable: true)]
#[Order(10)]
class OrderResource extends ModelResource
{
    protected string $model = OrderModel::class;

    protected string $column = 'number';

    protected bool $simplePaginate = true;

    /** Positionen für den Kopier-Knopf in jeder Zeile mitladen. */
    protected array $with = ['items'];

    public function getTitle(): string
    {
        return Label::resource('orders');
    }

    /**
     * „Inhalt kopieren“: Bestellnummer, Positionen mit Optionen und Set-Inhalt als Text
     * in die Zwischenablage (siehe OrderClipboard), z. B. zur Weitergabe an die Bearbeitung.
     *
     * @param  bool  $compact  nur Symbol mit Tooltip (Tabellenzeile), sonst mit Text
     */
    public function copyButton(bool $compact = false): ActionButton
    {
        $label = Label::action('copy_order');
        $done = json_encode(Label::action('copy_order_done'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return ActionButton::make($compact ? '' : $label)
            ->icon('clipboard-document')
            ->customAttributes(['title' => $label, 'aria-label' => $label])
            ->onAfterSet(static function (?DataWrapperContract $data, ActionButtonContract $button): void {
                $order = $data?->getOriginal();

                if ($order instanceof OrderModel) {
                    $button->customAttributes(['data-copy-text' => OrderClipboard::text($order)]);
                }
            })
            ->onClick(
                static fn (): string => "navigator.clipboard.writeText(\$el.dataset.copyText ?? '').then(() => MoonShine.ui.toast({$done}, 'success'))",
                'prevent',
            );
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            OrderIndexPage::class,
            OrderFormPage::class,
            OrderDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'number', 'email', 'billing', 'transaction_id'];
    }
}
