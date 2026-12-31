<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\Pages;

use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Crud\QueryTags\QueryTag;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\DateRange;
use SchilinskiAlexander\MoonShineShop\Contracts\CustomerAdminExtension;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\CustomerResource;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Kundenliste mit Filtern und Schnellfiltern aus Erweiterungen (z. B. CRM-Segmente).
 *
 * @extends IndexPage<CustomerResource>
 */
class CustomerIndexPage extends IndexPage
{
    /**
     * Überschrift mit Gesamtzahl der Kunden, z. B. „Kunden · 1.693“.
     */
    public function getTitle(): string
    {
        $model = (string) config('moonshine-shop.user_model', 'App\\Models\\User');
        $count = class_exists($model) ? $model::query()->count() : 0;

        return parent::getTitle().' · '.number_format($count, 0, ',', '.');
    }

    protected function filters(): iterable
    {
        $filters = [
            DateRange::make(Label::field('registered_at'), 'created_at'),
        ];

        foreach (self::extensions() as $extension) {
            $filters = [...$filters, ...$extension->filters()];
        }

        return $filters;
    }

    /**
     * @return list<QueryTag>
     */
    protected function queryTags(): array
    {
        $tags = [];

        foreach (self::extensions() as $extension) {
            $tags = [...$tags, ...$extension->queryTags()];
        }

        return $tags;
    }

    /**
     * Zeilenknöpfe mit „Als Kunde anmelden“ vorne.
     *
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        return parent::buttons()->prepend($this->getResourceOrFail()->impersonationButton(compact: true));
    }

    /**
     * @return iterable<CustomerAdminExtension>
     */
    public static function extensions(): iterable
    {
        /** @var iterable<CustomerAdminExtension> */
        return app()->tagged(CustomerAdminExtension::TAG);
    }
}
