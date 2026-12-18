<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['admin.access', 'ورود به پنل مدیریت', 'general'],
            ['dashboard.view', 'مشاهده داشبورد', 'general'],
            ['products.view', 'مشاهده محصولات', 'catalog'],
            ['products.manage', 'مدیریت محصولات', 'catalog'],
            ['orders.view', 'مشاهده سفارش‌ها', 'sales'],
            ['orders.manage', 'مدیریت سفارش‌ها', 'sales'],
            ['discounts.manage', 'مدیریت تخفیف‌ها', 'sales'],
            ['inventory.manage', 'مدیریت انبار', 'catalog'],
            ['licenses.manage', 'مدیریت لایسنس‌ها', 'sales'],
            ['subscriptions.manage', 'مدیریت اشتراک‌ها', 'sales'],
            ['users.view', 'مشاهده کاربران', 'users'],
            ['users.manage', 'مدیریت کاربران', 'users'],
            ['roles.manage', 'مدیریت نقش‌ها و دسترسی‌ها', 'users'],
            ['tickets.view', 'مشاهده تیکت‌ها', 'support'],
            ['tickets.manage', 'مدیریت تیکت‌ها', 'support'],
            ['feedback.manage', 'مدیریت بازخوردها', 'support'],
            ['messages.manage', 'مدیریت پیام‌های تماس', 'support'],
            ['services.view', 'مشاهده درخواست‌های خدمات', 'support'],
            ['services.manage', 'مدیریت درخواست‌های خدمات', 'support'],
            ['content.manage', 'مدیریت محتوای سایت', 'content'],
            ['settings.manage', 'مدیریت تنظیمات', 'system'],
            ['audit.view', 'مشاهده گزارش فعالیت‌ها', 'system'],
        ];
        $ids = [];
        foreach ($permissions as [$name, $title, $group]) {
            $ids[$name] = Permission::updateOrCreate(['name' => $name], ['title' => $title, 'group' => $group])->id;
        }

        $roles = [
            'super_admin' => ['مدیر ارشد', 'دسترسی کامل به همه بخش‌ها', array_keys($ids)],
            'administrator' => ['مدیر', 'مدیریت کامل به‌جز نقش‌ها و گزارش فعالیت‌ها', ['admin.access', 'dashboard.view', 'products.view', 'products.manage', 'orders.view', 'orders.manage', 'discounts.manage', 'inventory.manage', 'licenses.manage', 'subscriptions.manage', 'users.view', 'users.manage', 'tickets.view', 'tickets.manage', 'feedback.manage', 'messages.manage', 'services.view', 'services.manage', 'content.manage', 'settings.manage']],
            'content_manager' => ['مدیر محتوا', 'مدیریت صفحات، وبلاگ، پرسش‌ها، منوها و رسانه‌ها', ['admin.access', 'dashboard.view', 'content.manage']],
            'sales_manager' => ['مدیر فروش', 'مدیریت محصولات، سفارش‌ها، لایسنس‌ها و تخفیف‌ها', ['admin.access', 'dashboard.view', 'products.view', 'products.manage', 'orders.view', 'orders.manage', 'discounts.manage', 'licenses.manage', 'subscriptions.manage', 'users.view']],
            'support_agent' => ['کارشناس پشتیبانی', 'پاسخ به تیکت‌ها، بازخوردها، پیام‌ها و درخواست‌های خدمات', ['admin.access', 'dashboard.view', 'tickets.view', 'tickets.manage', 'feedback.manage', 'messages.manage', 'services.view', 'services.manage', 'users.view']],
            'product_manager' => ['مدیر محصول', 'مدیریت محصولات، دسته‌بندی‌ها و موجودی', ['admin.access', 'dashboard.view', 'products.view', 'products.manage', 'inventory.manage']],
            'inventory_manager' => ['مدیر انبار', 'مدیریت موجودی، ارسال‌ها و بازگشت کالا', ['admin.access', 'dashboard.view', 'products.view', 'inventory.manage', 'orders.view']],
        ];
        foreach ($roles as $name => [$title, $description, $perms]) {
            $role = Role::updateOrCreate(['name' => $name], ['title' => $title, 'description' => $description, 'is_system' => true]);
            $role->permissions()->sync(array_map(fn ($p) => $ids[$p], array_intersect($perms, array_keys($ids))));
        }
    }
}
