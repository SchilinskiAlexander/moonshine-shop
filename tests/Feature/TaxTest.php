<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShop\Models\TaxClass;

it('findet den Steuersatz, länderspezifisch vor allgemein', function (): void {
    $class = TaxClass::create(['name' => ['de' => 'Standard'], 'is_default' => true]);
    $class->rates()->create(['rate' => 1900, 'name' => ['de' => 'MwSt.']]);
    $class->rates()->create(['country' => 'AT', 'rate' => 2000, 'name' => ['de' => 'USt. AT']]);

    expect($class->rateFor('DE')?->rate)->toBe(1900)
        ->and($class->rateFor('AT')?->rate)->toBe(2000)
        ->and($class->rateFor(null)?->percent())->toBe(19.0)
        ->and(TaxClass::default()?->id)->toBe($class->id);
});
