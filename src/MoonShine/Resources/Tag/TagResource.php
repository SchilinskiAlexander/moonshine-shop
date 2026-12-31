<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Tag;

use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\ID;
use SchilinskiAlexander\MoonShineShop\Models\Tag;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Tag\Pages\TagFormPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;

/**
 * Schlagwörter: einfache Resource ohne eigene Seiten-Klassen.
 *
 * @extends ModelResource<Tag>
 */
#[Icon('tag')]
#[Group('moonshine-shop::admin.menu.catalog', 'shopping-bag', translatable: true)]
#[Order(23)]
class TagResource extends ModelResource
{
    protected string $model = Tag::class;

    protected bool $createInModal = true;

    protected bool $editInModal = true;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return Label::resource('tags');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function pages(): array
    {
        return [
            IndexPage::class,
            TagFormPage::class,
        ];
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Translatable::make(Label::field('name'), 'name'),
            Translatable::make(Label::field('slug'), 'slug'),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            ID::make(),
            Translatable::make(Label::field('name'), 'name')->required(),
            Translatable::make(Label::field('slug'), 'slug')->hint(Label::field('slug_hint')),
        ];
    }

    protected function search(): array
    {
        return ['id', 'name', 'slug'];
    }
}
