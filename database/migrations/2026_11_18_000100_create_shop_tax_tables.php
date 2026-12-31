<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_tax_classes', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('shop_tax_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tax_class_id')->constrained('shop_tax_classes')->cascadeOnDelete();
            // ISO-3166-Ländercode, null = gilt für alle Länder.
            $table->char('country', 2)->nullable();
            // Steuersatz in Basispunkten: 1900 = 19 %.
            $table->unsignedInteger('rate');
            $table->json('name');
            $table->unsignedInteger('priority')->default(0);
            $table->timestamps();

            $table->index(['tax_class_id', 'country']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_tax_rates');
        Schema::dropIfExists('shop_tax_classes');
    }
};
