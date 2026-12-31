<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsToMany;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Fields\Relationships\ModelRelationField;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\Pages\CustomerDetailPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\Pages\CustomerFormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\Pages\CustomerIndexPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineShop\Support\Price;
use SchilinskiAlexander\MoonShineShop\Support\WordPressPassword;

/**
 * Kundenkonten des Shops (Model aus `moonshine-shop.user_model`, z. B. App\Models\User).
 * Angelegt werden sie über die Registrierung oder den Import; im Admin werden sie
 * angesehen, korrigiert oder gelöscht.
 *
 * @extends ModelResource<Model>
 */
#[Icon('users')]
#[Group('moonshine-shop::admin.menu.sales', 'banknotes', translatable: true)]
#[Order(15)]
class CustomerResource extends ModelResource
{
    protected string $column = 'name';

    // Volle Seitenzahlen mit Gesamtzahl der Kunden (statt nur „zurück/weiter“).
    protected bool $simplePaginate = false;

    protected int $itemsPerPage = 50;

    protected function onBoot(): void
    {
        parent::onBoot();
        $this->model = (string) config('moonshine-shop.user_model', 'App\\Models\\User');
    }

    public function getTitle(): string
    {
        return Label::resource('customers');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE);
    }

    protected function pages(): array
    {
        return [
            CustomerIndexPage::class,
            CustomerFormPage::class,
            CustomerDetailPage::class,
        ];
    }

    /**
     * „Als Kunde anmelden“: signierter, 5 Minuten gültiger Link; öffnet den Shop in neuem Tab.
     *
     * @param  bool  $compact  nur Symbol mit Tooltip (Tabellenzeile), sonst mit Text
     */
    public function impersonationButton(bool $compact = false): ActionButton
    {
        $label = (string) __('moonshine-shop::account.impersonation.button');

        return ActionButton::make(
            $compact ? '' : $label,
            fn (mixed $item): string => $item instanceof Model && ChannelUrl::has('impersonation.start')
                ? URL::temporarySignedRoute(ChannelUrl::name('impersonation.start'), now()->addMinutes(5), [
                    'customer' => $item->getKey(),
                    'zurueck' => $this->getDetailPageUrl($item->getKey()),
                ])
                : '#',
        )
            ->icon('arrow-right-end-on-rectangle')
            ->customAttributes(['title' => $label, 'aria-label' => $label])
            // Ohne Shop-Frontend (`routes.enabled` = false) gibt es kein Kundenkonto.
            ->canSee(static fn (): bool => ChannelUrl::has('impersonation.start'))
            ->blank();
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->withCount('shopOrders')->withMax('shopOrders', 'created_at');
    }

    protected function search(): array
    {
        return ['id', 'name', 'email'];
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make(Label::field('name'), 'name')->sortable(),
            Email::make(Label::field('email'), 'email')->sortable(),
            Date::make(Label::field('registered_at'), 'created_at')->format('d.m.Y')->sortable(),
            Number::make(Label::field('orders_count'), 'shop_orders_count')->sortable(),
            Date::make(Label::field('last_order_at'), 'shop_orders_max_created_at')->format('d.m.Y')->sortable(),
            ...$this->extensionFields('indexFields'),
        ];
    }

    /**
     * Felder aus Erweiterungen (z. B. CRM).
     *
     * @param  'indexFields'|'detailFields'|'formFields'  $method
     * @return list<FieldContract>
     */
    private function extensionFields(string $method): array
    {
        $fields = [];

        foreach (CustomerIndexPage::extensions() as $extension) {
            $fields = [...$fields, ...$extension->{$method}()];
        }

        /** @var list<FieldContract> $fields Komponenten werden in der Ansicht wie Felder gerendert. */
        return $fields;
    }

    protected function detailFields(): iterable
    {
        // Kennzahlen aus Erweiterungen direkt unter den Stammdaten, Listen (Relationen) nach den Bestellungen.
        $extension = $this->extensionFields('detailFields');
        $lists = array_values(array_filter($extension, static fn (FieldContract $field): bool => $field instanceof ModelRelationField));
        $facts = array_values(array_filter($extension, static fn (FieldContract $field): bool => ! $field instanceof ModelRelationField || $field instanceof BelongsToMany));
        $lists = array_values(array_filter($lists, static fn (FieldContract $field): bool => ! $field instanceof BelongsToMany));

        return [
            ID::make(),
            Text::make(Label::field('name'), 'name'),
            Email::make(Label::field('email'), 'email'),
            Date::make(Label::field('registered_at'), 'created_at')->format('d.m.Y H:i'),
            Switcher::make(Label::field('legacy_password'), 'password', static fn (Model $user): bool => WordPressPassword::isWordPressHash((string) $user->getRawOriginal('password')))
                ->readonly()
                ->hint(Label::field('legacy_password_hint')),
            ...$facts,
            HasMany::make(Label::resource('orders'), 'shopOrders', resource: OrderResource::class)
                ->fields([
                    Text::make(Label::field('number'), 'number'),
                    Date::make(Label::field('created_at'), 'created_at')->format('d.m.Y'),
                    Text::make(Label::field('status'), 'status', static fn (Model $order): string => $order->getAttribute('status')?->toString() ?? ''),
                    Text::make(Label::field('total'), 'total', static fn (Model $order): string => Price::format((int) $order->getAttribute('total'))),
                ])
                ->disableOutside(),
            ...$lists,
        ];
    }

    protected function formFields(): iterable
    {
        return [
            Text::make(Label::field('name'), 'name')->required(),
            Email::make(Label::field('email'), 'email')->required(),
            ...$this->extensionFields('formFields'),
        ];
    }
}
