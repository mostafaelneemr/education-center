<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * نموذج تعريف الرسوم والخدمات الإضافية (FeePackageAddon Model)
 *
 * يمثل بطاقة تعريفية لنوع من أنواع الرسوم المالية المقررة في المركز التعليمي:
 * - رسوم تسجيل وقبول (registration_fee)
 * - رسوم نقل / باص مدرسي (transport)
 * - رسوم وجبات أو زي مدرسي أو أنشطة صيفية
 * - رسوم شهرية متكررة أو رسوم لمرة واحدة أو بالساعة / الاستخدام
 *
 * يفصل هذا النموذج بين "تعريف الرسم" (Fee Definition) والالتزام المالي الفعلي للطفل (Invoice/Subscription).
 */
class FeePackageAddon extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'fee_package_addons';

    // أنواع تكرار واحتساب الرسم
    public const TYPE_RECURRING_MONTHLY = 'recurring_monthly';
    public const TYPE_ONE_TIME           = 'one_time';
    public const TYPE_PER_HOUR           = 'per_hour';
    public const TYPE_PER_USE            = 'per_use';

    // حالات تفعيل الرسم
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'name_ar',
        'name_en',
        'code',
        'fee_type',
        'default_amount',
        'is_taxable',
        'tax_rate',
        'description_ar',
        'description_en',
        'status',
    ];

    protected $casts = [
        'default_amount' => 'decimal:2',
        'is_taxable'     => 'boolean',
        'tax_rate'       => 'decimal:2',
    ];

    /**
     * توليد كود فريد ومختصر للرسم في حال لم يتم إدخاله
     *
     * @return string
     */
    public static function generateUniqueCode(string $prefix = 'FEE'): string
    {
        $year = date('y');
        $random = strtoupper(substr(uniqid(), -4));
        $code = "{$prefix}-{$year}-{$random}";

        while (self::withTrashed()->where('code', $code)->exists()) {
            $random = strtoupper(substr(uniqid(), -4));
            $code = "{$prefix}-{$year}-{$random}";
        }

        return $code;
    }

    /**
     * نطاق استعلام لجلب الرسوم النشطة فقط
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * ملحقات الاشتراكات المرتبطة بهذا الرسم
     */
    public function subscriptionAddons(): HasMany
    {
        return $this->hasMany(ChildSubscriptionAddon::class, 'addon_id');
    }

    /**
     * بنود الفواتير التي استخدمت هذا الرسم
     */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'addon_id');
    }
}
