<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Verborgene Positionsdaten (z. B. Gestaltungs-ID eines Konfigurators).
        Schema::table('shop_cart_items', static function (Blueprint $table): void {
            $table->json('meta')->nullable()->after('options');
        });

        // Einmalige Gebühren der Position und verborgene Positionsdaten.
        Schema::table('shop_order_items', static function (Blueprint $table): void {
            $table->json('fees')->nullable()->after('options');
            $table->json('meta')->nullable()->after('fees');
        });
    }

    public function down(): void
    {
        Schema::table('shop_order_items', static function (Blueprint $table): void {
            $table->dropColumn(['fees', 'meta']);
        });

        Schema::table('shop_cart_items', static function (Blueprint $table): void {
            $table->dropColumn('meta');
        });
    }
};
