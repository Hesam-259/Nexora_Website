<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $header = Menu::firstOrCreate(['location' => 'header'], ['name' => 'منوی اصلی (هدر)']);
        if ($header->items()->count() === 0) {
            $items = [
                ['title' => 'خانه', 'route_name' => 'home', 'sort_order' => 1],
                ['title' => 'محصولات', 'route_name' => 'products.index', 'sort_order' => 2],
                ['title' => 'خدمات', 'route_name' => 'services', 'sort_order' => 3],
                ['title' => 'خدمات حضوری', 'route_name' => 'service-requests.create', 'sort_order' => 4],
                ['title' => 'وبلاگ', 'route_name' => 'blog.index', 'sort_order' => 5],
                ['title' => 'پشتیبانی', 'route_name' => 'support.index', 'sort_order' => 6],
                ['title' => 'تماس با ما', 'route_name' => 'contact', 'sort_order' => 7],
            ];
            foreach ($items as $item) {
                MenuItem::create($item + ['menu_id' => $header->id, 'target' => '_self', 'is_visible' => true]);
            }
        }

        $footer1 = Menu::firstOrCreate(['location' => 'footer_1'], ['name' => 'فوتر — محصولات']);
        if ($footer1->items()->count() === 0) {
            foreach ([
                ['title' => 'همه محصولات', 'route_name' => 'products.index', 'sort_order' => 1],
                ['title' => 'Nexora Attend', 'url' => '/products/nexora-attend', 'sort_order' => 2],
                ['title' => 'Nexora Pen', 'url' => '/products/nexora-pen', 'sort_order' => 3],
                ['title' => 'Nexora Ideas', 'url' => '/products/nexora-ideas', 'sort_order' => 4],
                ['title' => 'Nexora AutoSave', 'url' => '/products/nexora-autosave', 'sort_order' => 5],
            ] as $item) {
                MenuItem::create($item + ['menu_id' => $footer1->id, 'target' => '_self', 'is_visible' => true]);
            }
        }

        $footer2 = Menu::firstOrCreate(['location' => 'footer_2'], ['name' => 'فوتر — پشتیبانی و اطلاعات']);
        if ($footer2->items()->count() === 0) {
            foreach ([
                ['title' => 'مرکز پشتیبانی', 'route_name' => 'support.index', 'sort_order' => 1],
                ['title' => 'پرسش‌های متداول', 'route_name' => 'faq', 'sort_order' => 2],
                ['title' => 'ثبت بازخورد', 'route_name' => 'feedback.create', 'sort_order' => 3],
                ['title' => 'پیگیری درخواست', 'route_name' => 'track.index', 'sort_order' => 4],
                ['title' => 'درباره ما', 'route_name' => 'about', 'sort_order' => 5],
                ['title' => 'حریم خصوصی', 'url' => '/p/privacy', 'sort_order' => 6],
                ['title' => 'قوانین و شرایط', 'url' => '/p/terms', 'sort_order' => 7],
                ['title' => 'ارسال و بازگشت کالا', 'url' => '/p/shipping-returns', 'sort_order' => 8],
            ] as $item) {
                MenuItem::create($item + ['menu_id' => $footer2->id, 'target' => '_self', 'is_visible' => true]);
            }
        }
    }
}
