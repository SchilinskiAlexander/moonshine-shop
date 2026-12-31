<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Models\Coupon;

it('speichert Codes klein und findet sie unabhängig von der Schreibweise', function (): void {
    Coupon::factory()->create(['code' => ' Winter2026 ']);

    expect(Coupon::query()->byCode('WINTER2026')->exists())->toBeTrue()
        ->and(Coupon::query()->value('code'))->toBe('winter2026');
});

it('prüft Aktivität, Zeitraum und Nutzungslimit', function (): void {
    $coupon = Coupon::factory()->create();

    expect($coupon->isValid())->toBeTrue();

    $coupon->update(['expires_at' => now()->subDay()]);
    expect($coupon->fresh()->isValid())->toBeFalse();

    $coupon->update(['expires_at' => null, 'starts_at' => now()->addDay()]);
    expect($coupon->fresh()->isValid())->toBeFalse();

    $coupon->update(['starts_at' => null, 'usage_limit' => 1, 'used_count' => 1]);
    expect($coupon->fresh()->isValid())->toBeFalse();

    $coupon->update(['usage_limit' => null, 'is_active' => false]);
    expect($coupon->fresh()->isValid())->toBeFalse();
});
