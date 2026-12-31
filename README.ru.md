# moonshine-shop

[English](README.md) | [Deutsch](README.de.md) | **Русский**

Плагин магазина для [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-shop: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop.png)

![moonshine-shop: Снимок экрана 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop-orders.png)

![moonshine-shop: Снимок экрана 3](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop-order.png)

## Возможности

- Модель данных для каталога, налогов, корзины, заказов, купонов, правил скидок и отзывов (таблицы `shop_*`).
- Суммы в центах, налоговые ставки и скидки в базисных пунктах; в админ-панели редактируются в евро или процентах (поля `Money`, `Percent`, `Decimal`).
- Многоязычные названия, slug и описания через `moonshine-translatable`.
- Статус заказа с фиксированными переходами, заметкой и событием `OrderStatusChanged` при каждом изменении.
- Админ-панель MoonShine:
  - **Каталог:** товары (простые и комплекты, цены, привязки, состав комплекта, upsell/cross-sell), категории, метки, характеристики со значениями
  - **Продажи:** заказы с метриками, детальный просмотр (позиции с персонализацией, заметки) и смена статуса
  - **Маркетинг:** купоны, правила скидок, отзывы
  - **Настройки магазина:** налоговые классы со ставками по странам

### Витрина

- Страницы с немецкими путями (настраиваются в `routes`): `/alle-produkte`, `/produkt-kategorie/{path}`, `/produkt-schlagwort/{slug}`, `/produkt/{slug}`, `/warenkorb`, `/kasse`. После переименования старые префиксы перенаправляются с кодом 301.
- Корзина в базе данных (cookie `shop_cart`, отдельная для каждого канала), комплекты с обязательными и необязательными частями, купоны.
- Расчет цен `CartPricer`: правила скидок, купоны (процент, на товар, на корзину, ограничения, лимиты), включенный НДС по каждой позиции.
- Оформление заказа с платежным адресом и способом оплаты, создание заказа через `OrderCreator` (снимок данных, последовательный номер, событие `OrderPlaced`), страница подтверждения с банковскими реквизитами.
- Шаблоны можно опубликовать; макет предоставляет приложение (`layout` в конфигурации, секция `content`).

### Письма

- Подтверждение заказа (отправляется один раз) при переходе в статус «Ожидает банковского перевода» или «В обработке», с банковскими реквизитами,
  позициями, персонализацией и заявлениями, сделанными при оформлении (например, отказ от права на отказ от договора).
- Уведомление владельцу магазина (`SHOP_ADMIN_EMAIL`), письма о поступлении оплаты, выполнении, отмене и возврате средств.
- Для заказов с незавершенной онлайн-оплатой письма не отправляются. Отправка выполняется через очередь.

### Точки расширения

- `Contracts\MailAttachmentProvider` (с тегом `MailAttachmentProvider::TAG`): вложения для писем магазина.
- `Contracts\CheckoutConsentProvider`: флажки при оформлении заказа (плагин `moonshine-legal-de`).
- `Contracts\ProductOptionsProvider`: поля персонализации для товара (плагин `moonshine-product-options`).
- `Contracts\PaymentGateway` + `Payments\PaymentGatewayRegistry::register()`: способы оплаты (плагин `moonshine-payments`). Пока в комплект входит банковский перевод (`bacs`), банковские реквизиты задаются через `SHOP_BANK_*` в `.env`.
- `Contracts\ChannelCatalog`, `Contracts\ProductPriceResolver`, `Contracts\TaxExemption`, `Contracts\CheckoutBillingExtension`: см. [Каналы](#каналы-несколько-магазинов).
- `Contracts\ProductAdminExtension` (с тегом `ProductAdminExtension::TAG`): дополнительные вкладки, правила и столбцы списка в управлении товарами (например, привязка к магазинам из `moonshine-shop-channels`).
- `Contracts\QuantityPolicy`, `Contracts\LinePriceAdjuster`, `Contracts\ProductConfigurator`: см. [Количество, цены позиций и конфигураторы](#количество-цены-позиций-и-конфигураторы).
- События `OrderPlaced`, `OrderStatusChanged` и `CartItemConvertedToOrderItem`.

### Каналы (несколько магазинов)

Несколько магазинов в одном приложении, например B2C и B2B. Товары, аккаунты клиентов и нумерация заказов
общие; у каждого канала свои маршруты, корзины и настройки.
Без настройки существует ровно один канал `default`, и все остается как прежде.

```php
// config/moonshine-shop.php
'channels' => [
    'b2c' => [],                                  // первая запись = канал по умолчанию
    'b2b' => [
        'prefix' => 'b2b/shop',                   // /b2b/shop/warenkorb …
        'route_name' => 'b2b.shop',               // имена маршрутов b2b.shop.cart …
        'prices_include_tax' => false,            // без НДС, НДС сверху
        'promotions' => false,                    // без акционных цен, правил скидок и купонов
        'payment_methods' => ['bacs'],
        'order_number_prefix' => 'B2B-',
        'storefront_middleware' => [],            // например, проверка допуска
        'account_middleware' => [],
        'banner_partials' => [],                  // например, уведомление о предпросмотре
    ],
],
```

- **Маршруты:** для каждого канала `{route_name}.{suffix}` под `{prefix}`. Порядок middleware: `web`, `shop.channel:{key}`,
  `middleware`, затем `storefront_middleware` или `account_middleware`. «Войти как клиент» и старые
  перенаправления существуют только в канале по умолчанию. Недопустимые ключи (`^[a-z][a-z0-9_]{0,31}$`), повторяющиеся префиксы
  или имена маршрутов и пустой список прерывают загрузку с `InvalidChannelConfiguration`.
- **URL:** в шаблонах и коде используйте `shop_route('cart')` или `ChannelUrl::route()` вместо `route('shop.cart')`;
  ссылки на заказ создавайте через `ChannelUrl::forOrder($order, 'order.received', …)` (канал заказа).
- **Корзина:** отдельная cookie для каждого канала (`shop_cart` или `shop_cart_{key}`); при входе переносится только
  корзина этого канала.
- **Заказы:** столбец `channel` (касса и админ-панель: `null`), в админ-панели столбец и фильтр «Магазин» появляются начиная с двух каналов.
  При включенном `mail.only_channel_orders` для заказов без канала письма магазина не отправляются.
- **Ассортимент и цены:** `ChannelCatalog` (по умолчанию: все товары) фильтрует каталог, upsell и корзину;
  `ProductPriceResolver` возвращает цену и зачеркнутую цену для канала. Сортировка по цене в каталоге пока
  использует базовую цену.
- **Налог:** в канале с ценами без НДС налог добавляется по каждой позиции (итого = подытог − скидка + налог).
  `TaxExemption` может освободить заказ от налога (причина в `shop_orders.tax_exemption`, примечание
  `shop.tax_exemption.{reason}`). Малые предприниматели в Германии (§ 19 UStG, `tax.small_business`) начисляют 0 % во всех каналах
  и показывают примечание о § 19.
- **Оформление заказа:** `CheckoutBillingExtension` (с тегом `CheckoutBillingExtension::TAG`) добавляет поля и правила
  и задает платежные данные на стороне сервера (например, проверенный идентификационный номер НДС, USt-IdNr.).

## Установка

```bash
composer require schilinskialexander/moonshine-shop
```

Магазин хранит изображения через [spatie/laravel-medialibrary](https://github.com/spatie/laravel-medialibrary). Перед миграцией один раз опубликуйте таблицу media:

```bash
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag=medialibrary-migrations
php artisan migrate
```

Сервис-провайдер обнаруживается автоматически (package discovery).

### Публикация (необязательно)

```bash
php artisan vendor:publish --tag=moonshine-shop-config
php artisan vendor:publish --tag=moonshine-shop-lang
php artisan vendor:publish --tag=moonshine-shop-views
```

## Разработка

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Подтверждение системы (варианты для разных систем)

Если товары существуют в отдельных вариантах для разных систем (например, для разных CMS), укажите основные категории в конфигурации:

```php
'system_categories' => ['cms-classic', 'cms-mobile', 'cms-fusion'],
```

- Страница товара: переключатель «Для какой системы?» с одноименными вариантами (`partials/system-switch`).
- Корзина: обязательный флажок «Моя система: …» (`partials/system-confirm`); подтверждение отображается строкой «Система» в корзине и заказе.
- `Support\Systems`: система товара, варианты, выбранная система.

## Приоритет комплектов дизайна

`'prefer_design_sets' => true`: комплект ровно из одной обязательной части и необязательных дополнений считается основной версией дизайна (`Product::isDesignSet()`, `designSet()`). В каталоге показывается только комплект (`withoutSetSingles()`), а страница отдельного товара постоянно (301) перенаправляет на комплект. Так дополнения («Дополнительно по желанию») всегда доступны для выбора. Комплекты сортируются в каталоге по цене обязательных частей.

## Количество 1 и обязательный личный кабинет

- `'single_quantity' => true`: каждый товар только в количестве 1, без полей количества (`Product::hasSingleQuantity()`); тот же товар можно заказать еще раз отдельной позицией.
- `'account_required' => true`: заказ только с личным кабинетом. Гости создают его при оформлении заказа, указав эл. почту и пароль; заказ привязывается к аккаунту, после чего клиент авторизован. Если адрес эл. почты уже существует, уведомление ведет на страницу входа, а оттуда обратно к оформлению заказа.

## Количество, цены позиций и конфигураторы

Сам магазин не содержит оптовых цен, наценок или дизайнера. Пакеты подключаются через три интерфейса (например, `moonshine-tier-prices`, `moonshine-product-options`, `moonshine-product-designer`):

- **Правила количества:** `Contracts\QuantityPolicy::rules(Product, Channel)` возвращает `Cart\QuantityRules` (минимальное количество, шаг, максимальное количество). Их проверяют корзина и изменение количества, а поля количества на странице товара и в корзине их применяют. Без расширения действует диапазон от 1 до `max_quantity` (по умолчанию 99).
- **Цены позиций:** реализации `Contracts\LinePriceAdjuster` (с тегом `LinePriceAdjuster::TAG`) выполняются по возрастанию `priority()` над `Cart\LinePricing`: они могут изменять цену за единицу (например, в зависимости от количества) и добавлять разовые расходы `Cart\LineFee` (например, за макет на согласование). Подытог позиции равен цене за единицу × количество плюс разовые расходы; от него рассчитываются скидки и налоги. Разовые расходы сохраняются в позиции заказа (`fees`) и отображаются в корзине, при оформлении, в просмотре заказа, письмах, админ-панели и счете.
- **Конфигураторы:** `Contracts\ProductConfigurator` (с тегом `ProductConfigurator::TAG`) через `handles(Product, Channel)` берет на себя область заказа на странице товара (`render()`), выполняет проверку при добавлении в корзину (`configure()`) и возвращает читаемые опции, а также скрытые данные позиции (`meta`). `meta` переносится из позиции корзины в позицию заказа; при этом вызывается событие `Events\CartItemConvertedToOrderItem`.
- **Данные позиции из опций:** если `ProductOptionsProvider` также реализует `Contracts\ProductOptionsMeta`, магазин сохраняет его `meta()` (например, выбранные опции с наценкой) в `meta` позиции; данные конфигуратора имеют приоритет.

## Защита от спама при регистрации и оформлении заказа

Регистрация и оформление заказа защищены без внешних сервисов (`Support\RegistrationGuard`, настройки в `registration_guard`). При оформлении заказа защита действует только для гостей; проверка эл. почты и лимит на IP-адрес применяются там, только если вместе с заказом создается аккаунт (`account_required`). Новые аккаунты из регистрации и оформления заказа учитываются в лимите вместе.

- **Honeypot:** невидимое поле `website`, которое заполняют только боты.
- **Время заполнения:** зашифрованная метка времени; отправка быстрее `min_seconds` или старше `max_age_hours` отклоняется.
- **Проверка JavaScript** (`require_js`): поле, которое устанавливает только скрипт в браузере при взаимодействии. Боты, отправляющие форму напрямую, эту проверку не проходят.
- **Лимит на IP-адрес:** не более `per_ip_per_day` новых аккаунтов в день.
- **Проверка эл. почты:** заменяется через `Contracts\RegistrationEmailCheck` (по умолчанию разрешены все адреса). Отклоняйте только однозначные случаи (одноразовые почтовые ящики), иначе пострадают настоящие клиенты.

Отклоненные попытки записываются в журнал с указанием причины (без адреса).

Собственный шаблон формы должен содержать `@include('moonshine-shop::account.partials.registration-guard')` сразу после `@csrf`.

При оформлении заказа фрагмент для гостей также размещается сразу после `@csrf`:

```blade
@guest
    @include('moonshine-shop::account.partials.registration-guard', ['guardNoscript' => __('moonshine-shop::account.guard.checkout_no_js')])
@endguest
```

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.ru.md) | Переводимые поля, slug и языковые префиксы | обязателен |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.ru.md) | Аналитика продаж: выручка, заказы, клиенты, налоги, CSV | использует этот пакет |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b/blob/main/README.ru.md) | Бизнес-клиенты с ручным утверждением для канала B2B | использует этот пакет |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions/blob/main/README.ru.md) | Участие в выручке с ежемесячными расчетами | использует этот пакет |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.ru.md) | Карточка клиента, заметки, история, сегменты и задачи | использует этот пакет |
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory/blob/main/README.ru.md) | Склад с партиями, движениями и импортом товаров | использует этот пакет |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.ru.md) | Счета и сторнирующие счета в PDF | использует этот пакет |
| [moonshine-lexoffice](https://github.com/SchilinskiAlexander/moonshine-lexoffice/blob/main/README.ru.md) | Передача счетов и покупателей в Lexware Office | использует этот пакет |
| [moonshine-order-files](https://github.com/SchilinskiAlexander/moonshine-order-files/blob/main/README.ru.md) | Файлы и макеты на согласование в заказах | использует этот пакет |
| [moonshine-payments](https://github.com/SchilinskiAlexander/moonshine-payments/blob/main/README.ru.md) | Оплата через PayPal и Stripe | использует этот пакет |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos/blob/main/README.ru.md) | Касса: создание счета на телефоне и отправка по почте | использует этот пакет |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer/blob/main/README.ru.md) | Конструктор товаров с шаблонами и загрузкой логотипа | использует этот пакет |
| [moonshine-product-options](https://github.com/SchilinskiAlexander/moonshine-product-options/blob/main/README.ru.md) | Поля персонализации для товаров | использует этот пакет |
| [moonshine-quotes](https://github.com/SchilinskiAlexander/moonshine-quotes/blob/main/README.ru.md) | Коммерческие предложения в PDF из корзины | использует этот пакет |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews/blob/main/README.ru.md) | Отзывы о товарах после выполненного заказа | использует этот пакет |
| [moonshine-shop-channels](https://github.com/SchilinskiAlexander/moonshine-shop-channels/blob/main/README.ru.md) | Каналы продаж (например, B2C и B2B) с контролем доступа | использует этот пакет |
| [moonshine-tier-prices](https://github.com/SchilinskiAlexander/moonshine-tier-prices/blob/main/README.ru.md) | Оптовые цены и минимальное количество | использует этот пакет |
| [moonshine-wishlist](https://github.com/SchilinskiAlexander/moonshine-wishlist/blob/main/README.ru.md) | Избранное со ссылкой для отправки | использует этот пакет |
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de/blob/main/README.ru.md) | Юридические тексты для немецких сайтов и магазинов | необязательная интеграция |
| [moonshine-newsletter](https://github.com/SchilinskiAlexander/moonshine-newsletter/blob/main/README.ru.md) | Рассылка с двойным подтверждением, списками и кампаниями | необязательная интеграция |
| [moonshine-seo](https://github.com/SchilinskiAlexander/moonshine-seo/blob/main/README.ru.md) | Метатеги, Schema.org, карта сайта и перенаправления | необязательная интеграция |
| [moonshine-two-factor](https://github.com/SchilinskiAlexander/moonshine-two-factor/blob/main/README.ru.md) | Двухфакторная аутентификация для администраторов и клиентов | необязательная интеграция |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
