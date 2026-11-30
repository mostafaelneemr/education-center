<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * نموذج قوالب المراسلات والإشعارات (CommunicationTemplate Model)
 *
 * يمثل قالباً نصياً معتمداً وقابلاً لإعادة الاستخدام لإرسال الإشعارات والرسائل لأولياء الأمور
 * عبر القنوات المختلفة (إشعار داخلي، بريد إلكتروني، رسائل نصية قصيرة، واتساب).
 *
 * ميزات الأمان والتصميم:
 * 1. دعم المتغيرات البديلة الآمنة (Placeholders) مثل {student_name} و {date} و {amount}
 *    دون تنفيذ أي أكواد برمجية حية (PHP/Blade Execution) لمنع ثغرات حقن القوالب (Template Injection).
 * 2. دعم اللغتين العربية والإنجليزية لكل قالب.
 * 3. تصنيف القوالب حسب الأحداث: attendance, subscription, finance, general, urgent.
 */
class CommunicationTemplate extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'communication_templates';

    // تصنيفات القوالب
    public const CATEGORY_GENERAL      = 'general';
    public const CATEGORY_ATTENDANCE   = 'attendance';
    public const CATEGORY_SUBSCRIPTION = 'subscription';
    public const CATEGORY_FINANCE      = 'finance';
    public const CATEGORY_URGENT       = 'urgent';

    // قنوات الإرسال المعتمدة
    public const CHANNEL_ALL      = 'all';
    public const CHANNEL_IN_APP   = 'in_app';
    public const CHANNEL_EMAIL    = 'email';
    public const CHANNEL_SMS      = 'sms';
    public const CHANNEL_WHATSAPP = 'whatsapp';

    protected $fillable = [
        'name',
        'code',
        'category',
        'channel',
        'language',
        'subject',
        'body',
        'placeholders',
        'is_active',
        'created_by_user_id',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'placeholders' => 'array',
    ];

    /**
     * قائمة المتغيرات البديلة المعتمدة لكل مجال
     */
    public static function approvedPlaceholders(): array
    {
        return [
            '{student_name}'     => __('اسم الطالب الكامل'),
            '{guardian_name}'    => __('اسم ولي الأمر'),
            '{center_name}'      => __('اسم المركز التعليمي'),
            '{date}'             => __('التاريخ المعني'),
            '{time}'             => __('الوقت المعني'),
            '{classroom}'        => __('اسم الفصل أو المجموعة'),
            '{plan_name}'        => __('اسم خطة الاشتراك أو الباقة'),
            '{expiry_date}'      => __('تاريخ انتهاء الاشتراك'),
            '{remaining_units}'  => __('الرصيد المتبقي من الباقة'),
            '{invoice_number}'   => __('رقم الفاتورة'),
            '{total_amount}'     => __('إجمالي المبلغ'),
            '{balance_due}'      => __('المبلغ المتبقي للاستحقاق'),
            '{payment_number}'   => __('رقم سند القبض'),
            '{paid_amount}'      => __('المبلغ المسدد'),
        ];
    }

    /**
     * استبدال المتغيرات المعتمدة داخل النص بشكل آمن وتوليد الرسالة النهائية
     *
     * @param string $templateText النص المحتوي على المتغيرات
     * @param array $data مصفوفة القيم الفعلية البديلة
     * @return string النص النهائي بعد الاستبدال
     */
    public static function replacePlaceholders(string $templateText, array $data): string
    {
        $allowed = array_keys(self::approvedPlaceholders());
        $replacements = [];

        foreach ($allowed as $placeholder) {
            $key = trim($placeholder, '{}');
            $val = $data[$key] ?? ($data[$placeholder] ?? '');
            $replacements[$placeholder] = (string) $val;
        }

        return strtr($templateText, $replacements);
    }

    /**
     * معالجة القالب الحالي وتوليد العنوان والنص النهائي
     *
     * @param array $data
     * @return array ['subject' => string, 'body' => string]
     */
    public function render(array $data): array
    {
        $renderedSubject = $this->subject ? self::replacePlaceholders($this->subject, $data) : '';
        $renderedBody    = self::replacePlaceholders($this->body, $data);

        return [
            'subject' => $renderedSubject,
            'body'    => $renderedBody,
        ];
    }

    // ============================================
    // نطاقات الاستعلام (Query Scopes)
    // ============================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeForLanguage($query, string $language)
    {
        return $query->where('language', $language);
    }

    // ============================================
    // العلاقات (Eloquent Relations)
    // ============================================

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(ParentCommunication::class, 'template_id');
    }
}
