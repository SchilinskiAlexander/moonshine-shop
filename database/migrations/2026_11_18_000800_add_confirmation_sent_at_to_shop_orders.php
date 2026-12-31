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
            // Bestellbestätigung verschickt (verhindert doppelte Mails).
            $table->timestamp('confirmation_sent_at')->nullable()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $table): void {
            $table->dropColumn('confirmation_sent_at');
        });
    }
};
