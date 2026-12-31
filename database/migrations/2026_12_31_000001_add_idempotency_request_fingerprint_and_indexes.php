<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Hash of checkout input fields only, so a reused idempotency key with a different
            // request can still be rejected after the winning request cleared the cart.
            $table->string('idempotency_request_fingerprint', 64)->nullable()->after('idempotency_fingerprint');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['order_id', 'status'], 'payments_order_status_idx');
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->index(['order_id', 'reference'], 'refunds_order_reference_idx');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropIndex('refunds_order_reference_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_order_status_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('idempotency_request_fingerprint');
        });
    }
};
