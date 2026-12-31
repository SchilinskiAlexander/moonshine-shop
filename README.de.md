# moonshine-shop

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Shop-Plugin für [MoonShine](https://getmoonshine.app) v5 (Laravel 13).

![moonshine-shop: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop.png)

![moonshine-shop: Bildschirmfoto 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop-orders.png)

![moonshine-shop: Bildschirmfoto 3](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop/main/docs/images/shop-order.png)

## Funktionen

- Datenmodell für Katalog, Steuern, Warenkorb, Bestellungen, Gutscheine, Rabattregeln und Bewertungen (Tabellen `shop_*`).
- Beträge in Cent, Steuersätze und Rabatte in Basispunkten; im Admin als Euro bzw. Prozent bearbeitet (Felder `Money`, `Percent`, `Decimal`).
- Mehrsprachige Namen, Slugs und Beschreibungen über `moonshine-translatable`.
- Bestellstatus mit festen Übergängen, Notiz und Event `OrderStatusChanged` je Wechsel.
- MoonShine-Admin:
  - **Katalog:** Produkte (einfach und Set, Preise, Zuordnungen, Set-Teile, Upsells/Cross-Sells), Kategorien, Schlagwörter, Eigenschaften mit Werten
  - **Verkauf:** Bestellungen mit Kennzahlen, Detailansicht (Positionen mit Personalisierung, Notizen) und Statuswechsel
  - **Marketing:** Gutscheine, Rabattregeln, Bewertungen
  - **Shop-Einstellungen:** Steuerklassen mit Sätzen je Land

### Frontend

- Seiten unter deutschen Pfaden (konfigurierbar in `routes`): `/alle-produkte`, `/produkt-kategorie/{pfad}`, `/produkt-schlagwort/{slug}`, `/produkt/{slug}`, `/warenkorb`, `/kasse`. Alte Präfixe leiten nach einer Umbenennung per 301 weiter.
- Warenkorb in der Datenbank (Cookie `shop_cart`, je Kanal eigenes), Sets mit Pflicht- und optionalen Teilen, Gutscheine.
- Preisberechnung `CartPricer`: Rabattregeln, Gutscheine (Prozent, je Produkt, Warenkorb, Einschränkungen, Limits), enthaltene MwSt. je Position.
- Checkout mit Rechnungsadresse und Zahlart, Bestellung über `OrderCreator` (Momentaufnahme, fortlaufende Nummer, Event `OrderPlaced`), Bestätigungsseite mit Bankverbindung.
- Views sind veröffentlichbar; das Layout stellt die App (`layout` in der Konfiguration, Abschnitt `content`).

### Mails

- Bestellbestätigung (einmalig) beim Wechsel auf „Wartet auf Überweisung“ oder „In Bearbeitung“, mit Bankverbindung,
  Positionen, Personalisierung und den im Checkout abgegebenen Erklärungen (z. B. Widerrufsverzicht).
- Hinweis an den Shop-Betreiber (`SHOP_ADMIN_EMAIL`), Mails bei Zahlungseingang, Abschluss, Storno und Erstattung.
- Keine Mail für Bestellungen mit offener Online-Zahlung. Versand über die Queue.

### Erweiterungspunkte

- `Contracts\MailAttachmentProvider` (getaggt mit `MailAttachmentProvider::TAG`): Anhänge für Shop-Mails.
- `Contracts\CheckoutConsentProvider`: Checkboxen im Checkout (Plugin `moonshine-legal-de`).

- `Contracts\ProductOptionsProvider`: Personalisierungsfelder je Produkt (Plugin `moonshine-product-options`).
- `Contracts\PaymentGateway` + `Payments\PaymentGatewayRegistry::register()`: Zahlarten (Plugin `moonshine-payments`). Enthalten ist vorläufig die Überweisung (`bacs`), Bankdaten über `SHOP_BANK_*` in der `.env`.
- `Contracts\ChannelCatalog`, `Contracts\ProductPriceResolver`, `Contracts\TaxExemption`, `Contracts\CheckoutBillingExtension`: siehe [Kanäle](#kanäle-mehrere-shops).
- `Contracts\ProductAdminExtension` (getaggt mit `ProductAdminExtension::TAG`): zusätzliche Tabs, Regeln und Listenspalten im Produkt-Admin (z. B. Shop-Zuordnung aus `moonshine-shop-channels`).
- `Contracts\QuantityPolicy`, `Contracts\LinePriceAdjuster`, `Contracts\ProductConfigurator`: siehe [Mengen, Positionspreise und Konfiguratoren](#mengen-positionspreise-und-konfiguratoren).
- Events `OrderPlaced`, `OrderStatusChanged` und `CartItemConvertedToOrderItem`.

### Kanäle (mehrere Shops)

Mehrere Shops in einer Anwendung, z. B. B2C und B2B. Produkte, Kundenkonten und die Folge der
Bestellnummern sind gemeinsam; jeder Kanal hat eigene Routen, Warenkörbe und Einstellungen.
Ohne Konfiguration gibt es genau einen Kanal `default`, alles bleibt wie bisher.

```php
// config/moonshine-shop.php
'channels' => [
    'b2c' => [],                                  // erster Eintrag = Standardkanal
    'b2b' => [
        'prefix' => 'b2b/shop',                   // /b2b/shop/warenkorb …
        'route_name' => 'b2b.shop',               // Routennamen b2b.shop.cart …
        'prices_include_tax' => false,            // netto zzgl. MwSt.
        'promotions' => false,                    // keine Angebote, Rabattregeln, Gutscheine
        'payment_methods' => ['bacs'],
        'order_number_prefix' => 'B2B-',
        'storefront_middleware' => [],            // z. B. Freigabe-Prüfung
        'account_middleware' => [],
        'banner_partials' => [],                  // z. B. Vorschau-Hinweis
    ],
],
```

- **Routen:** je Kanal `{route_name}.{suffix}` unter `{prefix}`. Middleware-Reihenfolge `web`, `shop.channel:{key}`,
  `middleware`, dann `storefront_middleware` bzw. `account_middleware`. „Als Kunde anmelden“ und alte
  Weiterleitungen gibt es nur im Standardkanal. Ungültige Schlüssel (`^[a-z][a-z0-9_]{0,31}$`), doppelte Präfixe
  oder Routennamen und eine leere Liste brechen beim Booten mit `InvalidChannelConfiguration` ab.
- **URLs:** in Views und Code `shop_route('cart')` bzw. `ChannelUrl::route()` statt `route('shop.cart')`;
  Links zu einer Bestellung mit `ChannelUrl::forOrder($order, 'order.received', …)` (Kanal der Bestellung).
- **Warenkorb:** je Kanal ein eigenes Cookie (`shop_cart` bzw. `shop_cart_{key}`); die Anmeldung übernimmt
  nur den Warenkorb des Kanals.
- **Bestellungen:** Spalte `channel` (Kasse und Admin: `null`), im Admin Spalte und Filter „Shop“ ab zwei Kanälen.
  Mit `mail.only_channel_orders` bekommen Bestellungen ohne Kanal keine Shop-Mails.
- **Sortiment und Preise:** `ChannelCatalog` (Standard: alle Produkte) filtert Katalog, Upsells und Warenkorb;
  `ProductPriceResolver` liefert Preis und Streichpreis je Kanal. Die Preissortierung im Katalog nutzt weiter
  den Grundpreis.
- **Steuer:** im Netto-Kanal wird die Steuer je Position aufgeschlagen (Gesamt = Zwischensumme − Rabatt + Steuer).
  `TaxExemption` kann eine Bestellung befreien (Grund in `shop_orders.tax_exemption`, Hinweis
  `shop.tax_exemption.{grund}`). Kleinunternehmer (`tax.small_business`) berechnen in allen Kanälen 0 %
  und zeigen den § 19-Hinweis.
- **Kasse:** `CheckoutBillingExtension` (getaggt mit `CheckoutBillingExtension::TAG`) ergänzt Felder und Regeln
  und setzt Rechnungsdaten serverseitig (z. B. eine geprüfte USt-IdNr.).

## Installation

```bash
composer require schilinskialexander/moonshine-shop
```

Der Shop speichert Bilder mit [spatie/laravel-medialibrary](https://github.com/spatie/laravel-medialibrary). Dessen Media-Tabelle vor dem Migrieren einmalig veröffentlichen:

```bash
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag=medialibrary-migrations
php artisan migrate
```

Der ServiceProvider wird automatisch erkannt (Package Discovery).

### Veröffentlichen (optional)

```bash
php artisan vendor:publish --tag=moonshine-shop-config
php artisan vendor:publish --tag=moonshine-shop-lang
php artisan vendor:publish --tag=moonshine-shop-views
```

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Systembestätigung (Varianten je System)

Gibt es Produkte je System (z. B. je CMS) in eigenen Varianten, die Hauptkategorien in der Konfiguration eintragen:

```php
'system_categories' => ['cms-classic', 'cms-mobile', 'cms-fusion'],
```

- Produktseite: Schalter „Für welches System?“ mit den gleichnamigen Varianten (`partials/system-switch`).
- Warenkorb: Pflicht-Häkchen „Mein System ist …“ (`partials/system-confirm`); die Bestätigung steht als Zeile „System“ in Warenkorb und Bestellung.
- `Support\Systems`: System eines Produkts, Varianten, gewähltes System.

## Design-Sets bevorzugen

`'prefer_design_sets' => true`: Ein Set aus genau einem Pflichtteil plus optionalen Extras gilt als die eigentliche Fassung des Designs (`Product::isDesignSet()`, `designSet()`). Der Katalog zeigt nur das Set (`withoutSetSingles()`), die Seite des Einzelprodukts leitet dauerhaft (301) auf das Set um. So stehen die Extras („Optional dazu“) immer zur Auswahl. Sets sortieren im Katalog nach dem Preis ihrer Pflichtteile.

## Menge 1 und Kundenkonto-Pflicht

- `'single_quantity' => true`: jedes Produkt nur in Menge 1, keine Mengenfelder (`Product::hasSingleQuantity()`); dasselbe Produkt kann als eigene Position erneut bestellt werden.
- `'account_required' => true`: Bestellen nur mit Kundenkonto. Gäste legen es in der Kasse mit E-Mail und Passwort an, die Bestellung gehört dem Konto, der Kunde ist danach angemeldet. Gibt es die E-Mail schon, führt der Hinweis zur Anmeldung und von dort zurück in die Kasse.

## Mengen, Positionspreise und Konfiguratoren

Der Shop selbst kennt keine Staffelpreise, Aufpreise oder Designer. Pakete klinken sich über drei Schnittstellen ein (z. B. `moonshine-tier-prices`, `moonshine-product-options`, `moonshine-product-designer`):

- **Mengenregeln:** `Contracts\QuantityPolicy::rules(Product, Channel)` liefert `Cart\QuantityRules` (Mindestmenge, Schrittweite, Höchstmenge). Warenkorb und Mengenänderung prüfen sie, die Mengenfelder auf Produktseite und im Warenkorb übernehmen sie. Ohne Erweiterung gilt 1 bis `max_quantity` (Standard 99).
- **Positionspreise:** Umsetzungen von `Contracts\LinePriceAdjuster` (getaggt mit `LinePriceAdjuster::TAG`) laufen nach aufsteigender `priority()` auf einem `Cart\LinePricing`: Sie dürfen den Stückpreis ändern (z. B. Staffel nach Menge) und einmalige Gebühren `Cart\LineFee` anhängen (z. B. Korrekturabzug). Die Zwischensumme einer Position ist Stückpreis × Menge plus Gebühren; Rabatte und Steuer rechnen darauf. Gebühren stehen an der Bestellposition (`fees`) und erscheinen in Warenkorb, Kasse, Bestellansicht, Mails, Admin und Rechnung.
- **Konfiguratoren:** Ein `Contracts\ProductConfigurator` (getaggt mit `ProductConfigurator::TAG`) übernimmt mit `handles(Product, Channel)` den Bestellbereich der Produktseite (`render()`), prüft beim Hinzufügen zum Warenkorb (`configure()`) und liefert lesbare Optionen sowie verborgene Positionsdaten (`meta`). `meta` geht von der Warenkorb- in die Bestellposition; dabei feuert `Events\CartItemConvertedToOrderItem`.
- **Positionsdaten aus Optionen:** Setzt der `ProductOptionsProvider` zusätzlich `Contracts\ProductOptionsMeta` um, legt der Shop dessen `meta()` (z. B. gewählte Aufpreis-Optionen) in `meta` der Position; Daten des Konfigurators haben Vorrang.

## Spamschutz von Registrierung und Kasse

Registrierung und Kasse sind ohne externe Dienste geschützt (`Support\RegistrationGuard`, Einstellungen unter `registration_guard`). In der Kasse gilt der Schutz nur für Gäste; E-Mail-Prüfung und Begrenzung je IP greifen dort nur, wenn mit der Bestellung ein Konto angelegt wird (`account_required`). Neue Konten aus Registrierung und Kasse zählen gemeinsam zur Begrenzung.

- **Honeypot:** unsichtbares Feld `website`, das nur Bots ausfüllen.
- **Ausfüllzeit:** verschlüsselter Zeitstempel; schneller als `min_seconds` oder älter als `max_age_hours` wird abgelehnt.
- **JavaScript-Nachweis** (`require_js`): ein Feld, das erst das Skript im Browser bei Bedienung setzt. Bots, die das Formular direkt abschicken, scheitern daran.
- **Begrenzung je IP-Adresse:** höchstens `per_ip_per_day` neue Konten pro Tag.
- **E-Mail-Prüfung:** über `Contracts\RegistrationEmailCheck` austauschbar (Standard: alle Adressen erlaubt). Nur eindeutige Fälle ablehnen (Wegwerf-Postfächer), sonst trifft es echte Kunden.

Abgelehnte Versuche werden mit Grund protokolliert (ohne Adresse).

Das eigene Formular-Template muss `@include('moonshine-shop::account.partials.registration-guard')` direkt nach `@csrf` enthalten.

In der Kasse gehört das Partial für Gäste ebenfalls direkt nach `@csrf`:

```blade
@guest
    @include('moonshine-shop::account.partials.registration-guard', ['guardNoscript' => __('moonshine-shop::account.guard.checkout_no_js')])
@endguest
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.de.md) | Übersetzbare Felder, Slugs und Sprachpräfixe | erforderlich |
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.de.md) | Verkaufsauswertungen: Umsatz, Bestellungen, Kunden, Steuern, CSV | baut auf diesem Paket auf |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b/blob/main/README.de.md) | Geschäftskunden mit manueller Freigabe für den B2B-Kanal | baut auf diesem Paket auf |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions/blob/main/README.de.md) | Umsatzbeteiligung mit monatlichen Abrechnungen | baut auf diesem Paket auf |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.de.md) | Kundenakte, Notizen, Verlauf, Segmente und Aufgaben | baut auf diesem Paket auf |
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory/blob/main/README.de.md) | Lager mit Chargen, Bewegungen und Artikelimport | baut auf diesem Paket auf |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.de.md) | PDF-Rechnungen und Stornorechnungen | baut auf diesem Paket auf |
| [moonshine-lexoffice](https://github.com/SchilinskiAlexander/moonshine-lexoffice/blob/main/README.de.md) | Überträgt Rechnungen und Käufer an Lexware Office | baut auf diesem Paket auf |
| [moonshine-order-files](https://github.com/SchilinskiAlexander/moonshine-order-files/blob/main/README.de.md) | Dateien und Korrekturabzüge an Bestellungen | baut auf diesem Paket auf |
| [moonshine-payments](https://github.com/SchilinskiAlexander/moonshine-payments/blob/main/README.de.md) | Zahlung per PayPal und Stripe | baut auf diesem Paket auf |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos/blob/main/README.de.md) | Kasse: Rechnung am Handy erstellen und per Mail senden | baut auf diesem Paket auf |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer/blob/main/README.de.md) | Produktdesigner mit Vorlagen und Logo-Upload | baut auf diesem Paket auf |
| [moonshine-product-options](https://github.com/SchilinskiAlexander/moonshine-product-options/blob/main/README.de.md) | Personalisierungsfelder für Produkte | baut auf diesem Paket auf |
| [moonshine-quotes](https://github.com/SchilinskiAlexander/moonshine-quotes/blob/main/README.de.md) | PDF-Angebote aus dem Warenkorb | baut auf diesem Paket auf |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews/blob/main/README.de.md) | Produktbewertungen nach abgeschlossener Bestellung | baut auf diesem Paket auf |
| [moonshine-shop-channels](https://github.com/SchilinskiAlexander/moonshine-shop-channels/blob/main/README.de.md) | Verkaufskanäle (z. B. B2C und B2B) mit Zugriffsschutz | baut auf diesem Paket auf |
| [moonshine-tier-prices](https://github.com/SchilinskiAlexander/moonshine-tier-prices/blob/main/README.de.md) | Staffelpreise und Mindestmengen | baut auf diesem Paket auf |
| [moonshine-wishlist](https://github.com/SchilinskiAlexander/moonshine-wishlist/blob/main/README.de.md) | Merkliste mit Link zum Teilen | baut auf diesem Paket auf |
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de/blob/main/README.de.md) | Rechtstexte für deutsche Websites und Shops | optionale Anbindung |
| [moonshine-newsletter](https://github.com/SchilinskiAlexander/moonshine-newsletter/blob/main/README.de.md) | Newsletter mit Double-Opt-in, Listen und Kampagnen | optionale Anbindung |
| [moonshine-seo](https://github.com/SchilinskiAlexander/moonshine-seo/blob/main/README.de.md) | Meta-Tags, Schema.org, Sitemap und Weiterleitungen | optionale Anbindung |
| [moonshine-two-factor](https://github.com/SchilinskiAlexander/moonshine-two-factor/blob/main/README.de.md) | Zwei-Faktor-Anmeldung für Admins und Kunden | optionale Anbindung |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
