<?php

declare(strict_types=1);

return [
    'greeting' => 'Hallo :name,',
    'greeting_anonymous' => 'Hallo,',
    'closing' => 'Viele Grüße',
    'reset' => [
        'subject' => 'Neues Passwort für dein Konto bei :site',
        'heading' => 'Neues Passwort festlegen',
        'text' => 'du hast ein neues Passwort für dein Kundenkonto angefordert. Über den Button legst du es fest.',
        'button' => 'Neues Passwort festlegen',
        'valid' => 'Der Link ist :count Minuten gültig.',
        'ignore' => 'Du hast kein neues Passwort angefordert? Dann kannst du diese E-Mail ignorieren, dein Passwort bleibt unverändert.',
    ],
    'view_order' => 'Bestellung ansehen',
    'order_details' => 'Bestellung :number',
    'tax_included' => 'enthaltene MwSt.',
    'tax_excluded' => 'zzgl. MwSt.',
    'consents_heading' => 'Deine Erklärungen bei der Bestellung',
    'consents_intro' => 'Bei deiner Bestellung am :date hast du folgende Erklärungen abgegeben:',

    'confirmation' => [
        'subject' => 'Deine Bestellung :number bei :shop',
        'heading' => 'Danke für deine Bestellung!',
        'intro' => 'wir haben deine Bestellung :number vom :date erhalten. Hier sind alle Details.',
    ],
    'payment_received' => [
        'subject' => 'Zahlung für Bestellung :number eingegangen',
        'heading' => 'Zahlung eingegangen',
        'intro' => 'deine Zahlung für Bestellung :number ist bei uns eingegangen. Wir bearbeiten jetzt deine Bestellung.',
    ],
    'completed' => [
        'subject' => 'Deine Bestellung :number ist fertig',
        'heading' => 'Deine Bestellung ist fertig',
        'intro' => 'deine Bestellung :number ist abgeschlossen. Vielen Dank für deinen Einkauf.',
    ],
    'cancelled' => [
        'subject' => 'Bestellung :number wurde storniert',
        'heading' => 'Bestellung storniert',
        'intro' => 'deine Bestellung :number vom :date wurde storniert. Bei Fragen antworte einfach auf diese Mail.',
    ],
    'refunded' => [
        'subject' => 'Bestellung :number wurde erstattet',
        'heading' => 'Bestellung erstattet',
        'intro' => 'der Betrag für deine Bestellung :number wurde erstattet. Je nach Zahlungsart kann es einige Tage dauern, bis er gutgeschrieben ist.',
    ],
    'new_order_admin' => [
        'subject' => '[:shop] Neue Bestellung :number',
        'heading' => 'Neue Bestellung :number',
        'intro' => 'Eingegangen am :date.',
    ],
];
