<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;

/**
 * Kanal an Warenkorb und Bestellung. Vorhandene Warenkörbe gehören zum
 * Standardkanal; vorhandene Bestellungen bleiben ohne Kanal (Kasse, Admin),
 * die App ordnet sie bei Bedarf selbst zu.
 */
return new class extends Migration
{
    public function up(): void
    {
        $default = app(ChannelRegistry::class)->default()->key;

        Schema::table('shop_carts', static function (Blueprint $table) use ($default): void {
            $table->string('channel', 32)->default($default)->after('token');
            $table->index(['user_id', 'channel']);
        });

        Schema::table('shop_orders', static function (Blueprint $table): void {
            $table->string('channel', 32)->nullable()->after('number')->index();
        });
    }

    public function down(): void
    {
        Schema::table('shop_carts', static function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'channel']);
            $table->dropColumn('channel');
        });

        Schema::table('shop_orders', static function (Blueprint $table): void {
            $table->dropIndex(['channel']);
            $table->dropColumn('channel');
        });
    }
};
