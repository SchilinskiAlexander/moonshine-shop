<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Vite;

// Strenge Content-Security-Policy der App (ohne 'unsafe-inline'): Inline-Styles und
// -Skripte des Shops tragen die Nonce aus Vite::useCspNonce().
it('gibt Styles und Skripte mit der CSP-Nonce der App aus', function (): void {
    Vite::useCspNonce('test-nonce');

    $html = (string) $this->get(route('shop.account.register'))->assertOk()->getContent();

    preg_match_all('/<(style|script)\b[^>]*>/', $html, $tags);

    expect($tags[0])->not->toBeEmpty()
        ->each->toContain('nonce="test-nonce"')
        ->and($html)->not->toMatch('/<[a-z]+[^>]*\sstyle="/');
});

it('lässt die Nonce ohne CSP der App leer', function (): void {
    $this->get(route('shop.account.register'))->assertOk()->assertSee('<style nonce="">', false);
});
