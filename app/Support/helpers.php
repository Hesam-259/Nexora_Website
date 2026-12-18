<?php

use App\Services\SettingsRepository;
use App\Support\Jalali;
use Carbon\Carbon;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return app(SettingsRepository::class)->get($key, $default);
    }
}

if (! function_exists('fa_num')) {
    /** Convert Latin digits to Persian digits. */
    function fa_num($value): string
    {
        return strtr((string) $value, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }
}

if (! function_exists('en_num')) {
    /** Convert Persian/Arabic digits to Latin digits (for input normalization). */
    function en_num($value): string
    {
        return strtr((string) $value, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }
}

if (! function_exists('toman')) {
    /** Format an integer Toman amount with Persian digits. */
    function toman($amount, bool $withLabel = true): string
    {
        $formatted = fa_num(number_format((int) $amount));

        return $withLabel ? $formatted.' تومان' : $formatted;
    }
}

if (! function_exists('jalali')) {
    function jalali($date, string $pattern = 'Y/m/d'): string
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }

        return Jalali::format($date, $pattern);
    }
}

if (! function_exists('jalali_datetime')) {
    function jalali_datetime($date): string
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }

        return Jalali::formatWithTime($date);
    }
}

if (! function_exists('jalali_from_gregorian_string')) {
    /** Convert a Gregorian "YYYY-MM-DD" string to Jalali "YYYY/MM/DD" without timezone shift. */
    function jalali_date_only(?string $date): string
    {
        if (! $date) {
            return '—';
        }
        [$y, $m, $d] = array_map('intval', explode('-', substr($date, 0, 10)));
        [$jy, $jm, $jd] = Jalali::toJalali($y, $m, $d);

        return fa_num(sprintf('%04d/%02d/%02d', $jy, $jm, $jd));
    }
}

if (! function_exists('page_title')) {
    function page_title(?string $title = null): string
    {
        $base = setting('site_name', 'Nexora');

        return $title ? $title.' | '.$base : $base;
    }
}
