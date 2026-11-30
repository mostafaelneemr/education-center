<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * نموذج سند القبض / الدفعة المالية (Payment Model)
 *
 * يمثل هذا النموذج عملية دفع مالية حقيقية قام بها ولي الأمر لصالح المركز التعليمي
 * عبر وسيلة دفع معتمدة (نقدي، تحويل بنكي، بطاقة شبكة/POS، شيك، أو غيرها).
 *
 * القواعد المالية المطبقة:
 * 1. رقم إيصال فريد بصيغة (PAY-YYYY-XXXX أو REC-YYYY-XXXX) برقم تسلسلي سنوي آمن.
 * 2. لا يتم حذف سندات القبض المؤكدة أبداً حفاظاً على الأثر المحاسبي وسجل المراجعة (Audit Trail).
 * 3. في حالة الخطأ أو استرداد المبلغ، يتم تطبيق عملية إلغاء/عكس (Reversal / Refund) تعيد مبالغ
 *    التخصيصات إلى الفواتير الأصلية وتحدث رصيدها وحالتها تلقائياً.
 * 4. التحقق من عدم تكرار الرقم المرجعي الخارجي (reference_number) للحوالات البنكية.
 */
class Payment extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'payments';

    // طرق الدفع المعتمدة
    public const METHOD_CASH          = 'cash';
    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_POS_CARD      = 'pos_card';
    public const METHOD_CHEQUE        = 'cheque';
    public const METHOD_OTHER         = 'other';

    // حالات سند القبض
    public const STATUS_COMPLETED            = 'completed';
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';
    public const STATUS_REJECTED             = 'rejected';
    public const STATUS_REFUNDED             = 'refunded';

    protected $fillable = [
        'payment_number',
        'guardian_id',
        'payment_date',
        'amount',
        'payment_method',
        'reference_number',
        'bank_name',
        'bank_account_last4',
        'transfer_date',
        'transfer_slip_path',
        'status',
        'received_by_user_id',
        'verified_by_user_id',
        'verified_at',
        'notes',
    ];

    protected $casts = [
        'payment_date'  => 'date',
        'transfer_date' => 'date',
        'verified_at'   => 'datetime',
        'amount'        => 'decimal:2',
    ];

    /**
     * توليد رقم سند قبض / إيصال مالي فريد بصيغة: PAY-YYYY-XXXX
     *
     * @param int|null $year السنة المالية المراد التوليد لها
     * @return string رقم الدفعة الفريد
     */
    public static function generateUniquePaymentNumber(?int $year = null): string
    {
        $year = $year ?: (int) date('Y');
        $prefix = "PAY-{$year}-";

        $lastPayment = self::withTrashed()
            ->where('payment_number', 'LIKE', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($lastPayment && preg_match('/^PAY-\d{4}-(\d+)$/', $lastPayment->payment_number, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        }

        $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        while (self::withTrashed()->where('payment_number', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * حساب إجمالي المبالغ المخصصة على الفواتير من هذا السند
     *
     * @return float
     */
    public function totalAllocated(): float
    {
        return (float) $this->allocations()->sum('allocated_amount');
    }

    /**
     * حساب المبلغ المتبقي غير المخصص من سند القبض
     *
     * @return float
     */
    public function unallocatedAmount(): float
    {
        $allocated = $this->totalAllocated();
        return max(0.00, round((float) $this->amount - $allocated, 2));
    }

    /**
     * هل السند مكتمل ومقبول مالياً
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * هل السند مسترد أو معكوس
     */
    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    /**
     * التحقق مما إذا كان السند قابلاً للإلغاء أو الاسترداد:
     * يُسمح بالعكس فقط للسندات المكتملة التي لم يتم عكسها أو رفضها مسبقاً.
     */
    public function canBeReversed(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    // ============================================
    // العلاقات مع الكيانات الأخرى (Eloquent Relations)
    // ============================================

    /**
     * ولي الأمر الذي قام بالسداد
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    /**
     * التخصيصات المالية الناتجة عن هذا السند والموزعة على الفواتير
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'payment_id');
    }

    /**
     * الموظف الذي استلم الدفعة وسجلها في النظام
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id', 'id');
    }

    /**
     * الموظف الذي قام بمراجعة واعتماد الحوالة البنكية إن وجدت
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id', 'id');
    }
}
