<?php

return [
    'company' => [
        'name' => 'Nexora',
        'city' => 'یزد',
        'country' => 'ایران',
    ],

    'currency' => [
        'code' => 'IRT',
        'label' => 'تومان',
    ],

    'timezone' => 'Asia/Tehran',

    'uploads' => [
        'max_image_kb' => 4096,
        'max_document_kb' => 10240,
        'max_attachment_kb' => 8192,
        // SVG uploads are disabled: they can contain active content and are not needed.
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'document_mimes' => ['pdf', 'zip', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'csv'],
        'attachment_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'zip', 'txt', 'log', 'csv'],
    ],

    'releases' => [
        'disk' => env('RELEASES_DISK', 'local'),
        'max_kb' => 512000,
        // Only enable formats Nexora actually distributes. Comma-separated in .env.
        'allowed_extensions' => array_values(array_filter(array_map('trim', explode(',', env('RELEASE_ALLOWED_EXTENSIONS', 'zip,exe,msi,apk,dmg,deb,rpm'))))),
    ],

    'inventory' => [
        // Unpaid orders keep their stock reservation for this many hours.
        'reservation_hours' => (int) env('INVENTORY_RESERVATION_HOURS', 48),
        // Discount reservations expire independently of stock (also for digital-only orders).
        'discount_reservation_hours' => (int) env('DISCOUNT_RESERVATION_HOURS', env('INVENTORY_RESERVATION_HOURS', 48)),
    ],

    'shipping' => [
        // Manual shipping: set a flat rate (Toman) or explicitly enable free shipping.
        // When neither is configured, physical checkout asks the customer to contact support for a quote.
        'flat_rate' => env('SHIPPING_FLAT_RATE') !== null && env('SHIPPING_FLAT_RATE') !== '' ? (int) env('SHIPPING_FLAT_RATE') : null,
        'free_shipping_enabled' => filter_var(env('SHIPPING_FREE_ENABLED', false), FILTER_VALIDATE_BOOL),
        'methods' => [
            'standard' => 'ارسال استاندارد (مدیریت دستی)',
        ],
    ],

    'api' => [
        'abilities' => [
            'licenses.validate' => 'اعتبارسنجی لایسنس',
            'licenses.activate' => 'فعال‌سازی دستگاه',
            'licenses.deactivate' => 'غیرفعال‌سازی دستگاه',
            'releases.read' => 'دریافت اطلاعات نسخه',
        ],
    ],

    'security' => [
        // Pending two-factor login challenge lifetime in seconds.
        'two_factor_challenge_seconds' => (int) env('TWO_FACTOR_CHALLENGE_SECONDS', 300),
    ],

    'payments' => [
        'online_enabled' => env('PAYMENT_ONLINE_ENABLED', false),
        // Verified gateway payments left unsettled longer than this are escalated for manual review.
        'settlement_timeout_hours' => (int) env('PAYMENT_SETTLEMENT_TIMEOUT_HOURS', 24),
        'default' => env('PAYMENT_DEFAULT_GATEWAY', 'manual'),
        'gateways' => [
            'manual' => ['title' => 'پرداخت دستی / هماهنگی با پشتیبانی', 'enabled' => true],
            'zarinpal' => [
                'title' => 'زرین‌پال',
                'enabled' => env('PAYMENT_ONLINE_ENABLED', false) && env('ZARINPAL_MERCHANT_ID') !== null && env('ZARINPAL_MERCHANT_ID') !== '',
                'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
                'sandbox' => env('ZARINPAL_SANDBOX', true),
            ],
        ],
    ],

    'sms' => [
        'enabled' => env('SMS_ENABLED', false),
        'provider' => env('SMS_PROVIDER', 'log'),
    ],

    'themes' => ['dark', 'light', 'nexora'],
    'default_theme' => 'dark',

    'service_city' => 'یزد',
    'service_areas' => ['یزد'],

    'product_types' => [
        'software' => 'نرم‌افزار',
        'hardware' => 'سخت‌افزار',
        'hybrid' => 'سخت‌افزار + نرم‌افزار',
        'digital' => 'محصول دیجیتال',
        'service' => 'خدمات سازمانی',
        'custom' => 'راهکار سفارشی',
        'bundle' => 'بسته ترکیبی',
    ],

    'price_types' => [
        'one_time' => 'خرید یک‌باره',
        'lifetime' => 'لایسنس مادام‌العمر',
        'subscription' => 'اشتراک دوره‌ای',
        'custom' => 'قیمت سفارشی',
        'contact' => 'استعلام قیمت',
        'free' => 'رایگان',
    ],

    'billing_intervals' => [
        'monthly' => ['title' => 'ماهانه', 'days' => 30],
        'quarterly' => ['title' => 'سه‌ماهه', 'days' => 90],
        'semiannual' => ['title' => 'شش‌ماهه', 'days' => 180],
        'annual' => ['title' => 'سالانه', 'days' => 365],
    ],

    'order_statuses' => [
        'pending_confirmation' => 'در انتظار تأیید',
        'pending_payment' => 'در انتظار پرداخت',
        'paid' => 'پرداخت‌شده',
        'processing' => 'در حال پردازش',
        'shipped' => 'ارسال‌شده',
        'delivered' => 'تحویل‌شده',
        'completed' => 'تکمیل‌شده',
        'cancelled' => 'لغوشده',
        'refund_requested' => 'درخواست بازپرداخت',
        'partially_refunded' => 'بازپرداخت جزئی',
        'refunded' => 'بازپرداخت‌شده',
    ],

    'ticket_statuses' => [
        'open' => 'باز',
        'pending' => 'در انتظار پاسخ مشتری',
        'answered' => 'پاسخ داده‌شده',
        'resolved' => 'حل‌شده',
        'closed' => 'بسته',
    ],

    'ticket_priorities' => [
        'low' => 'کم',
        'normal' => 'عادی',
        'high' => 'زیاد',
        'urgent' => 'فوری',
    ],

    'feedback_types' => [
        'suggestion' => 'پیشنهاد',
        'improvement' => 'بهبود محصول',
        'criticism' => 'انتقاد',
        'bug' => 'گزارش خطا',
        'feature' => 'درخواست قابلیت',
        'general' => 'بازخورد عمومی',
    ],

    'feedback_statuses' => [
        'new' => 'جدید',
        'reviewing' => 'در حال بررسی',
        'planned' => 'در برنامه',
        'in_progress' => 'در حال انجام',
        'resolved' => 'انجام‌شده',
        'rejected' => 'ردشده',
    ],

    'service_request_statuses' => [
        'new' => 'جدید',
        'contacted' => 'تماس گرفته شد',
        'quoted' => 'ارسال پیش‌فاکتور',
        'approved' => 'تأیید مشتری',
        'scheduled' => 'زمان‌بندی‌شده',
        'installing' => 'در حال نصب',
        'completed' => 'تکمیل‌شده',
        'rejected' => 'لغوشده',
    ],

    'organization_types' => [
        'school' => 'مدرسه / آموزشگاه',
        'company' => 'شرکت / اداره',
        'cafe' => 'کافه',
        'restaurant' => 'رستوران',
        'boutique' => 'بوتیک / فروشگاه',
        'other' => 'سایر',
    ],

    'section_types' => [
        'hero' => 'بخش اصلی (Hero)',
        'text_image' => 'متن و تصویر',
        'product_grid' => 'شبکه محصولات',
        'feature_grid' => 'شبکه ویژگی‌ها',
        'feature_highlight' => 'ویژگی برجسته',
        'cta' => 'دعوت به اقدام (CTA)',
        'faq' => 'پرسش‌های متداول',
        'testimonials' => 'نظرات مشتریان',
        'stats' => 'آمار',
        'video' => 'ویدیو',
        'gallery' => 'گالری تصاویر',
        'contact_info' => 'اطلاعات تماس',
        'rich_text' => 'متن آزاد',
    ],
];
