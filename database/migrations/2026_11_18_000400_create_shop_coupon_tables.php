<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_coupons', function (Blueprint $table): void {
            $table->id();
            // Wird klein geschrieben gespeichert, Vergleich ohne Groß-/Kleinschreibung.
            $table->string('code')->unique();
            $table->string('description')->nullable();
            $table->string('type', 20)->default('percent');
            // Prozent in Basispunkten (1500 = 15 %) oder Betrag in Cent.
            $table->unsignedInteger('amount');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_limit_per_user')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedInteger('minimum_amount')->nullable();
            $table->unsignedInteger('maximum_amount')->nullable();
            $table->boolean('individual_use')->default(false);
            $table->boolean('exclude_sale_items')->default(false);
            $table->json('allowed_emails')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });

        // Einschränkungen auf Produkte und Kategorien (einschließen/ausschließen).
        Schema::create('shop_coupon_restrictions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coupon_id')->constrained('shop_coupons')->cascadeOnDelete();
            $table->morphs('restrictable');
            $table->boolean('is_excluded')->default(false);

            $table->unique(['coupon_id', 'restrictable_type', 'restrictable_id', 'is_excluded'], 'shop_coupon_restrictions_unique');
        });

        Schema::create('shop_discount_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type', 30)->default('category_percent');
            // Basispunkte bei Prozent, Cent bei Beträgen.
            $table->unsignedInteger('amount');
            $table->json('conditions')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('combine_with_coupons')->default(false);
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_discount_rules');
        Schema::dropIfExists('shop_coupon_restrictions');
        Schema::dropIfExists('shop_coupons');
    }
};
