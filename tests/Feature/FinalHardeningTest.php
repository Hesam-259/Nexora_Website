<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\InventoryMovement;
use App\Models\License;
use App\Models\Media;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVersion;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\InventoryService;
use App\Services\LicenseService;
use App\Services\MediaService;
use App\Services\OrderService;
use App\Services\RefundService;
use App\Services\TotpService;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config([
            'nexora.shipping.flat_rate' => 0,
            'nexora.shipping.free_shipping_enabled' => true,
        ]);
    }

    private function paidOrder(User $user, array $lines, array $attributes = []): Order
    {
        foreach ($lines as $line) {
            $this->actingAs($user)->post(route('cart.add', $line['product']), [
                'quantity' => $line['quantity'] ?? 1,
            ])->assertRedirect();
        }
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار آزمایشی',
            'billing_phone' => '09120000000',
            'billing_email' => $user->email,
            'recipient_name' => 'گیرنده',
            'shipping_phone' => '09120000000',
            'city' => 'یزد',
            'address' => 'نشانی آزمایشی',
        ])->assertRedirect();

        $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
        app(OrderService::class)->markPaid($order, 'bank_transfer', 'PAY-'.uniqid());

        return $order->fresh(['items.product']);
    }

    private function realUpload(string $name, string $content, ?string $clientMime = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'nx');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, $clientMime ?? 'application/octet-stream', null, true);
    }

    private function makeRelease(ProductVersion $version): void
    {
        $disk = Storage::disk(config('nexora.releases.disk', 'local'));
        if ($version->file_path) {
            $disk->put($version->file_path, 'binary-release-content');
        }
    }

    public function test_partial_refund_keeps_fulfillment_and_allows_shipping_and_return_request(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 200000, 'type' => 'hardware', 'track_stock' => false]);
        $order = $this->paidOrder($user, [['product' => $product]]);
        $item = $order->items->firstOrFail();
        $this->assertSame('processing', $order->status);

        app(RefundService::class)->completeRefund($order, 50000, 'PARTIAL-SHIP-1', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 50000],
        ]);
        $order->refresh();
        $this->assertSame('partially_refunded', $order->payment_status);
        $this->assertSame('processing', $order->status);

        // Remaining items can still be shipped after a partial refund.
        $this->actingAs($admin)->post(route('admin.orders.shipments.store', $order), ['status' => 'shipped'])
            ->assertSessionHas('success');
        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame(1, $order->shipments()->count());

        // Customer can open a return request while paid (partially refunded).
        $this->actingAs($user)->post(route('dashboard.orders.return', $order), [
            'reason' => 'درخواست بازگشت کالای باقی‌مانده پس از بازپرداخت جزئی',
        ])->assertSessionHas('success');
        $this->assertSame(1, $order->returnRequests()->count());

        // Admin can move the shipment to delivered while still partially refunded.
        $this->actingAs($admin)->put(route('admin.orders.status', $order), ['status' => 'delivered'])
            ->assertSessionHas('success');
        $this->assertSame('delivered', $order->fresh()->status);
    }

    public function test_multiple_partial_refunds_then_full_refund_to_terminal_state_and_over_refund_guard(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000, 'type' => 'hardware', 'track_stock' => false]);
        $order = $this->paidOrder($user, [['product' => $product, 'quantity' => 3]]);
        $item = $order->items->firstOrFail();
        $service = app(RefundService::class);

        $service->completeRefund($order, 100000, 'MULTI-1', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 100000],
        ]);
        $service->completeRefund($order->fresh(), 100000, 'MULTI-2', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 100000],
        ]);
        $order->refresh();
        $this->assertSame('partially_refunded', $order->payment_status);
        $this->assertSame('processing', $order->status);

        // Remaining unit is fully refunded -> order enters terminal refunded state.
        $service->completeRefund($order, 100000, 'MULTI-3', $admin->id, null, null, null, [
            ['order_item_id' => $item->id, 'quantity' => 1, 'amount' => 100000],
        ]);
        $order->refresh();
        $this->assertSame('refunded', $order->payment_status);
        $this->assertSame('refunded', $order->status);
        $this->assertSame(300000, (int) Refund::where('order_id', $order->id)->sum('amount'));

        // No further refund or shipment is possible on a fully refunded order.
        try {
            $service->completeRefund($order, 1000, 'MULTI-4', $admin->id);
            $this->fail('Expected refund on fully refunded order to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('بازپرداخت', $e->getMessage());
        }
        $this->actingAs($admin)->post(route('admin.orders.shipments.store', $order), ['status' => 'shipped'])
            ->assertSessionHas('error');
        $this->assertSame(0, $order->shipments()->count());
    }

    public function test_return_state_machine_rejects_invalid_transitions_and_restocks_once_on_received(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 150000, 'type' => 'hardware', 'track_stock' => true, 'stock_quantity' => 5]);
        $order = $this->paidOrder($user, [['product' => $product, 'quantity' => 2]]);
        $this->assertSame(3, (int) $product->fresh()->stock_quantity);
        $item = $order->items->firstOrFail();
        $return = ReturnRequest::create([
            'order_id' => $order->id, 'user_id' => $user->id, 'reason' => 'کالای مرجوعی آزمایشی', 'status' => 'requested',
        ]);
        $service = app(RefundService::class);

        // Requested -> refunded and requested -> received are not allowed.
        foreach (['refunded', 'received'] as $target) {
            try {
                $service->updateReturnStatus($return, $target, null, $admin->id, 300000, 'RET-RF-X', [], true);
                $this->fail('Expected invalid transition from requested to '.$target);
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('مجاز نیست', $e->getMessage());
            }
        }
        $this->assertSame(0, InventoryMovement::where('type', 'in')->count());

        $service->updateReturnStatus($return, 'approved', 'تأیید شد', $admin->id);
        $this->assertSame(0, InventoryMovement::where('type', 'in')->count());

        // Restock only after explicit received + restock confirmation.
        $service->updateReturnStatus($return->fresh(), 'received', 'کالا سالم دریافت شد', $admin->id, null, null, [], true);
        $this->assertSame(5, (int) $product->fresh()->stock_quantity);
        $this->assertSame('received', $return->fresh()->status);
        $this->assertNotNull($return->fresh()->restocked_at);
        $this->assertSame(1, InventoryMovement::where('reference', 'RETURN-'.$return->id.'-ITEM-'.$item->id)->where('type', 'in')->count());

        // Repeating the same status (note update) or retrying restock never double-restocks.
        $service->updateReturnStatus($return->fresh(), 'received', 'یادداشت', $admin->id, null, null, [], true);
        app(InventoryService::class)->restockOrderItem($item, 2, 'RETURN-'.$return->id.'-ITEM-'.$item->id, $admin->id);
        $this->assertSame(5, (int) $product->fresh()->stock_quantity);

        // Received -> rejected is invalid.
        try {
            $service->updateReturnStatus($return->fresh(), 'rejected', null, $admin->id);
            $this->fail('Expected received -> rejected to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('مجاز نیست', $e->getMessage());
        }

        $service->updateReturnStatus($return->fresh(), 'refunded', null, $admin->id, 300000, 'RET-RF-1');
        $this->assertSame('refunded', $return->fresh()->status);
        $this->assertSame('refunded', $order->fresh()->payment_status);

        // Refunded -> rejected / repeated refund are invalid.
        foreach (['rejected', 'refunded'] as $target) {
            try {
                $service->updateReturnStatus($return->fresh(), $target, null, $admin->id, 1, 'RET-RF-2');
                $this->fail('Expected refunded -> '.$target.' to be rejected.');
            } catch (\RuntimeException $e) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_refund_reference_is_unique_per_provider_across_orders(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 100000, 'track_stock' => false]);
        $first = $this->paidOrder($user, [['product' => $product]]);
        $second = $this->paidOrder($user, [['product' => $product]]);
        $service = app(RefundService::class);

        $service->completeRefund($first, 100000, 'SHARED-RF-REF', $admin->id);

        try {
            $service->completeRefund($second, 100000, 'SHARED-RF-REF', $admin->id);
            $this->fail('Expected reused refund reference across orders to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('مرجع', $e->getMessage());
        }
        $this->assertSame('paid', $second->fresh()->payment_status);

        // Different provider namespace may use its own reference sequence.
        $service->completeRefund($second, 100000, 'SHARED-RF-REF', $admin->id, null, null, null, [], 'bank');
        $this->assertSame('refunded', $second->fresh()->payment_status);
        $this->assertSame(2, Refund::where('reference', 'SHARED-RF-REF')->count());
    }

    public function test_duplicate_charge_resolution_workflow_and_reconciliation_loop(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 200000]);
        $order = $this->paidOrder($user, [['product' => $product]]);

        // A verified pending settlement on an already paid order becomes duplicate_charge.
        $duplicate = Payment::create([
            'order_id' => $order->id, 'provider' => 'zarinpal', 'provider_ref' => 'DUP-AUTH-1',
            'amount' => 200000, 'status' => 'verified_pending_settlement',
        ]);
        try {
            app(OrderService::class)->settleVerifiedPayment($order, $duplicate->id, 'DUP-REF-1');
            $this->fail('Expected duplicate settlement review error.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('بررسی', $e->getMessage());
        }
        $duplicate->refresh();
        $this->assertSame('duplicate_charge', $duplicate->status);
        $this->assertSame('duplicate_payment_for_paid_order', $duplicate->settlement_error);

        // Reconciliation no longer retries the duplicate in a loop.
        $result = app(OrderService::class)->reconcileVerifiedPayments();
        $this->assertSame(0, $result['settled']);
        $this->assertSame(0, $result['needs_review']);
        $this->assertSame('duplicate_charge', $duplicate->fresh()->status);

        // Dismiss requires an administrator note.
        $this->actingAs($admin)->post(route('admin.orders.duplicate.resolve', [$order, $duplicate]), [
            'action' => 'dismissed',
        ])->assertSessionHasErrors('note');

        $this->actingAs($admin)->post(route('admin.orders.duplicate.resolve', [$order, $duplicate]), [
            'action' => 'refunded', 'reference' => 'DUP-RFUND-REF',
        ])->assertSessionHas('success');
        $duplicate->refresh();
        $this->assertSame('refunded', $duplicate->status);
        $refund = Refund::where('payment_id', $duplicate->id)->firstOrFail();
        $this->assertSame(200000, (int) $refund->amount);
        $this->assertSame('zarinpal', $refund->provider);
        $this->assertSame('paid', $order->fresh()->payment_status);
        // The duplicate refund is linked to the duplicate payment, not an order-level refund.
        $this->assertSame(0, Refund::where('order_id', $order->id)->whereNull('payment_id')->count());

        // Dismissing another duplicate closes the review without recording a refund.
        $second = Payment::create([
            'order_id' => $order->id, 'provider' => 'zarinpal', 'provider_ref' => 'DUP-AUTH-2',
            'amount' => 200000, 'status' => 'duplicate_charge', 'settlement_error' => 'duplicate_payment_for_paid_order',
        ]);
        $this->actingAs($admin)->post(route('admin.orders.duplicate.resolve', [$order, $second]), [
            'action' => 'dismissed', 'note' => 'مشتری کارت را برگشت زد و پول دریافت شد',
        ])->assertSessionHas('success');
        $second->refresh();
        $this->assertSame('duplicate', $second->status);
        $this->assertSame('duplicate_charge_dismissed', $second->settlement_error);
        $this->assertSame('dismissed', $second->payload['admin_resolution']['action']);
    }

    public function test_totp_replay_is_rejected_for_disable_and_consumed_atomically(): void
    {
        $admin = $this->makeUser('super_admin');
        $totp = app(TotpService::class);
        $this->actingAs($admin)->post(route('admin.security.start'))->assertRedirect();
        $admin->refresh();
        $enrollCode = $totp->currentCode($admin->two_factor_secret);
        $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => $enrollCode])
            ->assertRedirect(route('admin.security.show'));
        $admin->refresh();
        $this->assertTrue($admin->two_factor_enabled);

        // The enrollment code was consumed and cannot be reused to disable 2FA.
        $this->actingAs($admin)->post(route('admin.security.disable'), [
            'password' => 'password', 'code' => $enrollCode,
        ])->assertSessionHasErrors('code');
        $this->assertTrue($admin->fresh()->two_factor_enabled);

        // A fresh timestep succeeds and is recorded as consumed.
        $nextCode = $totp->currentCode($admin->two_factor_secret, time() + 30);
        $timestep = $totp->verify((string) $admin->fresh()->two_factor_secret, $nextCode);
        $this->actingAs($admin)->post(route('admin.security.disable'), [
            'password' => 'password', 'code' => $nextCode,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($admin->fresh()->two_factor_enabled);
        $this->assertNotFalse($timestep);

        // Two simultaneous requests with the same timestep: only one consumption wins.
        $admin2 = $this->makeUser('super_admin');
        $timestep2 = intdiv(time(), 30) + 20;
        $service = app(TwoFactorService::class);
        $first = $service->consumeTotp($admin2, $timestep2);
        $second = $service->consumeTotp($admin2->fresh(), $timestep2);
        $this->assertTrue($first);
        $this->assertFalse($second);
    }

    public function test_subscription_and_license_states_stay_consistent_with_idempotent_renewal(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $product = $this->makeProduct(['price_type' => 'subscription', 'billing_interval' => 'monthly', 'price' => 100000]);
        $license = License::create([
            'product_id' => $product->id, 'user_id' => $user->id,
            'license_key' => 'NXR-SUB-SYNC-0001', 'status' => 'active', 'type' => 'subscription',
            'expires_at' => now()->addDays(10), 'max_activations' => 1,
        ]);
        $subscription = Subscription::create([
            'user_id' => $user->id, 'product_id' => $product->id, 'license_id' => $license->id,
            'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(10),
            'price' => 100000, 'billing_interval' => 'monthly',
        ]);
        $licenses = app(LicenseService::class);

        // Pending subscription must not leave an active entitlement.
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), ['status' => 'pending'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('suspended', $license->fresh()->status);
        $this->assertFalse($licenses->validate($license->license_key)['valid']);

        // Reactivating with a future end date restores the license.
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), ['status' => 'active'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('active', $license->fresh()->status);

        // Active with a past end date must not become active without renewal.
        $subscription->update(['status' => 'expired', 'ends_at' => now()->subDay()]);
        $license->update(['status' => 'expired', 'expires_at' => now()->subDay()]);
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), ['status' => 'active'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('expired', $subscription->fresh()->status);

        // Renewal from an expired date starts from now and syncs the license.
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), [
            'status' => 'active', 'renew_days' => 30, 'renewal_key' => 'RENEW-KEY-1',
        ])->assertRedirect()->assertSessionHas('success');
        $subscription->refresh();
        $license->refresh();
        $this->assertSame('active', $subscription->status);
        $this->assertTrue($subscription->ends_at->isFuture());
        $this->assertTrue($subscription->ends_at->equalTo($license->expires_at));
        $this->assertTrue($licenses->validate($license->license_key)['valid']);
        $endsAfterFirst = $subscription->ends_at->getTimestamp();

        // Same renewal_key submitted again does not double-extend.
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), [
            'status' => 'active', 'renew_days' => 30, 'renewal_key' => 'RENEW-KEY-1',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame($endsAfterFirst, $subscription->fresh()->ends_at->getTimestamp());

        // A new renewal key extends from the existing future end date.
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), [
            'status' => 'active', 'renew_days' => 30, 'renewal_key' => 'RENEW-KEY-2',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertGreaterThan($endsAfterFirst, $subscription->fresh()->ends_at->getTimestamp());

        // Cancellation revokes the license; a cancelled subscription cannot be renewed.
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), ['status' => 'cancelled'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('revoked', $license->fresh()->status);
        $this->actingAs($admin)->put(route('admin.subscriptions.update', $subscription), [
            'status' => 'active', 'renew_days' => 30, 'renewal_key' => 'RENEW-KEY-3',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame('revoked', $license->fresh()->status);
        try {
            $licenses->renew($license->fresh(), 30);
            $this->fail('Expected revoked license renewal to be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('لغوشده', $e->getMessage());
        }
    }

    public function test_download_rules_exclude_free_physical_products_future_and_fileless_releases(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();

        $freePhysical = $this->makeProduct(['name' => 'سخت‌افزار رایگان', 'type' => 'hardware', 'price_type' => 'free', 'price' => 0]);
        $physicalVersion = $freePhysical->versions()->create([
            'version' => '1.0.0', 'channel' => 'stable', 'file_path' => 'releases/hw.zip',
            'file_name' => 'hw.zip', 'file_size' => 10, 'is_latest' => true, 'released_at' => now(),
        ]);
        $this->makeRelease($physicalVersion);
        $this->actingAs($user)->get(route('dashboard.downloads.download', $physicalVersion))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.downloads'))->assertOk()->assertDontSee('سخت‌افزار رایگان');

        $freeDigital = $this->makeProduct(['name' => 'نرم‌افزار رایگان', 'type' => 'software', 'price_type' => 'free', 'price' => 0]);
        $future = $freeDigital->versions()->create([
            'version' => '9.0.0', 'channel' => 'stable', 'file_path' => 'releases/future.zip',
            'file_name' => 'future.zip', 'file_size' => 10, 'is_latest' => true, 'released_at' => now()->addDay(),
        ]);
        $this->makeRelease($future);
        $fileless = $freeDigital->versions()->create([
            'version' => '8.0.0', 'channel' => 'stable', 'file_path' => null,
            'file_name' => null, 'file_size' => 0, 'is_latest' => false, 'released_at' => now()->subDay(),
        ]);
        $valid = $freeDigital->versions()->create([
            'version' => '1.0.0', 'channel' => 'stable', 'file_path' => 'releases/free.zip',
            'file_name' => 'free.zip', 'file_size' => 10, 'is_latest' => false, 'released_at' => now()->subDay(),
        ]);
        $this->makeRelease($valid);

        $this->actingAs($user)->get(route('dashboard.downloads.download', $future))->assertNotFound();
        $this->actingAs($user)->get(route('dashboard.downloads.download', $fileless))->assertNotFound();
        $listing = $this->actingAs($user)->get(route('dashboard.downloads'))->assertOk();
        $listing->assertSee('نرم‌افزار رایگان');
        $listing->assertDontSee('9.0.0');
        $listing->assertDontSee('8.0.0');
        $listing->assertSee('1.0.0');
        $this->actingAs($user)->get(route('dashboard.downloads.download', $valid))->assertOk();
    }

    public function test_latest_version_api_enforces_channel_dates_files_and_does_not_echo_license_key(): void
    {
        Storage::fake('local');
        $product = $this->makeProduct(['slug' => 'channel-product']);
        $other = $this->makeProduct(['slug' => 'channel-product-2']);
        $license = License::create([
            'product_id' => $product->id, 'user_id' => $this->makeUser()->id,
            'license_key' => 'NXR-CHANNEL-API-0001', 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 1,
        ]);
        $user = $this->makeUser();
        $token = 'channel-token-'.uniqid();
        ApiToken::create([
            'user_id' => $user->id, 'name' => 'channel token',
            'token_hash' => hash('sha256', $token), 'abilities' => ['releases.read', 'licenses.validate'],
        ]);

        $stable = $product->versions()->create([
            'version' => '1.0.0', 'channel' => 'stable', 'file_path' => 'releases/stable.zip',
            'file_name' => 'stable.zip', 'file_size' => 10, 'is_latest' => true, 'released_at' => now()->subDay(),
        ]);
        $this->makeRelease($stable);
        $beta = $product->versions()->create([
            'version' => '2.0.0-beta', 'channel' => 'beta', 'file_path' => 'releases/beta.zip',
            'file_name' => 'beta.zip', 'file_size' => 10, 'is_latest' => true, 'released_at' => now(),
        ]);
        $this->makeRelease($beta);
        // These must never be selected for stable.
        $future = $product->versions()->create([
            'version' => '3.0.0', 'channel' => 'stable', 'file_path' => 'releases/future.zip',
            'file_name' => 'future.zip', 'file_size' => 10, 'is_latest' => true, 'released_at' => now()->addDay(),
        ]);
        $this->makeRelease($future);
        $deprecated = $product->versions()->create([
            'version' => '2.5.0', 'channel' => 'stable', 'file_path' => 'releases/old.zip',
            'file_name' => 'old.zip', 'file_size' => 10, 'is_latest' => true, 'is_deprecated' => true, 'released_at' => now()->subDay(),
        ]);
        $this->makeRelease($deprecated);
        $missingFile = $product->versions()->create([
            'version' => '2.4.0', 'channel' => 'stable', 'file_path' => 'releases/missing.zip',
            'file_name' => 'missing.zip', 'file_size' => 10, 'is_latest' => true, 'released_at' => now()->subDay(),
        ]);

        $this->withToken($token)->postJson('/api/v1/products/channel-product/latest-version', [
            'license_key' => $license->license_key,
        ])->assertOk()->assertJson(['ok' => true, 'version' => '1.0.0', 'channel' => 'stable']);

        $this->withToken($token)->postJson('/api/v1/products/channel-product/latest-version', [
            'license_key' => $license->license_key, 'channel' => 'beta',
        ])->assertOk()->assertJson(['ok' => true, 'version' => '2.0.0-beta', 'channel' => 'beta']);

        // A product without a beta release returns 404 for channel=beta (beta never falls back to stable).
        $otherLicense = License::create([
            'product_id' => $other->id, 'user_id' => $user->id,
            'license_key' => 'NXR-CHANNEL-API-0002', 'status' => 'active', 'type' => 'lifetime', 'max_activations' => 1,
        ]);
        $other->versions()->create([
            'version' => '1.0.0', 'channel' => 'stable', 'file_path' => 'releases/other.zip',
            'file_name' => 'other.zip', 'file_size' => 10, 'is_latest' => true, 'released_at' => now()->subDay(),
        ]);
        Storage::disk('local')->put('releases/other.zip', 'zip');
        $this->withToken($token)->postJson('/api/v1/products/channel-product-2/latest-version', [
            'license_key' => $otherLicense->license_key, 'channel' => 'beta',
        ])->assertNotFound();

        // Validation response does not echo the plaintext license key.
        $validate = $this->withToken($token)->postJson('/api/v1/licenses/validate', ['license_key' => $license->license_key])
            ->assertOk()->assertJson(['valid' => true]);
        $this->assertArrayNotHasKey('key', $validate->json('license'));
        $this->assertNotSame($license->license_key, json_encode($validate->json()));
        $this->assertNotNull($missingFile);
    }

    public function test_release_upload_rejects_spoofed_mime_and_channel_latest_is_scoped(): void
    {
        Storage::fake('local');
        $admin = $this->makeUser('super_admin');
        $product = $this->makeProduct(['slug' => 'upload-product']);

        $spoofed = $this->realUpload('evil.zip', 'this is plain text, not a zip archive', 'application/zip');
        $this->actingAs($admin)->post(route('admin.products.versions.store', $product), [
            'version' => '1.0.0', 'channel' => 'stable', 'file' => $spoofed,
        ])->assertSessionHasErrors('file');
        $this->assertSame(0, $product->versions()->count());

        // Per-channel latest flags do not overwrite each other.
        $stable = $product->versions()->create([
            'version' => '1.0.0', 'channel' => 'stable', 'file_path' => 'releases/s.zip', 'is_latest' => true, 'released_at' => now(),
        ]);
        $beta = $product->versions()->create([
            'version' => '2.0.0-beta', 'channel' => 'beta', 'file_path' => 'releases/b.zip', 'is_latest' => false, 'released_at' => now(),
        ]);
        $this->actingAs($admin)->put(route('admin.products.versions.update', [$product, $beta]), [
            'channel' => 'beta', 'is_latest' => '1',
        ])->assertSessionHas('success');
        $this->assertTrue((bool) $stable->fresh()->is_latest);
        $this->assertTrue((bool) $beta->fresh()->is_latest);
    }

    public function test_html_sanitizer_blocks_obfuscated_schemes_and_preserves_safe_markup(): void
    {
        $sanitizer = app(HtmlSanitizer::class);
        $payloads = [
            '<a href="java&#x09;script:alert(1)">x</a>',
            '<a href="java&#10;script:alert(1)">x</a>',
            '<a href="JaVaScRiPt:alert(1)">x</a>',
            '<a href="  javascript:alert(1)">x</a>',
            '<IMG SRC="jav&#x09;ascript:alert(1)">',
            '<img src="data:text/html;base64,PHNjcmlwdD4=" onerror="alert(1)">',
            '<a href="data:text/html,<script>alert(1)</script>">x</a>',
            '<p onclick="alert(1)">text</p>',
            '<scr<script>ipt>alert(1)</scr</script>ipt>',
            '<svg onload="alert(1)"><circle /></svg>',
        ];
        foreach ($payloads as $payload) {
            $clean = $sanitizer->clean($payload);
            $lower = strtolower($clean);
            $this->assertStringNotContainsString('javascript:', $lower, 'Payload leaked: '.$payload);
            $this->assertStringNotContainsString('data:text/html', $lower, 'Payload leaked: '.$payload);
            $this->assertStringNotContainsString('onerror', $lower);
            $this->assertStringNotContainsString('onclick', $lower);
            $this->assertStringNotContainsString('onload', $lower);
            $this->assertStringNotContainsString('<script', $lower);
        }

        $safe = $sanitizer->clean('<p><strong>متن</strong> <a href="https://example.com/a?b=1:2" target="_blank" rel="opener">لینک</a></p><img src="/storage/a.png" alt="تصویر">');
        $this->assertStringContainsString('<strong>متن</strong>', $safe);
        $this->assertStringContainsString('href="https://example.com/a?b=1:2"', $safe);
        $this->assertStringContainsString('rel="noopener noreferrer"', $safe);
        $this->assertStringContainsString('src="/storage/a.png"', $safe);
    }

    public function test_media_upload_rejects_spoofed_mime_and_cleans_up_orphan_files_on_db_failure(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('super_admin');

        $spoofed = $this->realUpload('fake.pdf', '<?php echo "not a pdf";', 'application/pdf');
        $this->actingAs($admin)->post(route('admin.media.store'), [
            'kind' => 'document', 'files' => [$spoofed],
        ])->assertSessionHas('error');
        $this->assertSame(0, Media::count());

        Media::creating(function () {
            throw new \RuntimeException('simulated media database failure');
        });
        try {
            $valid = $this->realUpload('notes.txt', 'plain text file', 'text/plain');
            app(MediaService::class)->storeUpload($valid, 'document');
            $this->fail('Expected simulated media failure.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('simulated media database failure', $e->getMessage());
        } finally {
            Media::flushEventListeners();
        }
        $this->assertSame([], Storage::disk('public')->allFiles('media'));
        $this->assertSame(0, Media::count());
    }

    public function test_ticket_assignment_is_limited_to_eligible_active_staff(): void
    {
        $admin = $this->makeUser('super_admin');
        $agent = $this->makeUser('support_agent');
        $customer = $this->makeUser();
        $inactiveStaff = $this->makeUser('support_agent', ['status' => 'suspended']);
        $ticket = Ticket::create([
            'ticket_number' => 'TK-TEST-0001', 'user_id' => $customer->id, 'subject' => 'تیکت آزمون',
            'priority' => 'normal', 'status' => 'open',
        ]);
        $payload = ['status' => 'open', 'priority' => 'normal'];

        $this->actingAs($admin)->put(route('admin.tickets.update', $ticket), $payload + ['assigned_to' => $customer->id])
            ->assertSessionHasErrors('assigned_to');
        $this->actingAs($admin)->put(route('admin.tickets.update', $ticket), $payload + ['assigned_to' => $inactiveStaff->id])
            ->assertSessionHasErrors('assigned_to');
        $this->assertNull($ticket->fresh()->assigned_to);

        $this->actingAs($admin)->put(route('admin.tickets.update', $ticket), $payload + ['assigned_to' => $agent->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($agent->id, $ticket->fresh()->assigned_to);

        // Removal of the assignee works.
        $this->actingAs($admin)->put(route('admin.tickets.update', $ticket), $payload + ['assigned_to' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_dashboard_reports_accurate_financial_metrics_for_partial_full_duplicate_and_empty_periods(): void
    {
        $admin = $this->makeUser('super_admin');
        $customer = $this->makeUser();
        $base = [
            'user_id' => $customer->id, 'status' => 'processing', 'payment_status' => 'paid',
            'discount_total' => 0, 'shipping_total' => 0,
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000',
            'requires_shipping' => false, 'paid_at' => now(),
        ];
        $partial = Order::create(array_merge($base, [
            'order_number' => 'NX-FIN-1', 'total' => 500000, 'subtotal' => 500000, 'payment_status' => 'partially_refunded',
        ]));
        $full = Order::create(array_merge($base, [
            'order_number' => 'NX-FIN-2', 'total' => 300000, 'subtotal' => 300000, 'payment_status' => 'refunded', 'status' => 'refunded',
        ]));
        Payment::create(['order_id' => $partial->id, 'provider' => 'manual', 'provider_ref' => 'FIN-PAY-1', 'amount' => 500000, 'status' => 'verified', 'verified_at' => now()]);
        Payment::create(['order_id' => $full->id, 'provider' => 'manual', 'provider_ref' => 'FIN-PAY-2', 'amount' => 300000, 'status' => 'refunded', 'verified_at' => now()]);
        Payment::create(['order_id' => $partial->id, 'provider' => 'zarinpal', 'provider_ref' => 'FIN-DUP-1', 'amount' => 500000, 'status' => 'duplicate_charge', 'settlement_error' => 'duplicate_payment_for_paid_order']);
        Payment::create(['order_id' => $partial->id, 'provider' => 'zarinpal', 'provider_ref' => 'FIN-PEND-1', 'amount' => 500000, 'status' => 'pending']);
        Payment::create(['order_id' => $partial->id, 'provider' => 'zarinpal', 'provider_ref' => 'FIN-FAIL-1', 'amount' => 500000, 'status' => 'failed']);
        Refund::create(['order_id' => $partial->id, 'user_id' => $customer->id, 'amount' => 100000, 'status' => 'completed', 'provider' => 'manual', 'reference' => 'FIN-RF-1', 'confirmed_at' => now()]);
        Refund::create(['order_id' => $full->id, 'user_id' => $customer->id, 'amount' => 300000, 'status' => 'completed', 'provider' => 'manual', 'reference' => 'FIN-RF-2', 'confirmed_at' => now()]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('stats', function ($stats) {
            return $stats['gross_revenue'] === 800000
                && $stats['refunds_total'] === 400000
                && $stats['net_revenue'] === 400000
                && $stats['paid_orders_count'] === 2
                && $stats['partial_refund_orders'] === 1
                && $stats['full_refund_orders'] === 1
                && $stats['duplicate_payments'] === 1
                && $stats['pending_payments'] === 1
                && $stats['failed_payments'] === 1;
        });

        // Empty reporting window reports zeros (no unpaid order counted as revenue).
        $this->actingAs($admin)->get(route('admin.dashboard', ['from' => now()->addDays(10)->toDateString(), 'to' => now()->addDays(11)->toDateString()]))
            ->assertOk()->assertViewHas('stats', fn ($stats) => $stats['gross_revenue'] === 0 && $stats['refunds_total'] === 0 && $stats['net_revenue'] === 0 && $stats['paid_orders_count'] === 0);
    }

    public function test_local_env_example_is_http_safe_and_optional_admin_2fa_policy_is_enforced(): void
    {
        $local = (string) file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('APP_ENV=local', $local);
        $this->assertStringContainsString('APP_DEBUG=true', $local);
        $this->assertStringContainsString('APP_URL=http://127.0.0.1:8000', $local);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=false', $local);

        $production = (string) file_get_contents(base_path('.env.production.example'));
        $this->assertStringContainsString('APP_ENV=production', $production);
        $this->assertStringContainsString('APP_DEBUG=false', $production);
        $this->assertStringContainsString('APP_URL=https://', $production);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $production);

        $admin = $this->makeUser('super_admin');
        config(['nexora.security.require_admin_2fa' => true]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.security.show'));
        $this->actingAs($admin)->get(route('admin.security.show'))->assertOk();

        $admin->forceFill([
            'two_factor_enabled' => true,
            'two_factor_secret' => app(TotpService::class)->generateSecret(),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_gateway_initiation_is_idempotent_and_reuses_active_attempt(): void
    {
        config([
            'nexora.payments.online_enabled' => true,
            'nexora.payments.gateways.zarinpal.enabled' => true,
            'nexora.payments.gateways.zarinpal.merchant_id' => 'test-merchant',
        ]);
        Http::fake([
            '*request.json' => Http::response(['data' => ['code' => 100, 'authority' => 'AUTH-IDEM-0001']], 200),
        ]);
        $user = $this->makeUser();
        $product = $this->makeProduct(['price' => 250000]);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect();
        $this->actingAs($user)->post(route('checkout.store'), [
            'billing_name' => 'خریدار', 'billing_phone' => '09120000000', 'billing_email' => $user->email,
        ])->assertRedirect();
        $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();

        $first = $this->actingAs($user)->post(route('checkout.pay', $order), ['gateway' => 'zarinpal']);
        $second = $this->actingAs($user)->post(route('checkout.pay', $order), ['gateway' => 'zarinpal']);
        $first->assertRedirect('https://sandbox.zarinpal.com/pg/StartPay/AUTH-IDEM-0001');
        $second->assertRedirect('https://sandbox.zarinpal.com/pg/StartPay/AUTH-IDEM-0001');
        $this->assertSame(1, Payment::where('order_id', $order->id)->where('provider', 'zarinpal')->where('status', 'pending')->count());
    }
}
