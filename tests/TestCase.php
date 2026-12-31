<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Schema;
use MoonShine\Laravel\Providers\MoonShineServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use SchilinskiAlexander\MoonShineShop\Providers\ShopServiceProvider;
use SchilinskiAlexander\MoonShineShop\Tests\Fixtures\Customer;
use SchilinskiAlexander\MoonShineTranslatable\Providers\TranslatableServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            MoonShineServiceProvider::class,
            MediaLibraryServiceProvider::class,
            TranslatableServiceProvider::class,
            ShopServiceProvider::class,
        ];
    }

    /**
     * Media-Tabelle aus spatie/laravel-medialibrary (wird dort nur als Vorlage ausgeliefert).
     */
    protected function defineDatabaseMigrations(): void
    {
        // users und password_reset_tokens für das Kundenkonto (wie in einer Laravel-App).
        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', static function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        $migration = include __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub';
        $migration->up();
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.locale', 'de');
        $app['config']->set('app.fallback_locale', 'de');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('t', 32)));
        $app['config']->set('moonshine-shop.user_model', Customer::class);
        $app['config']->set('auth.providers.users.model', Customer::class);
    }
}
