<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests\Fixtures;

use Illuminate\Foundation\Auth\User;
use Illuminate\Notifications\Notifiable;

/**
 * Kunden-Model für Tests (wie App\Models\User einer Laravel-App).
 */
final class Customer extends User
{
    use Notifiable;

    protected $table = 'users';

    protected $guarded = [];
}
