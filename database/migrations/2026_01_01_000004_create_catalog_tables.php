<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->string('description', 500)->nullable();
            $table->string('icon', 60)->nullable();
            $table->string('image', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('name', 255);
            $table->string('slug', 191)->unique();
            $table->string('sku', 100)->nullable()->unique();
            $table->string('type', 30)->default('software')->index();
            $table->string('tagline', 255)->nullable();
            $table->string('short_description', 500)->nullable();
            $table->longText('description')->nullable();
            $table->json('features')->nullable();
            $table->json('specs')->nullable();
            $table->json('compatibility')->nullable();
            $table->text('requirements')->nullable();
            $table->text('docs')->nullable();
            $table->string('price_type', 30)->default('one_time')->index();
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedBigInteger('compare_at_price')->nullable();
            $table->string('billing_interval', 20)->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('track_stock')->default(false);
            $table->integer('stock_quantity')->nullable();
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->unsignedInteger('weight')->nullable();
            $table->string('barcode', 100)->nullable();
            $table->unsignedInteger('warranty_months')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('og_image', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('alt', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('price_type', 30)->default('one_time');
            $table->unsignedBigInteger('price')->nullable();
            $table->string('billing_interval', 20)->nullable();
            $table->unsignedInteger('duration_days')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('sku', 100)->nullable();
            $table->json('attributes')->nullable();
            $table->unsignedBigInteger('price')->nullable();
            $table->integer('stock_quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('version', 50);
            $table->string('channel', 20)->default('stable');
            $table->string('file_path', 500)->nullable();
            $table->string('file_name', 255)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->longText('release_notes')->nullable();
            $table->text('system_requirements')->nullable();
            $table->boolean('is_latest')->default(false);
            $table->boolean('is_deprecated')->default(false);
            $table->unsignedBigInteger('downloads_count')->default(0);
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'version']);
        });

        Schema::create('product_related', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_product_id')->constrained('products')->cascadeOnDelete();
            $table->primary(['product_id', 'related_product_id']);
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });
    }

    public function down(): void
    {
        foreach (['wishlists', 'product_related', 'product_versions', 'product_variants', 'product_plans', 'product_images', 'products', 'product_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
