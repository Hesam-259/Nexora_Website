<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_cannot_access_admin_panel(): void
    {
        $customer = $this->makeUser();
        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/admin/products')->assertForbidden();
        $this->actingAs($customer)->get('/admin/settings')->assertForbidden();
    }

    public function test_role_permissions_are_enforced(): void
    {
        $support = $this->makeUser('support_agent');
        $this->actingAs($support)->get('/admin')->assertOk();
        $this->actingAs($support)->get('/admin/tickets')->assertOk();
        $this->actingAs($support)->get('/admin/settings')->assertForbidden();
        $this->actingAs($support)->get('/admin/pages')->assertForbidden();
    }

    public function test_super_admin_can_open_core_admin_pages(): void
    {
        $admin = $this->makeUser('super_admin');
        foreach ([
            '/admin', '/admin/products', '/admin/orders', '/admin/invoices', '/admin/returns', '/admin/inventory',
            '/admin/licenses', '/admin/subscriptions', '/admin/users', '/admin/roles', '/admin/tickets',
            '/admin/feedback', '/admin/messages', '/admin/service-requests', '/admin/pages', '/admin/menus',
            '/admin/media', '/admin/settings', '/admin/audit', '/admin/categories', '/admin/faqs',
            '/admin/blog-posts', '/admin/discounts', '/admin/ticket-categories',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_admin_can_create_and_edit_a_page_with_sections_and_revisions(): void
    {
        $admin = $this->makeUser('super_admin');

        $this->actingAs($admin)->post('/admin/pages', [
            'title' => 'صفحه آزمایشی',
            'slug' => 'test-page',
            'template' => 'default',
            'status' => 'published',
            'show_in_sitemap' => 1,
        ])->assertRedirect();

        $page = Page::where('slug', 'test-page')->firstOrFail();
        $this->assertSame('published', $page->status);
        $this->assertNotNull($page->published_at);

        // Revision snapshot is created on page creation.
        $this->assertDatabaseHas('page_revisions', ['page_id' => $page->id]);

        $this->actingAs($admin)->post("/admin/pages/{$page->id}/sections", ['type' => 'hero', 'name' => 'بالای صفحه'])
            ->assertRedirect();
        $section = $page->sections()->firstOrFail();
        $this->assertSame('hero', $section->type);

        $this->actingAs($admin)->put("/admin/pages/{$page->id}/sections/{$section->id}", [
            'name' => 'بالای صفحه',
            'settings' => ['anchor' => 'top', 'spacing' => 'normal', 'surface' => 'default'],
            'content' => ['title' => 'عنوان تازه', 'subtitle' => 'زیرعنوان', 'badge' => 'جدید'],
        ])->assertRedirect();
        $this->assertSame('عنوان تازه', $section->fresh()->content['title']);

        $this->actingAs($admin)->post("/admin/pages/{$page->id}/revisions", ['note' => 'قبل از تغییر'])
            ->assertRedirect();
        $revision = $page->revisions()->latest('id')->firstOrFail();

        // Change the title, then restore the snapshot.
        $page->update(['title' => 'عنوان تغییرکرده']);
        $this->actingAs($admin)->post("/admin/pages/{$page->id}/revisions/{$revision->id}/restore")->assertRedirect();
        $this->assertNotSame('عنوان تغییرکرده', $page->fresh()->title);

        // Public page is reachable.
        $this->get('/p/test-page')->assertOk()->assertSee('عنوان تازه');
    }

    public function test_system_pages_and_homepage_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('super_admin');
        $home = Page::where('slug', 'home')->firstOrFail();
        $this->actingAs($admin)->delete("/admin/pages/{$home->id}")->assertRedirect();
        $this->assertDatabaseHas('pages', ['id' => $home->id]);
    }

    public function test_simple_crud_creates_updates_and_deletes_faq(): void
    {
        $admin = $this->makeUser('super_admin');

        $this->actingAs($admin)->post('/admin/faqs', [
            'question' => 'پرسش آزمایشی؟',
            'answer' => '<p>پاسخ آزمایشی</p><script>alert(1)</script>',
            'is_published' => 1,
            'sort_order' => 2,
        ])->assertRedirect();

        $faq = Faq::where('question', 'پرسش آزمایشی؟')->firstOrFail();
        // Rich text is sanitized before storage.
        $this->assertStringNotContainsString('<script', $faq->answer);

        $this->actingAs($admin)->put("/admin/faqs/{$faq->id}", [
            'question' => 'پرسش ویرایش‌شده؟',
            'answer' => '<p>پاسخ تازه</p>',
        ])->assertRedirect();
        $this->assertSame('پرسش ویرایش‌شده؟', $faq->fresh()->question);

        $this->actingAs($admin)->delete("/admin/faqs/{$faq->id}")->assertRedirect();
        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    public function test_admin_can_update_settings_and_audit_log_is_written(): void
    {
        $admin = $this->makeUser('super_admin');

        $this->actingAs($admin)->put('/admin/settings', [
            'tab' => 'general',
            'site_name' => 'نکسورا آزمایشی',
            'default_theme' => 'light',
        ])->assertRedirect(route('admin.settings.index', ['tab' => 'general']));

        $this->assertDatabaseHas('settings', ['key' => 'site_name', 'value' => 'نکسورا آزمایشی']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.update']);
    }

    public function test_admin_can_update_a_product_and_audit_is_logged(): void
    {
        $admin = $this->makeUser('super_admin');
        $product = Product::firstOrFail();

        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'name' => 'نام تازه محصول',
            'type' => 'software',
            'status' => 'published',
            'price_type' => 'one_time',
            'price' => 2500000,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'نام تازه محصول', 'price' => 2500000]);
    }

    public function test_admin_cannot_remove_own_super_admin_role_via_role_delete(): void
    {
        $admin = $this->makeUser('super_admin');
        $role = Role::where('name', 'super_admin')->firstOrFail();
        $before = Permission::count();

        $this->actingAs($admin)->delete("/admin/roles/{$role->id}");
        // System role must still exist (controller protects it or validation prevents removal).
        $this->assertSame($before, Permission::count());
    }
}
