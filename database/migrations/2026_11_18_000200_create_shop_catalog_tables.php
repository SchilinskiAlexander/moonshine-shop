<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('shop_categories')->nullOnDelete();
            $table->json('name');
            $table->json('slug');
            $table->json('description')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('shop_tags', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->json('slug');
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('shop_attributes', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->string('slug')->unique();
            $table->string('type', 20)->default('select');
            $table->unsignedInteger('sort')->default(0);
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('shop_attribute_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attribute_id')->constrained('shop_attributes')->cascadeOnDelete();
            $table->json('value');
            $table->string('slug');
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();

            $table->unique(['attribute_id', 'slug']);
        });

        Schema::create('shop_products', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20)->default('simple');
            $table->string('status', 20)->default('draft');
            $table->json('name');
            $table->json('slug');
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->string('sku')->nullable()->unique();
            // Beträge in Cent, brutto.
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('sale_price')->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->foreignId('tax_class_id')->nullable()->constrained('shop_tax_classes')->nullOnDelete();
            $table->boolean('is_virtual')->default(true);
            $table->boolean('is_downloadable')->default(false);
            $table->boolean('sold_individually')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('reviews_allowed')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->unsignedInteger('sales_count')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });

        Schema::create('shop_category_product', function (Blueprint $table): void {
            $table->foreignId('category_id')->constrained('shop_categories')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);

            $table->primary(['category_id', 'product_id']);
        });

        Schema::create('shop_product_tag', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('shop_tags')->cascadeOnDelete();

            $table->primary(['product_id', 'tag_id']);
        });

        Schema::create('shop_attribute_value_product', function (Blueprint $table): void {
            $table->foreignId('attribute_value_id')->constrained('shop_attribute_values')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();

            $table->primary(['attribute_value_id', 'product_id']);
        });

        Schema::create('shop_product_relations', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('related_id')->constrained('shop_products')->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedInteger('sort')->default(0);

            $table->primary(['product_id', 'related_id', 'type']);
        });

        Schema::create('shop_bundle_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bundle_id')->constrained('shop_products')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('shop_products')->cascadeOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_optional')->default(false);
            $table->boolean('is_hidden')->default(false);
            // Rabatt auf den Einzelpreis in Basispunkten: 500 = 5 %.
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('min_quantity')->default(1);
            $table->unsignedInteger('max_quantity')->default(1);
            $table->timestamps();

            $table->unique(['bundle_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_bundle_items');
        Schema::dropIfExists('shop_product_relations');
        Schema::dropIfExists('shop_attribute_value_product');
        Schema::dropIfExists('shop_product_tag');
        Schema::dropIfExists('shop_category_product');
        Schema::dropIfExists('shop_products');
        Schema::dropIfExists('shop_attribute_values');
        Schema::dropIfExists('shop_attributes');
        Schema::dropIfExists('shop_tags');
        Schema::dropIfExists('shop_categories');
    }
};
