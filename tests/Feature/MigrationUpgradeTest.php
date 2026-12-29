<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private string $legacyFile;

    private const PRE_HARDENING = [
        '0001_01_01_000000_create_users_table.php',
        '0001_01_01_000001_create_cache_table.php',
        '0001_01_01_000002_create_jobs_table.php',
        '2026_01_01_000001_add_profile_fields_to_users_table.php',
        '2026_01_01_000002_create_rbac_and_system_tables.php',
        '2026_01_01_000003_create_cms_tables.php',
        '2026_01_01_000004_create_catalog_tables.php',
        '2026_01_01_000005_create_commerce_tables.php',
        '2026_01_01_000006_create_licensing_tables.php',
        '2026_01_01_000007_create_support_tables.php',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->legacyFile = storage_path('framework/testing/legacy-'.uniqid().'.sqlite');
        @mkdir(dirname($this->legacyFile), 0775, true);
        touch($this->legacyFile);
        config(['database.connections.legacy' => [
            'driver' => 'sqlite', 'database' => $this->legacyFile, 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge('legacy');
    }

    protected function tearDown(): void
    {
        DB::purge('legacy');
        @unlink($this->legacyFile);
        parent::tearDown();
    }

    private function migrate(string $file): void
    {
        $this->artisan('migrate', [
            '--database' => 'legacy',
            '--path' => base_path('database/migrations/'.$file),
            '--realpath' => true,
            '--force' => true,
        ])->assertSuccessful();
    }

    private function seedLegacyCarts(): void
    {
        $db = DB::connection('legacy');
        $now = now();
        $db->table('users')->insert([
            'id' => 1, 'name' => 'کاربر قدیمی', 'email' => 'legacy@example.test', 'password' => bcrypt('secret'), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $db->table('products')->insert([
            ['id' => 1, 'name' => 'محصول یک', 'slug' => 'product-one', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'محصول دو', 'slug' => 'product-two', 'created_at' => $now, 'updated_at' => $now],
        ]);
        $db->table('carts')->insert([
            ['id' => 10, 'user_id' => 1, 'session_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'user_id' => 1, 'session_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'user_id' => null, 'session_id' => 'legacy-session', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 21, 'user_id' => null, 'session_id' => 'legacy-session', 'created_at' => $now, 'updated_at' => $now],
        ]);
        $db->table('cart_items')->insert([
            ['cart_id' => 10, 'product_id' => 1, 'plan_id' => null, 'variant_id' => null, 'quantity' => 60, 'unit_price' => 100000, 'created_at' => $now, 'updated_at' => $now],
            ['cart_id' => 11, 'product_id' => 1, 'plan_id' => null, 'variant_id' => null, 'quantity' => 70, 'unit_price' => 100000, 'created_at' => $now, 'updated_at' => $now],
            ['cart_id' => 11, 'product_id' => 2, 'plan_id' => null, 'variant_id' => null, 'quantity' => 5, 'unit_price' => 200000, 'created_at' => $now, 'updated_at' => $now],
            ['cart_id' => 20, 'product_id' => 1, 'plan_id' => null, 'variant_id' => null, 'quantity' => 2, 'unit_price' => 100000, 'created_at' => $now, 'updated_at' => $now],
            ['cart_id' => 21, 'product_id' => 1, 'plan_id' => null, 'variant_id' => null, 'quantity' => 3, 'unit_price' => 100000, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function test_hardening_migration_reconciles_duplicate_legacy_carts_before_unique_indexes(): void
    {
        foreach (self::PRE_HARDENING as $file) {
            $this->migrate($file);
        }
        $this->seedLegacyCarts();

        $this->migrate('2026_12_18_000001_add_hardening_columns_and_tables.php');

        $db = DB::connection('legacy');
        // Duplicate carts were merged: only the oldest user cart (10) and guest cart (20) remain.
        $this->assertSame(2, $db->table('carts')->count());
        $this->assertSame(1, $db->table('carts')->where('user_id', 1)->count());
        $this->assertSame(1, $db->table('carts')->where('session_id', 'legacy-session')->count());
        $this->assertNull($db->table('carts')->where('id', 11)->first());
        $this->assertNull($db->table('carts')->where('id', 21)->first());

        // User cart: product 1 quantity 60 + 70 capped at 100; product 2 preserved with quantity 5.
        $userItems = $db->table('cart_items')->where('cart_id', 10)->orderBy('product_id')->get();
        $this->assertCount(2, $userItems);
        $this->assertSame(100, (int) $userItems[0]->quantity);
        $this->assertSame(5, (int) $userItems[1]->quantity);
        // Guest cart items merged (2 + 3) and no orphan rows remain.
        $this->assertSame(5, (int) $db->table('cart_items')->where('cart_id', 20)->value('quantity'));
        $this->assertSame(0, $db->table('cart_items')->whereIn('cart_id', [11, 21])->count());

        // Unique indexes now reject duplicate owners.
        $now = now();
        try {
            $db->table('carts')->insert(['user_id' => 1, 'session_id' => null, 'created_at' => $now, 'updated_at' => $now]);
            $this->fail('Expected unique constraint on carts.user_id.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
        try {
            $db->table('carts')->insert(['user_id' => null, 'session_id' => 'legacy-session', 'created_at' => $now, 'updated_at' => $now]);
            $this->fail('Expected unique constraint on carts.session_id.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
        // Null values are still allowed more than once.
        $db->table('carts')->insert([
            ['user_id' => null, 'session_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['user_id' => null, 'session_id' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->assertSame(4, $db->table('carts')->count());
    }

    public function test_hardening_migration_rolls_back_cleanly(): void
    {
        foreach (self::PRE_HARDENING as $file) {
            $this->migrate($file);
        }
        $this->migrate('2026_12_18_000001_add_hardening_columns_and_tables.php');
        $this->artisan('migrate:rollback', ['--database' => 'legacy', '--step' => 1, '--force' => true])->assertSuccessful();

        $db = DB::connection('legacy');
        $now = now();
        $db->table('users')->insert(['id' => 1, 'name' => 'کاربر', 'email' => 'rollback@example.test', 'password' => 'x', 'created_at' => $now, 'updated_at' => $now]);
        $db->table('carts')->insert([
            ['user_id' => 1, 'session_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['user_id' => 1, 'session_id' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->assertSame(2, $db->table('carts')->where('user_id', 1)->count());
        $this->assertFalse(Schema::connection('legacy')->hasColumn('users', 'anonymized_at'));
        $this->assertFalse(Schema::connection('legacy')->hasTable('refunds'));
    }

    public function test_payment_migration_reconciles_duplicate_verified_payments_and_is_reversible(): void
    {
        foreach (self::PRE_HARDENING as $file) {
            $this->migrate($file);
        }
        $this->migrate('2026_12_18_000001_add_hardening_columns_and_tables.php');

        $db = DB::connection('legacy');
        $now = now();
        $db->table('users')->insert(['id' => 1, 'name' => 'کاربر', 'email' => 'pay@example.test', 'password' => 'x', 'created_at' => $now, 'updated_at' => $now]);
        $db->table('orders')->insert([
            'id' => 1, 'order_number' => 'NX-OLD-1', 'user_id' => 1, 'status' => 'completed', 'payment_status' => 'paid', 'total' => 500000, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $db->table('payments')->insert([
            ['id' => 1, 'order_id' => 1, 'provider' => 'zarinpal', 'provider_ref' => 'DUP-AUTH', 'amount' => 500000, 'status' => 'verified', 'verified_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'order_id' => 1, 'provider' => 'zarinpal', 'provider_ref' => 'DUP-AUTH', 'amount' => 500000, 'status' => 'verified', 'verified_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->migrate('2026_12_29_000001_payment_settlement_and_refunds.php');

        $first = $db->table('payments')->where('id', 1)->first();
        $second = $db->table('payments')->where('id', 2)->first();
        $this->assertSame('verified', $first->status);
        $this->assertSame('DUP-AUTH', $first->provider_ref);
        $this->assertSame('duplicate', $second->status);
        $this->assertSame('DUP-AUTH#dup-2', $second->provider_ref);
        $this->assertTrue(Schema::connection('legacy')->hasTable('refund_items'));
        $this->assertTrue(Schema::connection('legacy')->hasColumn('payments', 'ref_id'));
        $this->assertTrue(Schema::connection('legacy')->hasColumn('orders', 'idempotency_fingerprint'));

        try {
            $db->table('payments')->insert([
                'order_id' => 1, 'provider' => 'zarinpal', 'provider_ref' => 'DUP-AUTH', 'amount' => 500000, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->fail('Expected unique provider reference constraint.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        $this->artisan('migrate:rollback', ['--database' => 'legacy', '--step' => 1, '--force' => true])->assertSuccessful();
        $this->assertFalse(Schema::connection('legacy')->hasTable('refund_items'));
        $this->assertFalse(Schema::connection('legacy')->hasColumn('payments', 'ref_id'));
        $this->assertFalse(Schema::connection('legacy')->hasColumn('orders', 'idempotency_fingerprint'));

        // Reapply after rollback works.
        $this->migrate('2026_12_29_000001_payment_settlement_and_refunds.php');
        $this->assertTrue(Schema::connection('legacy')->hasTable('refund_items'));
    }
}
