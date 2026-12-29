<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // verified_pending_settlement is longer than the original 20-character column.
            $table->string('status', 40)->default('pending')->change();
            $table->string('ref_id', 191)->nullable()->after('provider_ref');
            $table->text('settlement_error')->nullable()->after('payload');
        });

        // Historical installs may contain several verified payment rows for the same gateway
        // transaction. Preserve every row for auditing but neutralise duplicate identifiers so
        // a unique constraint can be applied safely.
        $this->reconcileDuplicatePayments();

        Schema::table('payments', function (Blueprint $table) {
            $table->unique(['provider', 'provider_ref'], 'payments_provider_ref_unique');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('idempotency_fingerprint', 64)->nullable()->after('idempotency_key');
        });

        Schema::create('refund_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('amount')->default(0);
            $table->timestamps();
            $table->index(['order_item_id']);
        });
    }

    private function reconcileDuplicatePayments(): void
    {
        $groups = DB::table('payments')
            ->select('provider', 'provider_ref', DB::raw('COUNT(*) as payment_count'))
            ->whereNotNull('provider_ref')
            ->where('provider_ref', '!=', '')
            ->groupBy('provider', 'provider_ref')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($groups as $group) {
            $rows = DB::table('payments')
                ->where('provider', $group->provider)
                ->where('provider_ref', $group->provider_ref)
                ->orderByRaw("CASE WHEN status IN ('verified', 'refunded', 'partially_refunded', 'verified_pending_settlement') THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->get();

            $keeper = $rows->shift();
            if (! $keeper) {
                continue;
            }

            foreach ($rows as $duplicate) {
                $suffix = '#dup-'.$duplicate->id;
                $maxBase = 191 - strlen($suffix);
                $base = mb_substr((string) $duplicate->provider_ref, 0, max(1, $maxBase));
                DB::table('payments')->where('id', $duplicate->id)->update([
                    'provider_ref' => $base.$suffix,
                    'status' => 'duplicate',
                    'settlement_error' => 'Duplicate legacy payment record for the same provider reference; retained for audit history.',
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_items');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('idempotency_fingerprint');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('payments_provider_ref_unique');
            $table->dropColumn(['ref_id', 'settlement_error']);
        });

        // Shrink the status column back to its original size after normalising long values
        // that cannot exist in the old schema.
        DB::table('payments')->where('status', 'verified_pending_settlement')->update(['status' => 'pending']);
        Schema::table('payments', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });
    }
};
