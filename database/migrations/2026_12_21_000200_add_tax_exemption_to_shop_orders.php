<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grund einer Steuerbefreiung (z. B. „reverse_charge“), sonst null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_orders', static function (Blueprint $table): void {
            $table->string('tax_exemption', 32)->nullable()->after('prices_include_tax');
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', static function (Blueprint $table): void {
            $table->dropColumn('tax_exemption');
        });
    }
};
