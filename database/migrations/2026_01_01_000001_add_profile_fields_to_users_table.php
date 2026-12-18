<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('city', 100)->nullable()->after('phone');
            $table->string('province', 100)->nullable()->after('city');
            $table->string('postal_code', 20)->nullable()->after('province');
            $table->text('address')->nullable()->after('postal_code');
            $table->string('avatar')->nullable()->after('address');
            $table->string('status', 20)->default('active')->index()->after('avatar');
            $table->timestamp('last_login_at')->nullable()->after('status');
            $table->boolean('two_factor_enabled')->default(false)->after('last_login_at');
            $table->string('two_factor_secret', 255)->nullable()->after('two_factor_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'city', 'province', 'postal_code', 'address', 'avatar', 'status', 'last_login_at', 'two_factor_enabled', 'two_factor_secret']);
        });
    }
};
