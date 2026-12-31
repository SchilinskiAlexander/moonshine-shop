<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aktionsbanner im Kopf der Seite, solange die Regel läuft (optional mit Countdown bis ends_at).
        Schema::table('shop_discount_rules', function (Blueprint $table): void {
            $table->string('banner_text', 150)->nullable()->after('combine_with_coupons');
            $table->string('banner_url')->nullable()->after('banner_text');
            $table->boolean('banner_countdown')->default(true)->after('banner_url');
        });
    }

    public function down(): void
    {
        Schema::table('shop_discount_rules', function (Blueprint $table): void {
            $table->dropColumn(['banner_text', 'banner_url', 'banner_countdown']);
        });
    }
};
