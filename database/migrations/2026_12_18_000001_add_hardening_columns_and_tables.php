<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Products and users are retained for historical financial records.
        Schema::table('products', function (Blueprint $table) {
            $table->softDeletes();
            $table->boolean('fulfillment_requires_shipping')->nullable();
            $table->boolean('is_returnable')->default(true);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
            $table->timestamp('anonymized_at')->nullable();
        });

        // Encrypted license keys use a wider column and a lookup hash.
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('license_key', 500)->nullable()->change();
            $table->string('license_key_hash', 64)->nullable()->unique();
        });
        DB::table('licenses')->whereNotNull('license_key')->orderBy('id')->select(['id', 'license_key'])->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('licenses')->where('id', $row->id)->update(['license_key_hash' => hash('sha256', strtoupper(trim((string) $row->license_key)))]);
            }
        });

        // Legacy databases could contain duplicate carts because the old schema had no unique
        // constraints. Merge their items into the oldest cart before adding unique indexes so
        // no customer cart data is lost.
        $this->reconcileDuplicateCarts();

        Schema::table('carts', function (Blueprint $table) {
            $table->unique('user_id');
            $table->unique('session_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_method', 60)->nullable();
            $table->string('idempotency_key', 100)->nullable();
            $table->unique(['user_id', 'idempotency_key']);
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->integer('stock_before')->nullable();
            $table->integer('stock_after')->nullable();
        });

        Schema::table('product_versions', function (Blueprint $table) {
            $table->string('checksum_sha256', 64)->nullable();
        });

        Schema::table('api_tokens', function (Blueprint $table) {
            $table->timestamp('revoked_at')->nullable();
        });

        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
            $table->index(['product_id', 'variant_id', 'status'], 'inv_res_lookup_idx');
        });

        Schema::create('discount_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discount_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('reserved')->index();
            $table->timestamps();
            $table->unique(['discount_id', 'order_id']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('return_request_id')->nullable()->constrained('return_requests')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('status', 30)->default('requested')->index();
            $table->string('reference', 190)->nullable();
            $table->string('reason', 500)->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Merge duplicate carts for the same non-null owner key (user_id or session_id).
     * The oldest cart is kept; items are matched by product/plan/variant and quantities
     * are summed up to the documented cart cap of 100.
     */
    private function reconcileDuplicateCarts(): void
    {
        foreach (['user_id', 'session_id'] as $column) {
            $groups = DB::table('carts')
                ->select($column, DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as cart_count'))
                ->whereNotNull($column)
                ->groupBy($column)
                ->havingRaw('COUNT(*) > 1')
                ->orderBy($column)
                ->get();

            foreach ($groups as $group) {
                $owner = $group->{$column};
                $keepId = (int) $group->keep_id;
                $duplicateIds = DB::table('carts')->where($column, $owner)->where('id', '!=', $keepId)->orderBy('id')->pluck('id');
                if ($duplicateIds->isEmpty()) {
                    continue;
                }

                $duplicateItems = DB::table('cart_items')->whereIn('cart_id', $duplicateIds)->orderBy('id')->get();
                foreach ($duplicateItems as $item) {
                    $existingQuery = DB::table('cart_items')->where('cart_id', $keepId)->where('product_id', $item->product_id);
                    if ($item->plan_id === null) {
                        $existingQuery->whereNull('plan_id');
                    } else {
                        $existingQuery->where('plan_id', $item->plan_id);
                    }
                    if ($item->variant_id === null) {
                        $existingQuery->whereNull('variant_id');
                    } else {
                        $existingQuery->where('variant_id', $item->variant_id);
                    }
                    $existing = $existingQuery->first();
                    if ($existing) {
                        $quantity = min(100, (int) $existing->quantity + (int) $item->quantity);
                        DB::table('cart_items')->where('id', $existing->id)->update([
                            'quantity' => $quantity,
                            'updated_at' => now(),
                        ]);
                    } else {
                        DB::table('cart_items')->where('id', $item->id)->update([
                            'cart_id' => $keepId,
                            'quantity' => min(100, max(1, (int) $item->quantity)),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Remove any remaining rows of the duplicate carts, then the carts themselves.
                DB::table('cart_items')->whereIn('cart_id', $duplicateIds)->delete();
                DB::table('carts')->whereIn('id', $duplicateIds)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('discount_reservations');
        Schema::dropIfExists('inventory_reservations');

        Schema::table('api_tokens', fn (Blueprint $table) => $table->dropColumn('revoked_at'));
        Schema::table('product_versions', fn (Blueprint $table) => $table->dropColumn('checksum_sha256'));
        Schema::table('inventory_movements', fn (Blueprint $table) => $table->dropColumn(['stock_before', 'stock_after']));
        // MySQL may use the newer unique index to support the user_id foreign key,
        // so restore a dedicated index before dropping the unique constraint.
        Schema::table('orders', fn (Blueprint $table) => $table->index('user_id'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'idempotency_key']);
            $table->dropColumn(['shipping_method', 'idempotency_key']);
        });
        Schema::table('carts', fn (Blueprint $table) => $table->index('user_id'));
        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropUnique(['session_id']);
        });
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropUnique(['license_key_hash']);
            $table->dropColumn('license_key_hash');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('anonymized_at');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['fulfillment_requires_shipping', 'is_returnable']);
        });
    }
};
