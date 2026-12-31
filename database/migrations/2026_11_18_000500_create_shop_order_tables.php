<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->string('email');
            // Rechnungsadresse als Momentaufnahme (Name, Firma, Straße, PLZ, Ort, Land, Telefon).
            $table->json('billing');
            $table->char('currency', 3)->default('EUR');
            // Beträge in Cent.
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('discount_total')->default(0);
            $table->unsignedInteger('tax_total')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->boolean('prices_include_tax')->default(true);
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_method_title')->nullable();
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('transaction_id')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('customer_note')->nullable();
            $table->string('locale', 5)->default('de');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('shop_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('parent_item_id')->nullable()->constrained('shop_order_items')->cascadeOnDelete();
            // Bleibt erhalten, auch wenn das Produkt später gelöscht wird.
            $table->foreignId('product_id')->nullable()->constrained('shop_products')->nullOnDelete();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('unit_price')->default(0);
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('discount')->default(0);
            // Basispunkte: 1900 = 19 %.
            $table->unsignedInteger('tax_rate')->default(0);
            $table->unsignedInteger('tax_amount')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->json('options')->nullable();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('shop_order_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->string('author_type', 20)->default('system');
            $table->unsignedBigInteger('author_id')->nullable();
            $table->text('content');
            $table->boolean('is_customer_visible')->default(false);
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('shop_order_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('refunded_by')->nullable();
            $table->string('payment_reference')->nullable();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('shop_order_coupons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('shop_orders')->cascadeOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained('shop_coupons')->nullOnDelete();
            $table->string('code');
            $table->unsignedInteger('discount')->default(0);
            $table->timestamps();
        });

        Schema::create('shop_coupon_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coupon_id')->constrained('shop_coupons')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('shop_orders')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('email')->index();
            $table->timestamps();
        });

        Schema::create('shop_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('author_name');
            $table->string('author_email')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('content')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_verified_owner')->default(false);
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['product_id', 'is_approved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_reviews');
        Schema::dropIfExists('shop_coupon_usages');
        Schema::dropIfExists('shop_order_coupons');
        Schema::dropIfExists('shop_order_refunds');
        Schema::dropIfExists('shop_order_notes');
        Schema::dropIfExists('shop_order_items');
        Schema::dropIfExists('shop_orders');
    }
};
