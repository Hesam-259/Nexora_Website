<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('product_plans')->nullOnDelete();
            $table->string('license_key', 100)->unique();
            $table->string('status', 20)->default('active')->index();
            $table->string('type', 20)->default('lifetime');
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('max_activations')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('license_activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 191);
            $table->string('device_name', 191)->nullable();
            $table->string('os', 100)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
            $table->unique(['license_id', 'device_id']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('product_plans')->nullOnDelete();
            $table->foreignId('license_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->unsignedBigInteger('price')->default(0);
            $table->string('billing_interval', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['subscriptions', 'license_activations', 'licenses'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
