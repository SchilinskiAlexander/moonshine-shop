<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\DiscountRule;

use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Enums\DiscountRuleType;
use SchilinskiAlexander\MoonShineShop\Models\Category;
use SchilinskiAlexander\MoonShineShop\Models\DiscountRule;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Percent;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\DiscountRule\Pages\DiscountRuleFormPage;
use SchilinskiAlexander\MoonShineShop\Support\Label;

/**
 * Rabattregeln: Prozent auf Kategorien (Rabattzeile im Warenkorb, `conditions.category_ids`)
 * oder Aktion „Prozent auf alles“ direkt im Preis (Ausnahmen in `conditions.exclude_category_ids`),
 * jeweils optional mit Aktionsbanner und Countdown im Kopf der Seite.
 *
 * @extends ModelResource<DiscountRule>
 */
#[Icon('receipt-percent')]
#[Group('moonshine-shop::admin.menu.marketing', 'megaphone', translatable: true)]
#[Order(32)]
class DiscountRuleResource extends ModelResource
{
    protected string $model = DiscountRule::class;

    protected bool $createInModal = true;

    protected bool $editInModal = true;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return Label::resource('discount_rules');
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function pages(): array
    {
        return [
            IndexPage::class,
            DiscountRuleFormPage::class,
        ];
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make(Label::field('name'), 'name'),
            Enum::make(Label::field('type'), 'type')->attach(DiscountRuleType::class),
            Percent::make(Label::field('amount'), 'amount'),
            Date::make(Label::field('starts_at'), 'starts_at')->format('d.m.Y'),
            Date::make(Label::field('ends_at'), 'ends_at')->format('d.m.Y'),
            Text::make(Label::field('banner_text'), 'banner_text'),
            Switcher::make(Label::field('is_active'), 'is_active')->updateOnPreview(),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            ID::make(),
            Text::make(Label::field('name'), 'name')->required(),
            Enum::make(Label::field('type'), 'type')
                ->attach(DiscountRuleType::class)
                ->default(DiscountRuleType::CategoryPercent->value),
            Percent::make(Label::field('amount'), 'amount')->required(),
            self::categorySelect('categories', 'category_ids')
                ->showWhen('type', DiscountRuleType::CategoryPercent->value),
            self::categorySelect('exclude_categories', 'exclude_category_ids')
                ->hint(Label::field('exclude_categories_hint'))
                ->showWhen('type', DiscountRuleType::AllPercent->value),
            Date::make(Label::field('starts_at'), 'starts_at')->withTime()->nullable(),
            Date::make(Label::field('ends_at'), 'ends_at')->withTime()->nullable()->hint(Label::field('ends_at_hint')),
            Number::make(Label::field('priority'), 'priority')->default(0),
            Switcher::make(Label::field('combine_with_coupons'), 'combine_with_coupons')
                ->showWhen('type', DiscountRuleType::CategoryPercent->value),
            Text::make(Label::field('banner_text'), 'banner_text')
                ->nullable()
                ->hint(Label::field('banner_text_hint')),
            Text::make(Label::field('banner_url'), 'banner_url')
                ->nullable()
                ->hint(Label::field('banner_url_hint')),
            Switcher::make(Label::field('banner_countdown'), 'banner_countdown')->default(true),
            Switcher::make(Label::field('is_active'), 'is_active'),
        ];
    }

    /**
     * Mehrfachauswahl von Kategorien, gespeichert in `conditions.<key>`.
     */
    private static function categorySelect(string $label, string $key): Select
    {
        return Select::make(Label::field($label), $key)
            ->options(static fn (): array => Category::query()->orderBy('sort')->get()
                ->mapWithKeys(static fn (Category $category): array => [$category->id => $category->path()])
                ->all())
            ->multiple()
            ->searchable()
            ->changeFill(static fn (DiscountRule $rule): array => array_map('intval', (array) ($rule->conditions[$key] ?? [])))
            ->onApply(static function (DiscountRule $rule, mixed $value) use ($key): DiscountRule {
                $ids = array_values(array_filter(array_map('intval', (array) $value)));
                $conditions = $rule->conditions ?? [];

                // Leere Auswahl nicht speichern (beide Felder werden übernommen, je Typ ist nur eines sichtbar).
                if ($ids === []) {
                    unset($conditions[$key]);
                } else {
                    $conditions[$key] = $ids;
                }

                $rule->conditions = $conditions !== [] ? $conditions : null;

                return $rule;
            });
    }

    protected function search(): array
    {
        return ['id', 'name'];
    }
}
