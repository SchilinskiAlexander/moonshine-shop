<?php

declare(strict_types=1);

return [
    /*
    | Model der Shop-Kunden (Frontend), getrennt von den MoonShine-Admins.
    */
    'user_model' => env('SHOP_USER_MODEL', 'App\\Models\\User'),

    // Guard der Shop-Kunden (z. B. für „Als Kunde anmelden“ aus dem Admin).
    'customer_guard' => 'web',

    'currency' => env('SHOP_CURRENCY', 'EUR'),

    /*
    | Steuern: Preise werden brutto gepflegt. Besteuerung nach Shop-Standort
    | (`base`) oder nach Rechnungsland des Kunden (`billing`).
    */
    'tax' => [
        'prices_include_tax' => true,
        'based_on' => 'base',
        'base_country' => env('SHOP_BASE_COUNTRY', 'DE'),
        // Kleinunternehmer nach § 19 UStG: überall 0 % Steuer, Steuerklassen werden ignoriert.
        // Gleicher Schalter wie in moonshine-invoices (eine der beiden Variablen genügt).
        'small_business' => (bool) env('SHOP_SMALL_BUSINESS', env('INVOICE_SMALL_BUSINESS', false)),
    ],

    /*
    | Pfade im Frontend. Standard sind deutsche Pfade.
    | Bei Änderung leiten die alten Pfade automatisch per 301 weiter
    | (`legacy_prefixes`).
    */
    'routes' => [
        'shop' => 'alle-produkte',
        'product' => 'produkt',
        'category' => 'produkt-kategorie',
        'tag' => 'produkt-schlagwort',
        'cart' => 'warenkorb',
        'checkout' => 'kasse',
        'account' => 'mein-konto',
        'legacy_prefixes' => [
            'product' => ['produkt'],
            'category' => ['produkt-kategorie'],
            'tag' => ['produkt-schlagwort'],
        ],
    ],

    /*
    | Speicherort für herunterladbare Produktdateien (nicht öffentlich).
    */
    'downloads_disk' => env('SHOP_DOWNLOADS_DISK', 'local'),

    /*
    | Lebensdauer von Gast-Warenkörben in Tagen und Name des Cookies.
    */
    'cart_lifetime_days' => 30,

    /*
    | Systembestätigung: Produkte in diesen Hauptkategorien (Slugs) gibt es je
    | System in eigenen Varianten (z. B. je CMS). Vor dem Warenkorb muss der
    | Kunde bestätigen, dass er dieses System nutzt; die Bestätigung steht in
    | der Bestellung.
    */
    'system_categories' => [],

    /*
    | Design-Sets bevorzugen: Gibt es zu einem Produkt ein Set aus genau diesem
    | Produkt plus optionalen Extras, zeigt der Katalog nur das Set und die Seite
    | des Einzelprodukts leitet dauerhaft dorthin um (Extras immer im Angebot).
    */
    'prefer_design_sets' => false,

    /*
    | Gesamtliste aller Produkte (Route shop.index). Abgeschaltet leitet sie
    | dauerhaft auf die Startseite um.
    */
    'catalog_index' => true,

    /*
    | Schlagwörter. Abgeschaltet: kein Feld am Produkt, kein Menüpunkt im Admin,
    | Schlagwortseiten leiten dauerhaft auf die Startseite um.
    */
    'tags' => true,

    /*
    | Jedes Produkt nur in Menge 1 (keine Mengenfelder). Dasselbe Produkt kann
    | trotzdem mehrfach als eigene Position (z. B. andere Personalisierung) bestellt werden.
    */
    'single_quantity' => false,

    /*
    | Höchstmenge je Position, solange keine QuantityPolicy (z. B. Staffelpreise)
    | eigene Regeln liefert.
    */
    'max_quantity' => 99,

    /*
    | Bestellen nur mit Kundenkonto: Gäste legen es in der Kasse mit an
    | (Passwort), die Bestellung gehört dann zum Konto.
    */
    'account_required' => false,

    /*
    | Spamschutz der Registrierung (Honeypot, Ausfüllzeit, JavaScript-Nachweis,
    | Begrenzung je IP-Adresse). E-Mail-Prüfung über den Vertrag RegistrationEmailCheck.
    */
    'registration_guard' => [
        'enabled' => true,
        'min_seconds' => 4,
        'max_age_hours' => 12,
        'require_js' => true,
        'per_ip_per_day' => 3,
    ],
    'cart_cookie' => 'shop_cart',

    /*
    | Kanäle: mehrere Shops in einer Anwendung (z. B. B2C und B2B) mit gemeinsamen
    | Produkten, Kundenkonten und Bestellnummern. Geordnete Liste, der erste Eintrag
    | ist der Standardkanal. Ohne Angabe (null) gibt es genau einen Kanal „default“
    | wie bisher: ohne Präfix, Routennamen „shop.*“, Cookie wie cart_cookie.
    |
    | Je Kanal (alles optional):
    |   label                  Anzeigename im Admin (Standard: Schlüssel)
    |   prefix                 URL-Präfix, z. B. „b2b/shop“ (Standard: leer bzw. Schlüssel)
    |   route_name             Präfix der Routennamen (Standard: „shop“ bzw. „{key}.shop“)
    |   cart_cookie            Warenkorb-Cookie (Standard: cart_cookie bzw. cart_cookie_{key})
    |   middleware             für alle Routen des Kanals
    |   storefront_middleware  zusätzlich für Katalog, Warenkorb, Kasse
    |   account_middleware     zusätzlich für Anmeldung und Kundenkonto
    |   banner_partials        Views oben im Shop-Layout (erhalten $channel)
    |   prices_include_tax     Preise brutto (true, Standard) oder netto zzgl. MwSt. (false)
    |   promotions             Angebote, Rabattregeln, Banner und Gutscheine (Standard: true)
    |   payment_methods        erlaubte Zahlarten, z. B. ['bacs'] (Standard: alle)
    |   order_number_prefix    Präfix der Bestellnummer (Standard: order_number.prefix)
    |
    | Beispiel: ['b2c' => [], 'b2b' => ['prefix' => 'b2b/shop', 'route_name' => 'b2b.shop']]
    */
    'channels' => null,

    /*
    | Frontend: Blade-Layout, das die Shop-Seiten erweitern (`@section('content')`),
    | und Produkte je Seite im Katalog.
    */
    'layout' => 'moonshine-shop::layouts.shop',
    'per_page' => 24,

    /*
    | Zusätzliche Abschnitte in der Bestellansicht (Bestätigungsseite und
    | Kundenkonto), z. B. Rechnungen oder Design-Dateien. Plugins ergänzen
    | diese Liste selbst; jedes Partial erhält `$order`.
    */
    'order_view_partials' => [],

    /*
    | Weitere Erweiterungspunkte für Plugins (z. B. Merkliste):
    | - product_action_partials: Produktseite, unter „In den Warenkorb“ (`$product`)
    | - product_card_partials: Produktkarte in Listen (`$product`)
    | - account_nav_partials: zusätzliche Einträge (<li>) im Kontomenü
    | - line_item_partials: je Position in Warenkorb, Kasse und Bestellansicht
    |   (`$meta`, `$context` = cart|checkout|order, `$productId`)
    | - cart_action_partials: Warenkorb, unter „Zur Kasse“ (`$summary`)
    */
    'product_action_partials' => [],
    'product_card_partials' => [],
    'account_nav_partials' => [],
    'line_item_partials' => [],
    'cart_action_partials' => [],

    /*
    | Bestellnummern: fortlaufend ab `start`. Nach dem Import der alten
    | Bestellungen auf die höchste alte Nummer + 1 setzen.
    */
    'order_number' => [
        'prefix' => env('SHOP_ORDER_PREFIX', ''),
        'start' => (int) env('SHOP_ORDER_START', 1),
    ],

    /*
    | Zahlarten. Überweisung ist vorläufig im Shop enthalten; weitere Zahlarten
    | kommen aus dem Plugin moonshine-payments.
    */
    'payments' => [
        'bacs' => [
            'enabled' => true,
            'account_holder' => env('SHOP_BANK_ACCOUNT_HOLDER'),
            'iban' => env('SHOP_BANK_IBAN'),
            'bic' => env('SHOP_BANK_BIC'),
            'bank' => env('SHOP_BANK_NAME'),
        ],
    ],

    /*
    | Mails zu Bestellungen. `admin_address` erhält eine Benachrichtigung bei
    | jeder neuen Bestellung (leer = keine).
    */
    'mail' => [
        'enabled' => true,
        'admin_address' => env('SHOP_ADMIN_EMAIL'),
        // Name unter „Viele Grüße“ in Kundenmails; leer = App-Name.
        'signature' => env('SHOP_MAIL_SIGNATURE'),
        // Nur Bestellungen aus einem Shop-Kanal bekommen Mails; Bestellungen ohne Kanal
        // (Kasse, Admin) verschicken ihre Belege selbst.
        'only_channel_orders' => false,
    ],

    /*
    | Text-Kopie einer Bestellung im Admin („Inhalt kopieren“). Überschrift mit
    | Platzhalter :number; leer = Übersetzung „Bestellung :number“.
    */
    'order_copy' => [
        'heading' => null,
    ],

    /*
    | Länder, die im Checkout auswählbar sind (ISO-Codes). Leer = alle.
    */
    'countries' => ['DE', 'AT', 'CH', 'NL', 'BE', 'LU', 'FR', 'IT', 'ES', 'PL', 'CZ', 'HU', 'DK', 'SE', 'MT', 'GB', 'US'],
];
