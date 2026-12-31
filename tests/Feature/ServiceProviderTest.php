<?php

declare(strict_types=1);

it('lädt die Paket-Konfiguration', function (): void {
    expect(config('moonshine-shop'))->toBeArray();
});

it('lädt die deutschen Übersetzungen', function (): void {
    expect(__('moonshine-shop::messages.title'))->toBe('Shop');
});
