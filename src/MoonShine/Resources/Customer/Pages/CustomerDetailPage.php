<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\Pages;

use Illuminate\Database\Eloquent\Model;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\CustomerResource;

/**
 * Kundenansicht mit Kundenname als Titel, Kopf aus Erweiterungen (z. B. CRM-Kennzahlen)
 * und Knopf „Als Kunde anmelden“.
 *
 * @extends DetailPage<CustomerResource>
 */
class CustomerDetailPage extends DetailPage
{
    public function getTitle(): string
    {
        $item = $this->getResource()?->getItem();

        return $item instanceof Model && filled($item->getAttribute('name'))
            ? (string) $item->getAttribute('name')
            : parent::getTitle();
    }

    /**
     * @return list<ComponentContract>
     */
    protected function topLayer(): array
    {
        $components = parent::topLayer();
        $item = $this->getResourceOrFail()->getItem();

        if (! $item instanceof Model) {
            return $components;
        }

        foreach (CustomerIndexPage::extensions() as $extension) {
            $components = [...$components, ...$extension->detailHeader($item)];
        }

        return $components;
    }

    /**
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        return parent::buttons()->prepend($this->getResourceOrFail()->impersonationButton());
    }
}
