<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

/**
 * Initial catalog. All prices and texts are editable placeholders for the owner.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $software = ProductCategory::firstOrCreate(['slug' => 'software'], ['name' => 'نرم‌افزارهای کاربردی', 'description' => 'نرم‌افزارهای دسکتاپ و سازمانی Nexora', 'sort_order' => 1, 'is_active' => true]);
        $ai = ProductCategory::firstOrCreate(['slug' => 'ai-tools'], ['name' => 'ابزارهای هوش مصنوعی', 'description' => 'محصولاتی که از هوش مصنوعی محلی استفاده می‌کنند', 'sort_order' => 2, 'is_active' => true]);
        $hardware = ProductCategory::firstOrCreate(['slug' => 'hardware'], ['name' => 'سخت‌افزار', 'description' => 'محصولات سخت‌افزاری و ترکیبی', 'sort_order' => 3, 'is_active' => true]);

        $attend = Product::updateOrCreate(['slug' => 'nexora-attend'], [
            'category_id' => $software->id,
            'name' => 'Nexora Attend',
            'sku' => 'NXR-ATTEND',
            'type' => 'software',
            'tagline' => 'مدیریت هوشمند حضور و غیاب، بدون نیاز به دستگاه مجزا',
            'short_description' => 'نرم‌افزار حضور و غیاب برای مدرسه‌ها، شرکت‌ها، کافه‌ها، رستوران‌ها و فروشگاه‌ها — با پردازش محلی و قابلیت‌های هوش مصنوعی.',
            'description' => '<p>Nexora Attend یک نرم‌افزار مدیریت حضور و غیاب است که برای مدرسه‌ها، شرکت‌ها، اداره‌ها، کافه‌ها، رستوران‌ها، بوتیک‌ها و فروشگاه‌های خرد طراحی شده است. در مدل نصب نرم‌افزارمحور پیشنهادی، پردازش روی لپ‌تاپ یا رایانه سازمان انجام می‌شود و برای شروع به دستگاه حضور و غیاب جداگانه نیاز نیست.</p><p>این محصول شامل ثبت حضور و غیاب، مدیریت کارکنان یا دانش‌آموزان، گزارش‌گیری و سوابق حضور است. قابلیت‌های مبتنی بر هوش مصنوعی به‌صورت محلی روی رایانه سازمان اجرا می‌شوند.</p>',
            'features' => [
                'ثبت و پیگیری حضور و غیاب',
                'مدیریت کارکنان یا دانش‌آموزان',
                'گزارش‌ها و سوابق حضور',
                'قابلیت‌های هوش مصنوعی با پردازش محلی روی رایانه سازمان',
                'بدون نیاز به سخت‌افزار اختصاصی حضور و غیاب در مدل نرم‌افزاری پیشنهادی',
                'نصب و راه‌اندازی حضوری توسط تیم Nexora در یزد',
            ],
            'specs' => [
                ['key' => 'نوع محصول', 'value' => 'نرم‌افزار دسکتاپ'],
                ['key' => 'محل پردازش', 'value' => 'رایانه یا لپ‌تاپ سازمان (محلی)'],
                ['key' => 'مدل فروش', 'value' => 'اشتراک دوره‌ای و لایسنس مادام‌العمر'],
                ['key' => 'پشتیبانی', 'value' => 'فارسی، از طریق مرکز پشتیبانی Nexora'],
            ],
            'compatibility' => ['ویندوز ۱۰ و ۱۱ (۶۴ بیتی) — سایر سیستم‌عامل‌ها بر اساس پیکربندی نصب', 'پردازش و ذخیره‌سازی محلی روی رایانه سازمان'],
            'requirements' => 'حداقل مشخصات سخت‌افزاری نهایی به پیکربندی نصب انتخابی بستگی دارد. برای استعلام دقیق، درخواست خدمات حضوری ثبت کنید.',
            'price_type' => 'subscription',
            'price' => 1200000,
            'billing_interval' => 'monthly',
            'is_featured' => true,
            'is_active' => true,
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 1,
            'meta_title' => 'Nexora Attend | نرم‌افزار هوشمند حضور و غیاب',
            'meta_description' => 'نرم‌افزار حضور و غیاب Nexora Attend با پردازش محلی و قابلیت‌های هوش مصنوعی برای مدرسه‌ها، شرکت‌ها و فروشگاه‌ها.',
        ]);

        $pen = Product::updateOrCreate(['slug' => 'nexora-pen'], [
            'category_id' => $software->id,
            'name' => 'Nexora Pen',
            'sku' => 'NXR-PEN',
            'type' => 'software',
            'tagline' => 'ميان‌بُرهای سفارشی برای تبلت‌های طراحی و قلم‌های دیجیتال',
            'short_description' => 'نرم‌افزار همراه برای تبلت‌های طراحی و قلم‌های دیجیتال سازگار؛ میان‌بُرهای سفارشی، ترکیب کلیدها و بهینه‌سازی گردش کار.',
            'description' => '<p>Nexora Pen یک نرم‌افزار همراه برای تبلت‌های طراحی و قلم‌های دیجیتال سازگار (از جمله محصولات XP-Pen) است. این برنامه به شما اجازه می‌دهد برای هر دکمه میان‌بُر یا ترکیب کلیدی دلخواه تعریف کنید، عملکردها را سفارشی کنید و میان‌بُرها را قبل از استفاده آزمایش کنید.</p><p>Nexora هیچ همکاری رسمی یا نمایندگی از طرف XP-Pen ندارد. فهرست مدل‌های سازگار از طریق پنل مدیریت قابل ویرایش است.</p>',
            'features' => [
                'تعریف میان‌بُرهای سفارشی',
                'ترکیب‌های کلیدی قابل تنظیم',
                'عملکردهای قابل شخصی‌سازی',
                'آزمایش میان‌بُرها پیش از استفاده',
                'بهبود گردش کار طراحی و کار روزمره',
                'مدیریت دستگاه‌ها و سازگاری',
            ],
            'specs' => [
                ['key' => 'نوع محصول', 'value' => 'نرم‌افزار همراه دسکتاپ'],
                ['key' => 'دستگاه‌های سازگار', 'value' => 'تبلت‌های طراحی و قلم‌های دیجیتال سازگار (قابل ویرایش در مدیریت)'],
                ['key' => 'مدل فروش', 'value' => 'خرید یک‌باره و نسخه رایگان'],
            ],
            'compatibility' => ['تبلت‌های طراحی و قلم‌های دیجیتال سازگار، از جمله برخی محصولات XP-Pen', 'ویندوز ۱۰ و ۱۱ (۶۴ بیتی)'],
            'requirements' => 'پیش از خرید، مدل دستگاه خود را با فهرست سازگاری که در صفحه محصول و مدیریت به‌روزرسانی می‌شود تطبیق دهید.',
            'price_type' => 'one_time',
            'price' => 490000,
            'is_featured' => true,
            'is_active' => true,
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 2,
            'meta_title' => 'Nexora Pen | میان‌بُرهای سفارشی برای تبلت طراحی',
            'meta_description' => 'Nexora Pen میان‌بُرهای سفارشی و ترکیب کلید برای تبلت‌های طراحی و قلم‌های دیجیتال سازگار فراهم می‌کند.',
        ]);

        $ideas = Product::updateOrCreate(['slug' => 'nexora-ideas'], [
            'category_id' => $software->id,
            'name' => 'Nexora Ideas',
            'sku' => 'NXR-IDEAS',
            'type' => 'software',
            'tagline' => 'ایده‌هایتان را سریع ثبت و مرتب کنید تا فراموش نشوند',
            'short_description' => 'برنامه ثبت سریع ایده، دسته‌بندی، جستجو، یادداشت و سازمان‌دهی ایده‌ها برای اینکه هیچ ایده‌ای از دست نرود.',
            'description' => '<p>Nexora Ideas برای ثبت سریع ایده‌ها و سازمان‌دهی آن‌ها ساخته شده است. ایده‌ها را در لحظه ثبت کنید، دسته‌بندی کنید، یادداشت اضافه کنید و بعداً با جستجو سریع پیدا کنید.</p><p>هدف این محصول ساده است: هیچ ایده‌ای فراموش نشود. قابلیت‌های یادآوری در نسخه‌هایی که از آن پشتیبانی می‌کنند در دسترس است.</p>',
            'features' => [
                'ثبت سریع ایده',
                'دسته‌بندی و برچسب‌گذاری',
                'جستجوی سریع',
                'یادداشت و جزئیات برای هر ایده',
                'سازمان‌دهی ایده‌ها',
                'جلوگیری از فراموش شدن ایده‌ها',
            ],
            'specs' => [
                ['key' => 'نوع محصول', 'value' => 'نرم‌افزار دسکتاپ'],
                ['key' => 'مدل فروش', 'value' => 'نسخه رایگان و لایسنس مادام‌العمر'],
            ],
            'compatibility' => ['ویندوز ۱۰ و ۱۱ (۶۴ بیتی)'],
            'requirements' => 'مشخصات دقیق سیستم در یادداشت‌های انتشار هر نسخه اعلام می‌شود.',
            'price_type' => 'one_time',
            'price' => 390000,
            'is_featured' => true,
            'is_active' => true,
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 3,
            'meta_title' => 'Nexora Ideas | ثبت و سازمان‌دهی ایده‌ها',
            'meta_description' => 'با Nexora Ideas ایده‌ها را سریع ثبت، دسته‌بندی و جستجو کنید تا هیچ ایده‌ای فراموش نشود.',
        ]);

        $autosave = Product::updateOrCreate(['slug' => 'nexora-autosave'], [
            'category_id' => $software->id,
            'name' => 'Nexora AutoSave',
            'sku' => 'NXR-AUTOSAVE',
            'type' => 'software',
            'tagline' => 'کاهش خطر از دست رفتن داده‌ها هنگام قطعی برق',
            'short_description' => 'پشتیبان‌گیری زمان‌بندی‌شده، قوانین قابل تنظیم، تاریخچه پشتیبان و راهنمای بازیابی برای کاهش خطر از دست رفتن داده‌ها ناشی از قطعی برق.',
            'description' => '<p>Nexora AutoSave برای کاهش خطر از دست رفتن داده‌ها در قطعی‌های برنامه‌ریزی‌شده یا ناگهانی برق طراحی شده است. قوانین پشتیبان‌گیری زمان‌بندی‌شده را تنظیم کنید، برنامه‌های منتخب را پوشش دهید و تاریخچه پشتیبان‌ها را ببینید.</p><p>در صورت نیاز و با اجازه صریح کاربر، امکان ثبت رکوردهای بازیابی بر پایه تصویر صفحه (اسکرین‌شات) وجود دارد. توجه: بازیابی کامل هر برنامه یا هر سند ذخیره‌نشده تضمین نمی‌شود و به برنامه مقصد بستگی دارد.</p>',
            'features' => [
                'پشتیبان‌گیری زمان‌بندی‌شده',
                'قوانین پشتیبان‌گیری قابل تنظیم',
                'پشتیبانی از برنامه‌های منتخب',
                'ثبت وضعیت برنامه‌ها در حد امکان فنی',
                'رکوردهای بازیابی تصویری با اجازه صریح کاربر',
                'تاریخچه پشتیبان و راهنمای بازیابی',
            ],
            'specs' => [
                ['key' => 'نوع محصول', 'value' => 'نرم‌افزار دسکتاپ'],
                ['key' => 'مدل فروش', 'value' => 'اشتراک دوره‌ای'],
                ['key' => 'محدودیت', 'value' => 'بازیابی همه برنامه‌ها تضمین نمی‌شود'],
            ],
            'compatibility' => ['ویندوز ۱۰ و ۱۱ (۶۴ بیتی)', 'فهرست برنامه‌های پشتیبانی‌شده از طریق مدیریت قابل ویرایش است'],
            'requirements' => 'میزان پشتیبانی از هر برنامه به نسخه برنامه مقصد بستگی دارد. این نرم‌افزار جایگزین پشتیبان‌گیری کامل سیستم نیست.',
            'price_type' => 'subscription',
            'price' => 690000,
            'billing_interval' => 'monthly',
            'is_featured' => true,
            'is_active' => true,
            'status' => 'published',
            'published_at' => now(),
            'sort_order' => 4,
            'meta_title' => 'Nexora AutoSave | پشتیبان‌گیری در برابر قطعی برق',
            'meta_description' => 'Nexora AutoSave با پشتیبان‌گیری زمان‌بندی‌شده و رکوردهای بازیابی، خطر از دست رفتن داده‌ها در قطعی برق را کاهش می‌دهد.',
        ]);

        // Plans for Attend
        if ($attend->plans()->count() === 0) {
            $plans = [
                ['name' => 'اشتراک ماهانه', 'price_type' => 'subscription', 'price' => 1200000, 'billing_interval' => 'monthly', 'duration_days' => 30, 'features' => ['پردازش محلی', 'پشتیبانی از طریق تیکت', 'به‌روزرسانی‌های دوره اشتراک'], 'sort_order' => 1],
                ['name' => 'اشتراک سه‌ماهه', 'price_type' => 'subscription', 'price' => 3200000, 'billing_interval' => 'quarterly', 'duration_days' => 90, 'features' => ['پردازش محلی', 'پشتیبانی از طریق تیکت', 'به‌روزرسانی‌های دوره اشتراک'], 'sort_order' => 2, 'is_popular' => true],
                ['name' => 'اشتراک شش‌ماهه', 'price_type' => 'subscription', 'price' => 6000000, 'billing_interval' => 'semiannual', 'duration_days' => 180, 'features' => ['پردازش محلی', 'پشتیبانی از طریق تیکت', 'به‌روزرسانی‌های دوره اشتراک'], 'sort_order' => 3],
                ['name' => 'اشتراک سالانه', 'price_type' => 'subscription', 'price' => 10800000, 'billing_interval' => 'annual', 'duration_days' => 365, 'features' => ['پردازش محلی', 'پشتیبانی از طریق تیکت', 'به‌روزرسانی‌های دوره اشتراک'], 'sort_order' => 4],
                ['name' => 'لایسنس مادام‌العمر', 'price_type' => 'lifetime', 'price' => 29000000, 'billing_interval' => null, 'duration_days' => null, 'features' => ['لایسنس دائمی بدون تمدید', 'نصب حضوری در یزد (در صورت انتخاب)', 'پشتیبانی از طریق تیکت'], 'sort_order' => 5],
            ];
            foreach ($plans as $plan) {
                $attend->plans()->create($plan + ['is_active' => true]);
            }
        }
        if ($pen->plans()->count() === 0) {
            $pen->plans()->createMany([
                ['name' => 'نسخه رایگان', 'price_type' => 'free', 'price' => 0, 'features' => ['میان‌بُرهای پایه', 'آزمایش میان‌بُرها'], 'sort_order' => 1, 'is_active' => true],
                ['name' => 'لایسنس کامل (خرید یک‌باره)', 'price_type' => 'one_time', 'price' => 490000, 'features' => ['همه میان‌بُرها', 'ترکیب‌های کلیدی سفارشی', 'به‌روزرسانی نسخه‌های جزئی'], 'sort_order' => 2, 'is_active' => true, 'is_popular' => true],
            ]);
        }
        if ($ideas->plans()->count() === 0) {
            $ideas->plans()->createMany([
                ['name' => 'نسخه رایگان', 'price_type' => 'free', 'price' => 0, 'features' => ['ثبت سریع ایده', 'دسته‌بندی پایه'], 'sort_order' => 1, 'is_active' => true],
                ['name' => 'لایسنس مادام‌العمر', 'price_type' => 'lifetime', 'price' => 390000, 'features' => ['همه قابلیت‌ها', 'جستجوی پیشرفته', 'به‌روزرسانی‌ها'], 'sort_order' => 2, 'is_active' => true, 'is_popular' => true],
            ]);
        }
        if ($autosave->plans()->count() === 0) {
            $autosave->plans()->createMany([
                ['name' => 'اشتراک ماهانه', 'price_type' => 'subscription', 'price' => 690000, 'billing_interval' => 'monthly', 'duration_days' => 30, 'features' => ['قوانین پشتیبان‌گیری', 'تاریخچه پشتیبان'], 'sort_order' => 1, 'is_active' => true],
                ['name' => 'اشتراک سه‌ماهه', 'price_type' => 'subscription', 'price' => 1850000, 'billing_interval' => 'quarterly', 'duration_days' => 90, 'features' => ['قوانین پشتیبان‌گیری', 'تاریخچه پشتیبان', 'رکوردهای تصویری با اجازه کاربر'], 'sort_order' => 2, 'is_active' => true, 'is_popular' => true],
                ['name' => 'اشتراک سالانه', 'price_type' => 'subscription', 'price' => 6500000, 'billing_interval' => 'annual', 'duration_days' => 365, 'features' => ['قوانین پشتیبان‌گیری', 'تاریخچه پشتیبان', 'رکوردهای تصویری با اجازه کاربر'], 'sort_order' => 3, 'is_active' => true],
            ]);
        }

        // Related products
        $attend->related()->syncWithoutDetaching([$ideas->id, $autosave->id]);
        $pen->related()->syncWithoutDetaching([$ideas->id]);
        $ideas->related()->syncWithoutDetaching([$pen->id, $autosave->id]);
        $autosave->related()->syncWithoutDetaching([$attend->id, $ideas->id]);

        // Draft hardware sample to demonstrate the physical-product workflow (not public).
        Product::updateOrCreate(['slug' => 'sample-hardware-product'], [
            'category_id' => $hardware->id,
            'name' => 'نمونه محصول سخت‌افزاری (پیش‌نویس)',
            'sku' => 'NXR-HW-SAMPLE',
            'type' => 'hardware',
            'short_description' => 'این یک نمونه پیش‌نویس برای نمایش ساختار محصولات سخت‌افزاری است. آن را ویرایش یا حذف کنید.',
            'description' => '<p>محصول سخت‌افزاری نمونه با پشتیبانی از SKU، بارکد، گارانتی، موجودی و تنوع‌ها.</p>',
            'features' => ['نمونه ویژگی'],
            'price_type' => 'one_time',
            'price' => 5000000,
            'is_featured' => false,
            'is_active' => true,
            'status' => 'draft',
            'track_stock' => true,
            'stock_quantity' => 0,
            'low_stock_threshold' => 3,
            'warranty_months' => 12,
            'barcode' => '0000000000000',
            'sort_order' => 99,
        ]);
    }
}
