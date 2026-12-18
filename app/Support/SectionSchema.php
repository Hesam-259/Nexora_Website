<?php

namespace App\Support;

use App\Services\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Defines editable fields for every CMS section type.
 * Field types: text, textarea, richtext, image, select, number, checkbox, lines, kv.
 */
class SectionSchema
{
    public static function all(): array
    {
        return [
            'hero' => [
                'label' => 'بخش اصلی (Hero)',
                'fields' => [
                    'badge' => ['label' => 'برچسب بالای عنوان', 'type' => 'text'],
                    'title' => ['label' => 'عنوان اصلی', 'type' => 'text', 'required' => true],
                    'highlight' => ['label' => 'بخش برجسته عنوان', 'type' => 'text'],
                    'subtitle' => ['label' => 'زیرعنوان', 'type' => 'textarea'],
                    'description' => ['label' => 'توضیحات', 'type' => 'richtext'],
                    'primary_label' => ['label' => 'دکمه اصلی — متن', 'type' => 'text'],
                    'primary_url' => ['label' => 'دکمه اصلی — لینک', 'type' => 'text'],
                    'secondary_label' => ['label' => 'دکمه دوم — متن', 'type' => 'text'],
                    'secondary_url' => ['label' => 'دکمه دوم — لینک', 'type' => 'text'],
                    'image' => ['label' => 'تصویر یا تصویرسازی', 'type' => 'image'],
                ],
            ],
            'text_image' => [
                'label' => 'متن و تصویر',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'body' => ['label' => 'متن', 'type' => 'richtext'],
                    'image' => ['label' => 'تصویر', 'type' => 'image'],
                    'image_side' => ['label' => 'جای تصویر', 'type' => 'select', 'options' => ['start' => 'سمت راست (شروع)', 'end' => 'سمت چپ (پایان)']],
                    'bullets' => ['label' => 'موارد فهرست (هر خط یک مورد)', 'type' => 'lines'],
                    'cta_label' => ['label' => 'دکمه — متن', 'type' => 'text'],
                    'cta_url' => ['label' => 'دکمه — لینک', 'type' => 'text'],
                ],
            ],
            'product_grid' => [
                'label' => 'شبکه محصولات',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'subtitle' => ['label' => 'زیرعنوان', 'type' => 'textarea'],
                    'featured_only' => ['label' => 'فقط محصولات ویژه', 'type' => 'checkbox'],
                    'category_slug' => ['label' => 'نامک دسته (اختیاری)', 'type' => 'text'],
                    'limit' => ['label' => 'تعداد نمایش', 'type' => 'number'],
                    'view_all_label' => ['label' => 'دکمه همه محصولات — متن', 'type' => 'text'],
                    'view_all_url' => ['label' => 'دکمه همه محصولات — لینک', 'type' => 'text'],
                ],
            ],
            'feature_grid' => [
                'label' => 'شبکه ویژگی‌ها',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'subtitle' => ['label' => 'زیرعنوان', 'type' => 'textarea'],
                    'items' => ['label' => 'موارد (هر خط: عنوان :: توضیح)', 'type' => 'lines_pair'],
                ],
            ],
            'feature_highlight' => [
                'label' => 'ویژگی برجسته',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'description' => ['label' => 'توضیحات', 'type' => 'richtext'],
                    'bullets' => ['label' => 'مزایا (هر خط یک مورد)', 'type' => 'lines'],
                    'image' => ['label' => 'تصویر', 'type' => 'image'],
                    'cta_label' => ['label' => 'دکمه — متن', 'type' => 'text'],
                    'cta_url' => ['label' => 'دکمه — لینک', 'type' => 'text'],
                    'reverse' => ['label' => 'جای تصویر برعکس شود', 'type' => 'checkbox'],
                ],
            ],
            'cta' => [
                'label' => 'دعوت به اقدام (CTA)',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text', 'required' => true],
                    'description' => ['label' => 'توضیحات', 'type' => 'textarea'],
                    'primary_label' => ['label' => 'دکمه اصلی — متن', 'type' => 'text'],
                    'primary_url' => ['label' => 'دکمه اصلی — لینک', 'type' => 'text'],
                    'secondary_label' => ['label' => 'دکمه دوم — متن', 'type' => 'text'],
                    'secondary_url' => ['label' => 'دکمه دوم — لینک', 'type' => 'text'],
                ],
            ],
            'faq' => [
                'label' => 'پرسش‌های متداول',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'subtitle' => ['label' => 'زیرعنوان', 'type' => 'textarea'],
                    'limit' => ['label' => 'تعداد نمایش', 'type' => 'number'],
                    'view_all_label' => ['label' => 'لینک همه پرسش‌ها — متن', 'type' => 'text'],
                    'view_all_url' => ['label' => 'لینک همه پرسش‌ها — آدرس', 'type' => 'text'],
                ],
            ],
            'testimonials' => [
                'label' => 'نظرات مشتریان',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'subtitle' => ['label' => 'زیرعنوان', 'type' => 'textarea'],
                ],
                'help' => 'نظرات از بخش «نظرات مشتریان» در مدیریت محتوا خوانده می‌شوند. تا زمانی که نظر منتشرشده واقعی ثبت نشود، این بخش نمایش داده نمی‌شود.',
            ],
            'stats' => [
                'label' => 'آمار',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'items' => ['label' => 'آمارها (هر خط: عدد :: برچسب)', 'type' => 'lines_pair'],
                ],
                'help' => 'فقط آمار واقعی و قابل دفاع وارد کنید.',
            ],
            'video' => [
                'label' => 'ویدیو',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'description' => ['label' => 'توضیحات', 'type' => 'textarea'],
                    'video_url' => ['label' => 'لینک ویدیو ( embed آپارات/یوتیوب یا mp4)', 'type' => 'text'],
                ],
                'help' => 'لینک باید مستقیم و امن (https) باشد. کد iframe دلخواه پشتیبانی نمی‌شود.',
            ],
            'gallery' => [
                'label' => 'گالری تصاویر',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'items' => ['label' => 'تصاویر (هر خط: آدرس تصویر :: توضیح)', 'type' => 'lines_pair'],
                ],
                'help' => 'آدرس تصاویر را از کتابخانه رسانه کپی کنید، مانند /storage/media/... یا https://...',
            ],
            'contact_info' => [
                'label' => 'اطلاعات تماس',
                'fields' => [
                    'title' => ['label' => 'عنوان', 'type' => 'text'],
                    'subtitle' => ['label' => 'زیرعنوان', 'type' => 'textarea'],
                    'show_form' => ['label' => 'فرم تماس نمایش داده شود', 'type' => 'checkbox'],
                ],
            ],
            'rich_text' => [
                'label' => 'متن آزاد',
                'fields' => [
                    'title' => ['label' => 'عنوان (اختیاری)', 'type' => 'text'],
                    'body' => ['label' => 'متن', 'type' => 'richtext', 'required' => true],
                ],
            ],
        ];
    }

    public static function get(string $type): ?array
    {
        return static::all()[$type] ?? null;
    }

    public static function defaults(string $type): array
    {
        $out = [];
        foreach (static::get($type)['fields'] ?? [] as $key => $field) {
            $out[$key] = match ($field['type']) {
                'checkbox' => in_array($key, ['featured_only', 'show_form'], true),
                'number' => in_array($key, ['limit'], true) ? 6 : 0,
                'select' => array_key_first($field['options'] ?? []) ?? '',
                'lines', 'lines_pair' => '',
                default => '',
            };
        }

        return $out;
    }

    /** Parse editable fields from a request for the given section type. */
    public static function parse(string $type, Request $request, array $existing = [], bool $isNew = false): array
    {
        $schema = static::get($type);
        $content = [];
        $sanitizer = app(HtmlSanitizer::class);
        foreach ($schema['fields'] ?? [] as $key => $field) {
            $input = $request->input('content.'.$key);
            if ($field['type'] === 'checkbox') {
                $content[$key] = $request->boolean('content.'.$key);

                continue;
            }
            if ($field['type'] === 'image') {
                if ($request->hasFile('content.'.$key)) {
                    $file = $request->file('content.'.$key);
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && $file->getSize() <= 4096 * 1024) {
                        $content[$key] = $file->storeAs('sections/'.date('Y/m'), Str::uuid().'.'.$ext, 'public');
                    } else {
                        $content[$key] = $existing[$key] ?? '';
                    }
                } else {
                    $content[$key] = $existing[$key] ?? '';
                }

                continue;
            }
            if ($input === null) {
                $content[$key] = $existing[$key] ?? (static::defaults($type)[$key] ?? '');

                continue;
            }
            $value = is_string($input) ? trim($input) : $input;
            switch ($field['type']) {
                case 'richtext':
                    $value = $sanitizer->clean((string) $value);
                    break;
                case 'number':
                    $value = (int) en_num((string) $value);
                    break;
                case 'lines':
                    $value = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $value))));
                    break;
                case 'lines_pair':
                    $pairs = [];
                    foreach (preg_split('/\r?\n/', (string) $value) as $line) {
                        $line = trim($line);
                        if ($line === '') {
                            continue;
                        }
                        $parts = preg_split('/\s*(?:::|：)\s*/u', $line, 2);
                        $pairs[] = ['a' => trim($parts[0]), 'b' => trim($parts[1] ?? '')];
                    }
                    $value = $pairs;
                    break;
                case 'select':
                    $value = array_key_exists((string) $value, $field['options'] ?? []) ? (string) $value : ($existing[$key] ?? '');
                    break;
                default:
                    $value = strip_tags((string) $value);
            }
            $content[$key] = $value;
        }

        // Validation of required fields
        $errors = [];
        foreach ($schema['fields'] ?? [] as $key => $field) {
            if (($field['required'] ?? false) && empty($content[$key])) {
                $errors['content.'.$key] = 'فیلد «'.$field['label'].'» الزامی است.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $content;
    }
}
