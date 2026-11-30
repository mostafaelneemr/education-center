<?php

namespace App\Models;

/**
 * نموذج إعدادات وتفضيلات الإشعارات (NotificationSetting Model)
 *
 * يتولى إدارة خيارات تفعيل وتعطيل الإشعارات التلقائية لأحداث المركز المختلفة:
 * - تفعيل إشعارات الحضور والغياب والتأخير
 * - تفعيل إشعارات انتهاء وتجديد الاشتراكات
 * - تفعيل إشعارات إصدار الفواتير وتأكيد سداد المقبوضات
 */
class NotificationSetting extends GlobalModel
{
    protected $table = 'notification_settings';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'description_ar',
        'category',
    ];

    /**
     * جلب قيمة إعداد معين مع قيمة افتراضية اختيارية
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function getVal(string $key, $default = true)
    {
        $setting = self::where('setting_key', $key)->first();
        if (!$setting) {
            return $default;
        }

        $val = $setting->setting_value;
        if ($val === '1' || $val === 'true') {
            return true;
        }
        if ($val === '0' || $val === 'false') {
            return false;
        }
        return $val;
    }

    /**
     * حفظ أو تحديث قيمة إعداد
     *
     * @param string $key
     * @param mixed $value
     * @param string|null $desc
     * @param string $category
     * @return self
     */
    public static function setVal(string $key, $value, ?string $desc = null, string $category = 'general'): self
    {
        $strVal = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        return self::updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value'  => $strVal,
                'description_ar' => $desc,
                'category'       => $category,
            ]
        );
    }
}
