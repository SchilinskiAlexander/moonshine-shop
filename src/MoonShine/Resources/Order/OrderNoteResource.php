<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Hidden;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineShop\Enums\NoteAuthorType;
use SchilinskiAlexander\MoonShineShop\Models\OrderNote;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Notizen einer Bestellung. Neue Notizen aus dem Admin werden dem
 * angemeldeten Admin zugeordnet.
 *
 * @extends ModelResource<OrderNote>
 */
#[SkipMenu]
class OrderNoteResource extends ModelResource
{
    protected string $model = OrderNote::class;

    protected string $column = 'content';

    public function getTitle(): string
    {
        return Label::tab('notes');
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::CREATE, Action::DELETE]);
    }

    protected function indexFields(): iterable
    {
        return [
            Date::make(Label::field('created_at'), 'created_at')->format('d.m.Y H:i'),
            Enum::make(Label::field('author_type'), 'author_type')->attach(NoteAuthorType::class),
            Textarea::make(Label::field('content'), 'content'),
            Switcher::make(Label::field('is_customer_visible'), 'is_customer_visible'),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            // Bezug zur Bestellung; wird vom HasMany-Formular der Bestellansicht befüllt.
            Hidden::make('order_id'),
            Textarea::make(Label::field('content'), 'content')->required(),
            Switcher::make(Label::field('is_customer_visible'), 'is_customer_visible'),
        ];
    }

    /**
     * @param  DataWrapperContract<OrderNote>  $item
     * @return DataWrapperContract<OrderNote>
     */
    protected function beforeCreating(DataWrapperContract $item): DataWrapperContract
    {
        $note = $item->getOriginal();
        $note->author_type = NoteAuthorType::Admin;
        $note->author_id = (int) auth('moonshine')->id() ?: null;

        return $item;
    }
}
