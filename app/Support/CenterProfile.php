<?php

namespace App\Support;

use App\Models\NotificationSetting;
use Carbon\Carbon;

/**
 * ملف تعريف المنشأة حسب الدولة (مصر / السعودية)
 *
 * كل ما يختلف بين الدولتين يُقرأ من هنا: العملة، ضريبة القيمة المضافة، صيغة الهاتف،
 * مسمى رقم الهوية، الجنسية الافتراضية، أيام العطلة الأسبوعية، والمنطقة الزمنية.
 *
 * الدولة تُحفظ في الإعدادات (صفحة "إعدادات المنشأة") والقيمة الافتراضية من CENTER_COUNTRY في .env
 */
class CenterProfile
{
    public const COUNTRIES = [
        'eg' => [
            'name'              => 'مصر',
            'currency'          => 'EGP',
            'nationality'       => 'Egyptian',
            'phone_code'        => '+20',
            'phone_placeholder' => '01xxxxxxxxx',
            'id_label'          => 'الرقم القومي',
            'id_placeholder'    => 'الرقم القومي (14 رقم)',
            'weekend'           => [Carbon::FRIDAY],
            'timezone'          => 'Africa/Cairo',
            'vat_rate'          => 0.0,
        ],
        'sa' => [
            'name'              => 'السعودية',
            'currency'          => 'SAR',
            'nationality'       => 'Saudi',
            'phone_code'        => '+966',
            'phone_placeholder' => '05xxxxxxxx',
            'id_label'          => 'رقم الهوية / الإقامة',
            'id_placeholder'    => 'رقم الهوية الوطنية أو الإقامة (10 أرقام)',
            'weekend'           => [Carbon::FRIDAY, Carbon::SATURDAY],
            'timezone'          => 'Asia/Riyadh',
            'vat_rate'          => 15.0,
        ],
    ];

    /** مفاتيح الإعدادات المحفوظة في جدول notification_settings (فئة center) */
    public const KEY_COUNTRY    = 'center_country';
    public const KEY_NAME       = 'center_name';
    public const KEY_VAT_NUMBER = 'center_vat_number';
    public const KEY_VAT_RATE   = 'center_vat_rate';
    public const KEY_ADDRESS    = 'center_address';
    public const KEY_PHONE      = 'center_phone';

    private static array $cache = [];

    public static function country(): string
    {
        $country = self::setting(self::KEY_COUNTRY, config('center.default_country', 'eg'));

        return array_key_exists($country, self::COUNTRIES) ? $country : 'eg';
    }

    public static function get(string $key)
    {
        return self::COUNTRIES[self::country()][$key] ?? null;
    }

    public static function isSaudi(): bool
    {
        return self::country() === 'sa';
    }

    public static function currency(): string
    {
        return self::get('currency');
    }

    public static function vatRate(): float
    {
        $rate = self::setting(self::KEY_VAT_RATE);

        return $rate === null || $rate === '' ? (float) self::get('vat_rate') : (float) $rate;
    }

    public static function vatNumber(): ?string
    {
        return self::setting(self::KEY_VAT_NUMBER) ?: null;
    }

    public static function centerName(): ?string
    {
        return self::setting(self::KEY_NAME) ?: null;
    }

    public static function isWeekend(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, self::get('weekend'), true);
    }

    /**
     * قراءة إعداد مع ذاكرة مؤقتة لكل طلب؛ تُرجع القيمة الافتراضية إن لم تكن قاعدة البيانات جاهزة بعد (أثناء التثبيت)
     */
    public static function setting(string $key, $default = null)
    {
        if (!array_key_exists($key, self::$cache)) {
            try {
                $row = NotificationSetting::where('setting_key', $key)->value('setting_value');
            } catch (\Throwable $e) {
                return $default;
            }
            self::$cache[$key] = $row;
        }

        return self::$cache[$key] ?? $default;
    }

    public static function save(string $key, $value): void
    {
        NotificationSetting::setVal($key, $value ?? '', null, 'center');
        self::$cache[$key] = $value;
    }

    public static function flush(): void
    {
        self::$cache = [];
    }
}
