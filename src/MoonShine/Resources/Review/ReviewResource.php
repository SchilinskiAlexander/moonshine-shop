<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Review;

use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Models\Review;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Review\Pages\ReviewFormPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Produktbewertungen: prüfen, freigeben, bearbeiten.
 *
 * @extends ModelResource<Review>
 */
#[Icon('star')]
#[Group('moonshine-shop::admin.menu.marketing', 'megaphone', translatable: true)]
#[Order(33)]
class ReviewResource extends ModelResource
{
    protected string $model = Review::class;

    protected bool $editInModal = true;

    protected string $column = 'author_name';

    /** @var list<string> */
    protected array $with = ['product'];

    public function getTitle(): string
    {
        return Label::resource('reviews');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW, Action::CREATE);
    }

    protected function pages(): array
    {
        return [
            IndexPage::class,
            ReviewFormPage::class,
        ];
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Date::make(Label::field('created_at'), 'created_at')->format('d.m.Y')->sortable(),
            BelongsTo::make(
                Label::field('product'),
                'product',
                formatted: static fn (Product $product): string => (string) $product->name,
                resource: ProductResource::class,
            ),
            Text::make(Label::field('author_name'), 'author_name'),
            Number::make(Label::field('rating'), 'rating')->stars()->sortable(),
            Switcher::make(Label::field('is_verified_owner'), 'is_verified_owner'),
            Switcher::make(Label::field('is_approved'), 'is_approved')->updateOnPreview(),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            ID::make(),
            BelongsTo::make(
                Label::field('product'),
                'product',
                formatted: static fn (Product $product): string => (string) $product->name,
                resource: ProductResource::class,
            )->asyncSearch(),
            Text::make(Label::field('author_name'), 'author_name')->required(),
            Email::make(Label::field('email'), 'author_email'),
            Number::make(Label::field('rating'), 'rating')->min(1)->max(5)->stars()->required(),
            Textarea::make(Label::field('content'), 'content'),
            Switcher::make(Label::field('is_verified_owner'), 'is_verified_owner'),
            Switcher::make(Label::field('is_approved'), 'is_approved'),
        ];
    }

    protected function search(): array
    {
        return ['id', 'author_name', 'author_email', 'content'];
    }
}
