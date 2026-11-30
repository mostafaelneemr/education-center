<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * نموذج بند الفاتورة (InvoiceItem Model)
 *
 * يمثل سطراً تفصيلياً داخل الفاتورة المالية (Line Item).
 * يحتفظ بنسخة تاريخية غير قابلة للتغيير (Historical Snapshot) من الوصف والأسعار وقت إصدار الفاتورة،
 * بحيث لا تتأثر الفواتير القديمة بأي تعديل مستقبلي على خطط الأسعار أو رسوم الخدمات.
 *
 * معادلات الحساب:
 * - المجموع الفرعي للبند = (سعر الوحدة * الكمية) - مبلغ الخصم.
 * - مبلغ الضريبة = المجموع الفرعي * (نسبة الضريبة / 100).
 * - الإجمالي النهائي للبند = المجموع الفرعي + مبلغ الضريبة.
 */
class InvoiceItem extends GlobalModel
{
    protected $table = 'invoice_items';

    // أنواع بنود الفاتورة المالية
    public const TYPE_PLAN_FEE         = 'plan_fee';
    public const TYPE_ADDON_FEE        = 'addon_fee';
    public const TYPE_REGISTRATION_FEE = 'registration_fee';
    public const TYPE_LATE_FEE         = 'late_fee';
    public const TYPE_MATERIAL_FEE     = 'material_fee';
    public const TYPE_OTHER            = 'other';

    protected $fillable = [
        'invoice_id',
        'fee_plan_id',
        'addon_id',
        'item_type',
        'description_ar',
        'description_en',
        'quantity',
        'unit_price',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'total_amount',
    ];

    protected $casts = [
        'quantity'        => 'decimal:2',
        'unit_price'      => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate'        => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'total_amount'    => 'decimal:2',
    ];

    /**
     * حساب إجمالي السطر بدقة عشرية آمنة
     *
     * @param float $unitPrice سعر الوحدة
     * @param float $quantity الكمية
     * @param float $discount مبلغ الخصم المباشر على هذا البند
     * @param float $taxRate نسبة الضريبة كنسبة مئوية (مثال: 14 أو 15)
     * @return array مصفوفة تحتوي على (subtotal, tax_amount, total_amount)
     */
    public static function calculateAmounts(float $unitPrice, float $quantity = 1.0, float $discount = 0.0, float $taxRate = 0.0): array
    {
        $base = round($unitPrice * $quantity, 2);
        $discountAmount = min($base, max(0.0, round($discount, 2)));
        $taxableBase = max(0.0, round($base - $discountAmount, 2));

        $taxAmount = 0.0;
        if ($taxRate > 0) {
            $taxAmount = round($taxableBase * ($taxRate / 100.0), 2);
        }

        $total = round($taxableBase + $taxAmount, 2);

        return [
            'base'            => $base,
            'discount_amount' => $discountAmount,
            'taxable_base'    => $taxableBase,
            'tax_amount'      => $taxAmount,
            'total_amount'    => $total,
        ];
    }

    /**
     * الفاتورة الأم التي ينتمي إليها هذا البند
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /**
     * خطة الرسوم الأصلية (إن كان البند ناشئاً عن اشتراك في خطة)
     */
    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class, 'fee_plan_id');
    }

    /**
     * الخدمة أو الرسم الإضافي الأصلي (إن كان البند رسم خدمة إضافية)
     */
    public function addon(): BelongsTo
    {
        return $this->belongsTo(FeePackageAddon::class, 'addon_id');
    }
}
