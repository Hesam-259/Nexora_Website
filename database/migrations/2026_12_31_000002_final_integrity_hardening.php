<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Refund provider namespace + optional link to the payment being refunded
        // (used for duplicate-charge refunds that are not order-level refunds).
        Schema::table('refunds', function (Blueprint $table) {
            $table->string('provider', 30)->default('manual')->after('status');
            $table->foreignId('payment_id')->nullable()->after('order_id')->constrained('payments')->nullOnDelete();
        });

        DB::table('refunds')->whereNull('provider')->orWhere('provider', '')->update(['provider' => 'manual']);

        // Preserve historical duplicate references for audit while making the
        // (provider, reference) namespace unique across all orders.
        $groups = DB::table('refunds')
            ->select('provider', 'reference', DB::raw('COUNT(*) as refund_count'))
            ->whereNotNull('reference')
            ->where('reference', '!=', '')
            ->groupBy('provider', 'reference')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($groups as $group) {
            $rows = DB::table('refunds')
                ->where('provider', $group->provider)
                ->where('reference', $group->reference)
                ->orderBy('id')
                ->get();
            $keeper = $rows->shift();
            if (! $keeper) {
                continue;
            }
            foreach ($rows as $duplicate) {
                $suffix = '#dup-'.$duplicate->id;
                $base = mb_substr((string) $duplicate->reference, 0, max(1, 190 - strlen($suffix)));
                DB::table('refunds')->where('id', $duplicate->id)->update([
                    'reference' => $base.$suffix,
                    'notes' => trim(((string) $duplicate->notes).' [duplicate legacy reference renamed for uniqueness]'),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('refunds', function (Blueprint $table) {
            $table->unique(['provider', 'reference'], 'refunds_provider_reference_unique');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('last_renewal_key', 100)->nullable()->after('auto_renew');
        });

        Schema::table('return_requests', function (Blueprint $table) {
            $table->timestamp('restocked_at')->nullable()->after('refund_amount');
        });

        // v0.2.1 stored partial refunds in the fulfilment status column, which made
        // shipped/delivered processing impossible. Restore the fulfilment lifecycle;
        // financial state lives in payment_status = partially_refunded.
        $legacy = DB::table('orders')->where('status', 'partially_refunded')->get(['id', 'requires_shipping']);
        foreach ($legacy as $order) {
            $shipment = DB::table('shipments')->where('order_id', $order->id)->orderByDesc('id')->first();
            $status = 'completed';
            if ($shipment && in_array($shipment->status, ['shipped', 'delivered'], true)) {
                $status = $shipment->status;
            } elseif ($order->requires_shipping) {
                $status = 'processing';
            }
            DB::table('orders')->where('id', $order->id)->update(['status' => $status, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('return_requests', function (Blueprint $table) {
            $table->dropColumn('restocked_at');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('last_renewal_key');
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->dropUnique('refunds_provider_reference_unique');
            $table->dropConstrainedForeignId('payment_id');
            $table->dropColumn('provider');
        });
    }
};
