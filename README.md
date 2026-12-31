# moonshine-shop

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Shop plugin for [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-shop: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop.png)

![moonshine-shop: Screenshot 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop-orders.png)

![moonshine-shop: Screenshot 3](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop-order.png)

## Features

- Data model for catalog, taxes, cart, orders, coupons, discount rules and reviews (`shop_*` tables).
- Amounts in cents, tax rates and discounts in basis points; edited as euros or percent in the admin (fields `Money`, `Percent`, `Decimal`).
- Multilingual names, slugs and descriptions via `moonshine-translatable`.
- Order status with fixed transitions, a note and an `OrderStatusChanged` event for every change.
- MoonShine admin:
  - **Catalog:** products (simple and bundle, prices, assignments, bundle items, upsells/cross-sells), categories, tags, attributes with values
  - **Sales:** orders with metrics, detail view (items with personalisation, notes) and status changes
  - **Marketing:** coupons, discount rules, reviews
  - **Shop settings:** tax classes with rates per country

### Frontend

- Pages under German paths (configurable in `routes`): `/alle-produkte`, `/produkt-kategorie/{path}`, `/produkt-schlagwort/{slug}`, `/produkt/{slug}`, `/warenkorb`, `/kasse`. After a rename, old prefixes redirect with 301.
- Cart in the database (cookie `shop_cart`, a separate one per channel), bundles with mandatory and optional parts, coupons.
- Price calculation `CartPricer`: discount rules, coupons (percent, per product, cart, restrictions, limits), included VAT per item.
- Checkout with billing address and payment method, order creation via `OrderCreator` (snapshot, sequential number, `OrderPlaced` event), confirmation page with bank details.
- Views can be published; the app provides the layout (`layout` in the configuration, section `content`).

### Emails

- Order confirmation (sent once) on the change to “On hold” (awaiting bank transfer) or “Processing”, with bank details,
  items, personalisation and the declarations given at checkout (e.g. waiver of the right of withdrawal).
- Notification to the shop operator (`SHOP_ADMIN_EMAIL`), emails on payment receipt, completion, cancellation and refund.
- No email for orders with an open online payment. Sending goes through the queue.

### Extension points

- `Contracts\MailAttachmentProvider` (tagged with `MailAttachmentProvider::TAG`): attachments for shop emails.
- `Contracts\CheckoutConsentProvider`: checkboxes at checkout (plugin `moonshine-legal-de`).
- `Contracts\ProductOptionsProvider`: personalisation fields per product (plugin `moonshine-product-options`).
- `Contracts\PaymentGateway` + `Payments\PaymentGatewayRegistry::register()`: payment methods (plugin `moonshine-payments`). For now, bank transfer (`bacs`) is included, with bank details via `SHOP_BANK_*` in `.env`.
- `Contracts\ChannelCatalog`, `Contracts\ProductPriceResolver`, `Contracts\TaxExemption`, `Contracts\CheckoutBillingExtension`: see [Channels](#channels-multiple-shops).
- `Contracts\ProductAdminExtension` (tagged with `ProductAdminExtension::TAG`): additional tabs, rules and list columns in the product admin (e.g. the shop assignment from `moonshine-shop-channels`).
- `Contracts\QuantityPolicy`, `Contracts\LinePriceAdjuster`, `Contracts\ProductConfigurator`: see [Quantities, line prices and configurators](#quantities-line-prices-and-configurators).
- Events `OrderPlaced`, `OrderStatusChanged` and `CartItemConvertedToOrderItem`.

### Channels (multiple shops)

Several shops in one application, e.g. B2C and B2B. Products, customer accounts and the order number
sequence are shared; each channel has its own routes, carts and settings.
Without configuration there is exactly one channel `default`, and everything stays as before.

```php
// config/moonshine-shop.php
'channels' => [
    'b2c' => [],                                  // first entry = default channel
    'b2b' => [
        'prefix' => 'b2b/shop',                   // /b2b/shop/warenkorb …
        'route_name' => 'b2b.shop',               // route names b2b.shop.cart …
        'prices_include_tax' => false,            // net plus VAT
        'promotions' => false,                    // no sale prices, discount rules, coupons
        'payment_methods' => ['bacs'],
        'order_number_prefix' => 'B2B-',
        'storefront_middleware' => [],            // e.g. approval check
        'account_middleware' => [],
        'banner_partials' => [],                  // e.g. preview notice
    ],
],
```

- **Routes:** per channel `{route_name}.{suffix}` under `{prefix}`. Middleware order: `web`, `shop.channel:{key}`,
  `middleware`, then `storefront_middleware` or `account_middleware`. “Log in as customer” and old
  redirects exist only in the default channel. Invalid keys (`^[a-z][a-z0-9_]{0,31}$`), duplicate prefixes
  or route names and an empty list abort booting with `InvalidChannelConfiguration`.
- **URLs:** in views and code use `shop_route('cart')` or `ChannelUrl::route()` instead of `route('shop.cart')`;
  links to an order with `ChannelUrl::forOrder($order, 'order.received', …)` (channel of the order).
- **Cart:** a separate cookie per channel (`shop_cart` or `shop_cart_{key}`); logging in only takes over
  the cart of the channel.
- **Orders:** column `channel` (point of sale and admin: `null`), in the admin a “Shop” column and filter from two channels on.
  With `mail.only_channel_orders`, orders without a channel get no shop emails.
- **Product range and prices:** `ChannelCatalog` (default: all products) filters catalog, upsells and cart;
  `ProductPriceResolver` returns the price and strikethrough price per channel. Price sorting in the catalog still
  uses the base price.
- **Tax:** in the net channel, tax is added per item (total = subtotal − discount + tax).
  `TaxExemption` can exempt an order (reason in `shop_orders.tax_exemption`, notice
  `shop.tax_exemption.{reason}`). Small businesses (§ 19 UStG, `tax.small_business`) charge 0 % in all channels
  and show the § 19 notice.
- **Checkout:** `CheckoutBillingExtension` (tagged with `CheckoutBillingExtension::TAG`) adds fields and rules
  and sets billing data on the server side (e.g. a verified VAT ID).

## Installation

```bash
composer require schilinskialexander/moonshine-shop
```

The shop stores images with [spatie/laravel-medialibrary](https://github.com/spatie/laravel-medialibrary). Publish its media table once before migrating:

```bash
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag=medialibrary-migrations
php artisan migrate
```

The service provider is detected automatically (package discovery).

### Publishing (optional)

```bash
php artisan vendor:publish --tag=moonshine-shop-config
php artisan vendor:publish --tag=moonshine-shop-lang
php artisan vendor:publish --tag=moonshine-shop-views
```

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## System confirmation (variants per system)

If there are products in separate variants per system (e.g. per CMS), enter the main categories in the configuration:

```php
'system_categories' => ['cms-classic', 'cms-mobile', 'cms-fusion'],
```

- Product page: a “Which system?” switch with the variants of the same name (`partials/system-switch`).
- Cart: mandatory “My system is …” checkbox (`partials/system-confirm`); the confirmation appears as a “System” line in the cart and the order.
- `Support\Systems`: system of a product, variants, selected system.

## Preferring design bundles

`'prefer_design_sets' => true`: A bundle of exactly one mandatory part plus optional extras is treated as the actual version of the design (`Product::isDesignSet()`, `designSet()`). The catalog shows only the bundle (`withoutSetSingles()`), and the page of the single product redirects permanently (301) to the bundle. This way the extras (“Optional extras”) are always available for selection. Bundles are sorted in the catalog by the price of their mandatory parts.

## Quantity 1 and mandatory customer account

- `'single_quantity' => true`: every product only in quantity 1, no quantity fields (`Product::hasSingleQuantity()`); the same product can be ordered again as a separate item.
- `'account_required' => true`: ordering only with a customer account. Guests create it at checkout with email and password, the order belongs to the account, and the customer is logged in afterwards. If the email already exists, the notice leads to the login and from there back to checkout.

## Quantities, line prices and configurators

The shop itself knows no tier prices, surcharges or designer. Packages hook in via three interfaces (e.g. `moonshine-tier-prices`, `moonshine-product-options`, `moonshine-product-designer`):

- **Quantity rules:** `Contracts\QuantityPolicy::rules(Product, Channel)` returns `Cart\QuantityRules` (minimum quantity, step, maximum quantity). The cart and quantity changes check them, and the quantity fields on the product page and in the cart apply them. Without an extension, 1 to `max_quantity` applies (default 99).
- **Line prices:** Implementations of `Contracts\LinePriceAdjuster` (tagged with `LinePriceAdjuster::TAG`) run in ascending `priority()` order on a `Cart\LinePricing`: they may change the unit price (e.g. tier by quantity) and attach one-time fees `Cart\LineFee` (e.g. proof). The subtotal of an item is unit price × quantity plus fees; discounts and taxes are calculated on it. Fees are stored on the order item (`fees`) and appear in cart, checkout, order view, emails, admin and invoice.
- **Configurators:** A `Contracts\ProductConfigurator` (tagged with `ProductConfigurator::TAG`) takes over the ordering area of the product page with `handles(Product, Channel)` (`render()`), validates when adding to the cart (`configure()`) and returns readable options as well as hidden item data (`meta`). `meta` is carried from the cart item to the order item; `Events\CartItemConvertedToOrderItem` is fired in the process.
- **Item data from options:** If the `ProductOptionsProvider` also implements `Contracts\ProductOptionsMeta`, the shop stores its `meta()` (e.g. selected surcharge options) in the item's `meta`; data from the configurator takes precedence.

## Spam protection for registration and checkout

Registration and checkout are protected without external services (`Support\RegistrationGuard`, settings under `registration_guard`). At checkout the protection applies only to guests; the email check and the per-IP limit only take effect there if an account is created with the order (`account_required`). New accounts from registration and checkout count towards the limit together.

- **Honeypot:** invisible field `website` that only bots fill in.
- **Fill-in time:** encrypted timestamp; faster than `min_seconds` or older than `max_age_hours` is rejected.
- **JavaScript proof** (`require_js`): a field that only the script in the browser sets on interaction. Bots that submit the form directly fail here.
- **Limit per IP address:** at most `per_ip_per_day` new accounts per day.
- **Email check:** replaceable via `Contracts\RegistrationEmailCheck` (default: all addresses allowed). Only reject clear cases (disposable mailboxes), otherwise it hits real customers.

Rejected attempts are logged with the reason (without the address).

Your own form template must contain `@include('moonshine-shop::account.partials.registration-guard')` directly after `@csrf`.

At checkout, the partial for guests also belongs directly after `@csrf`:

```blade
@guest
    @include('moonshine-shop::account.partials.registration-guard', ['guardNoscript' => __('moonshine-shop::account.guard.checkout_no_js')])
@endguest
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable) | Translatable fields, slugs and locale prefixes for MoonShine | required |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics) | Sales analytics: revenue, orders, payments, products, customers, tax and CSV export | builds on this package |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b) | Business customers with manual approval for the B2B channel of moonshine-shop | builds on this package |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions) | Revenue sharing for MoonShine: monthly statements for a share of net sales | builds on this package |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm) | Customer relationships: customer record, notes, timeline, tags, segments and tasks | builds on this package |
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory) | Inventory with batches, stock movements and article import | builds on this package |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices) | PDF invoices and cancellation invoices | builds on this package |
| [moonshine-lexoffice](https://github.com/SchilinskiAlexander/moonshine-lexoffice) | Transfers paid invoices and buyers to Lexoffice (Lexware Office) automatically | builds on this package |
| [moonshine-order-files](https://github.com/SchilinskiAlexander/moonshine-order-files) | Files attached to orders with secure customer downloads | builds on this package |
| [moonshine-payments](https://github.com/SchilinskiAlexander/moonshine-payments) | PayPal and Stripe payment methods | builds on this package |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos) | Point of sale: create an invoice on your phone and send it by mail | builds on this package |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer) | Product designer: templates, customer designs and logo uploads | builds on this package |
| [moonshine-product-options](https://github.com/SchilinskiAlexander/moonshine-product-options) | Personalisation fields for products in moonshine-shop | builds on this package |
| [moonshine-quotes](https://github.com/SchilinskiAlexander/moonshine-quotes) | PDF quotes created from the cart, switchable per channel | builds on this package |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews) | Product reviews after completed orders with notices and reminders | builds on this package |
| [moonshine-shop-channels](https://github.com/SchilinskiAlexander/moonshine-shop-channels) | Sales channels (e.g. B2C and B2B) with access control and preview | builds on this package |
| [moonshine-tier-prices](https://github.com/SchilinskiAlexander/moonshine-tier-prices) | Tier prices and minimum quantities per product and channel | builds on this package |
| [moonshine-wishlist](https://github.com/SchilinskiAlexander/moonshine-wishlist) | Wishlist for guests and customers with share link | builds on this package |
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de) | Legal texts for German websites and shops, with checkout consents and withdrawal waiver for digital content | optional integration |
| [moonshine-newsletter](https://github.com/SchilinskiAlexander/moonshine-newsletter) | Newsletter with double opt-in, lists, queued campaigns and unsubscribe for MoonShine | optional integration |
| [moonshine-seo](https://github.com/SchilinskiAlexander/moonshine-seo) | SEO for MoonShine: meta tags, Open Graph, Schema.org, sitemap, robots.txt, redirects and 404 log | optional integration |
| [moonshine-two-factor](https://github.com/SchilinskiAlexander/moonshine-two-factor) | Optional two-factor authentication (TOTP) for MoonShine admins and customers | optional integration |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
