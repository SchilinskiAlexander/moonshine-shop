<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_orders', function (Blueprint $table): void {
            // Geheimer Schlüssel für Bestätigungsseite und Links in Mails (auch für Gäste).
            $table->string('order_key', 40)->nullable()->unique()->after('number');
            $table->char('billing_country', 2)->nullable()->after('billing');
        });

        // Fortlaufende Nummernkreise (Bestellungen, später Rechnungen).
        Schema::create('shop_sequences', function (Blueprint $table): void {
            $table->string('name')->primary();
            $table->unsignedBigInteger('value')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_sequences');

        Schema::table('shop_orders', function (Blueprint $table): void {
            $table->dropUnique(['order_key']);
            $table->dropColumn(['order_key', 'billing_country']);
        });
    }
};
