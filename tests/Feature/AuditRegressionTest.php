<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_default_timezone_is_asia_tehran(): void
    {
        $this->assertSame('Asia/Tehran', config('app.timezone'));
        $this->assertSame('Asia/Tehran', now()->timezoneName);
    }

    public function test_csp_uses_per_response_nonce_for_all_inline_and_vite_scripts(): void
    {
        $response = $this->get(route('home'))->assertOk();
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([^']+)' 'unsafe-eval'/", $csp);
        preg_match('/script-src([^;]+)/', $csp, $scriptSrc);
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptSrc[1]);

        preg_match("/script-src 'self' 'nonce-([^']+)'/", $csp, $m);
        $nonce = $m[1];
        $html = $response->getContent();
        $this->assertStringContainsString('nonce="'.$nonce.'"', $html);
        // Every inline/Vite script tag in the page must carry a nonce.
        preg_match_all('/<script\b[^>]*>/i', $html, $tags);
        $this->assertNotEmpty($tags[0]);
        foreach ($tags[0] as $tag) {
            $this->assertStringContainsString('nonce="'.$nonce.'"', $tag, 'Script tag without matching nonce: '.$tag);
        }
        // Legacy inline event handlers that CSP would block are gone from the layout.
        $this->assertDoesNotMatchRegularExpression('/\son(?:click|submit|change|load)=/i', $html);
    }

    public function test_admin_dashboard_only_exposes_data_allowed_by_permissions(): void
    {
        $customer = $this->makeUser();
        $product = $this->makeProduct(['name' => 'محصول داشبورد', 'price' => 1200000]);
        $order = Order::create([
            'order_number' => 'NX-DASH-SECRET-1',
            'user_id' => $customer->id,
            'status' => 'pending_payment',
            'payment_status' => 'unpaid',
            'subtotal' => 1200000,
            'discount_total' => 0,
            'shipping_total' => 0,
            'tax_total' => 0,
            'total' => 1200000,
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
        ]);
        AuditLog::create([
            'user_id' => $customer->id,
            'action' => 'secret.audit',
            'description' => 'محرمانه‌ترین گزارش حسابرسی',
            'created_at' => now(),
        ]);

        $support = $this->makeUser('support_agent');
        $this->actingAs($support)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee($order->order_number)
            ->assertDontSee('محرمانه‌ترین گزارش حسابرسی')
            ->assertDontSee(toman(1200000));

        $admin = $this->makeUser('administrator');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee('محرمانه‌ترین گزارش حسابرسی');

        $super = $this->makeUser('super_admin');
        $this->actingAs($super)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('محرمانه‌ترین گزارش حسابرسی');
        $this->assertNotNull($product);
    }

    public function test_api_token_store_rejects_wildcard_ability_and_accepts_declared_ability(): void
    {
        $admin = $this->makeUser('super_admin');
        $customer = $this->makeUser();

        $this->actingAs($admin)->post(route('admin.api-tokens.store'), [
            'name' => 'توکن نامعتبر',
            'user_id' => $customer->id,
            'abilities' => ['*'],
        ])->assertSessionHasErrors('abilities.0');
        $this->assertSame(0, ApiToken::where('name', 'توکن نامعتبر')->count());

        $ability = array_key_first(config('nexora.api.abilities'));
        $this->actingAs($admin)->post(route('admin.api-tokens.store'), [
            'name' => 'توکن معتبر',
            'user_id' => $customer->id,
            'abilities' => [$ability],
        ])->assertSessionHasNoErrors();
        $token = ApiToken::where('name', 'توکن معتبر')->firstOrFail();
        $this->assertSame([$ability], $token->abilities);
    }

    public function test_staff_cannot_deactivate_another_users_license_activation_via_customer_route(): void
    {
        $owner = $this->makeUser();
        $staff = $this->makeUser('super_admin');
        $product = $this->makeProduct();
        $license = License::create([
            'product_id' => $product->id, 'user_id' => $owner->id,
            'license_key' => 'NXR-OWNER-ACT-0001', 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 2,
        ]);
        $activation = $license->activations()->create([
            'device_id' => 'device-1', 'device_name' => 'رایانه', 'activated_at' => now(),
        ]);

        $this->actingAs($staff)->post(route('dashboard.licenses.deactivate', [$license, $activation->id]))
            ->assertForbidden();
        $this->assertNull($activation->fresh()->deactivated_at);

        $this->actingAs($owner)->post(route('dashboard.licenses.deactivate', [$license, $activation->id]))
            ->assertRedirect();
        $this->assertNotNull($activation->fresh()->deactivated_at);
    }

    public function test_admin_pages_do_not_render_blocked_inline_event_handlers(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk();
        $html = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/\son(?:click|submit|change|load)=/i', $html);
        $this->assertNotNull($user);
    }

    public function test_backup_archive_includes_private_storage_files(): void
    {
        $tmpDb = sys_get_temp_dir().'/nexora-audit-'.uniqid().'.sqlite';
        file_put_contents($tmpDb, str_repeat('sqlite-test-data-', 100));
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $tmpDb]);
        $privateDir = storage_path('app/private');
        if (! is_dir($privateDir)) {
            mkdir($privateDir, 0750, true);
        }
        $storedName = 'audit-backup-'.uniqid().'.txt';
        $storedPath = $privateDir.'/'.$storedName;
        file_put_contents($storedPath, 'private-storage-content');
        $dir = storage_path('app/backups');
        $before = glob($dir.'/nexora-backup-*.zip') ?: [];

        try {
            $this->artisan('nexora:backup --keep=2')->assertSuccessful();
            $after = glob($dir.'/nexora-backup-*.zip') ?: [];
            $new = array_values(array_diff($after, $before));
            $this->assertNotEmpty($new);
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($new[0]) === true);
            $this->assertNotFalse($zip->statName('database.sqlite'));
            $this->assertNotFalse($zip->statName('app/private/'.$storedName));
            $zip->close();
            @unlink($new[0]);
        } finally {
            @unlink($tmpDb);
            @unlink($storedPath);
        }
    }
}
