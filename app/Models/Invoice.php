<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * نموذج الفاتورة المالية (Invoice Model)
 *
 * يمثل هذا النموذج الفاتورة المالية الصادرة للطفل وولي أمره، سواء كانت مرتبطة باشتراك دراسي
 * أو رسوم إضافية مستقلة (مثل رسوم التسجيل، الزي المدرسي، النقل، أو الأنشطة).
 *
 * القواعد المالية المطبقة:
 * 1. ترقيم تسلسلي فريد بصيغة (INV-YYYY-XXXX) باستخدام القفل المباشر لمنع التكرار بالتزامن.
 * 2. الحسابات النقدية (الإجمالي، الخصومات، الضرائب، الصافي) تتم على الخادم بدقة عشرية وتخزن ثوابتها.
 * 3. حالات الفاتورة: مسودة (draft)، غير مسددة (unpaid)، مسددة جزئياً (partially_paid)،
 *    مسددة بالكامل (paid)، متأخرة (overdue)، ملغاة (cancelled)، باطلة (void).
 */
class Invoice extends GlobalModel
{
    use SoftDeletes;

    protected $table = 'invoices';

    // ثوابت حالات الفاتورة المالية
    public const STATUS_DRAFT          = 'draft';
    public const STATUS_UNPAID         = 'unpaid';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID           = 'paid';
    public const STATUS_OVERDUE        = 'overdue';
    public const STATUS_CANCELLED      = 'cancelled';
    public const STATUS_VOID           = 'void';

    protected $fillable = [
        'invoice_number',
        'subscription_id',
        'child_id',
        'guardian_id',
        'issue_date',
        'due_date',
        'period_start_date',
        'period_end_date',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'balance_due',
        'status',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'issue_date'        => 'date',
        'due_date'          => 'date',
        'period_start_date' => 'date',
        'period_end_date'   => 'date',
        'subtotal'          => 'decimal:2',
        'discount_amount'   => 'decimal:2',
        'tax_amount'        => 'decimal:2',
        'total_amount'      => 'decimal:2',
        'paid_amount'       => 'decimal:2',
        'balance_due'       => 'decimal:2',
    ];

    /**
     * توليد رقم فاتورة تسلسلي فريد ومحمي من تعارض التزامن (Race Conditions).
     *
     * يتم تكوين الرقم بصيغة: INV-YYYY-XXXX (مثال: INV-2026-0001).
     * نستخدم قفل السجلات lockForUpdate أو معاملة ذرية لضمان عدم إنشاء رقمين متطابقين في نفس اللحظة.
     *
     * @param int|null $year السنة المالية المراد التوليد لها (افتراضياً السنة الحالية)
     * @return string رقم الفاتورة الفريد
     */
    public static function generateUniqueInvoiceNumber(?int $year = null): string
    {
        $year = $year ?: (int) date('Y');
        $prefix = "INV-{$year}-";

        // البحث عن آخر فاتورة في هذه السنة ضمن قفل متزامن
        $lastInvoice = self::withTrashed()
            ->where('invoice_number', 'LIKE', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($lastInvoice && preg_match('/^INV-\d{4}-(\d+)$/', $lastInvoice->invoice_number, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        }

        $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        // صمام أمان إضافي للتحقق من عدم وجود الرقم مسبقاً
        while (self::withTrashed()->where('invoice_number', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * إعادة احتساب وتحديث إجماليات الفاتورة بناءً على بنودها (Line Items) والمدفوعات الحالية.
     *
     * يتم حساب المجموع الفرعي، الخصومات الإجمالية، الضرائب، والمبلغ الكلي المطلوب،
     * ثم تحديث الرصيد المتبقي (balance_due = total_amount - paid_amount) والحالة.
     *
     * @return void
     */
    public function recalculateTotals(): void
    {
        $items = $this->items()->get();

        $subtotal = 0.00;
        $discountAmount = 0.00;
        $taxAmount = 0.00;
        $totalAmount = 0.00;

        foreach ($items as $item) {
            $subtotal += (float) ($item->unit_price * $item->quantity);
            $discountAmount += (float) $item->discount_amount;
            $taxAmount += (float) $item->tax_amount;
            $totalAmount += (float) $item->total_amount;
        }

        $this->subtotal = round($subtotal, 2);
        $this->discount_amount = round($discountAmount, 2);
        $this->tax_amount = round($taxAmount, 2);
        $this->total_amount = round($totalAmount, 2);

        // الرصيد المتبقي يساوي الإجمالي منقوصاً منه ما تم سداده
        $paid = (float) $this->paid_amount;
        $this->balance_due = max(0.00, round($this->total_amount - $paid, 2));

        // تحديث الحالة بناءً على الرصيد وتاريخ الاستحقاق
        if ($this->status !== self::STATUS_CANCELLED && $this->status !== self::STATUS_VOID) {
            if ($this->balance_due <= 0 && $this->total_amount > 0) {
                $this->status = self::STATUS_PAID;
            } elseif ($paid > 0 && $this->balance_due > 0) {
                $this->status = self::STATUS_PARTIALLY_PAID;
            } elseif ($this->due_date && Carbon::parse($this->due_date)->isPast()) {
                $this->status = self::STATUS_OVERDUE;
            } else {
                $this->status = self::STATUS_UNPAID;
            }
        }

        $this->save();
    }

    /**
     * التحقق مما إذا كانت الفاتورة مسددة بالكامل
     */
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID || ($this->balance_due <= 0 && $this->total_amount > 0);
    }

    /**
     * التحقق مما إذا كانت الفاتورة مسددة جزئياً
     */
    public function isPartiallyPaid(): bool
    {
        return $this->status === self::STATUS_PARTIALLY_PAID || ((float)$this->paid_amount > 0 && (float)$this->balance_due > 0);
    }

    /**
     * التحقق مما إذا كانت الفاتورة غير مسددة بالكامل
     */
    public function isUnpaid(): bool
    {
        return in_array($this->status, [self::STATUS_UNPAID, self::STATUS_OVERDUE]) && (float)$this->paid_amount == 0;
    }

    /**
     * التحقق مما إذا كانت الفاتورة ملغاة
     */
    public function isCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_VOID]);
    }

    /**
     * التحقق من إمكانية إلغاء الفاتورة:
     * يُسمح بالإلغاء فقط إذا لم يتم تسجيل أي مدفوعات مسددة عليها ولم تكن ملغاة مسبقاً.
     */
    public function canBeCancelled(): bool
    {
        return !$this->isCancelled() && (float) $this->paid_amount <= 0;
    }

    /**
     * التحقق من إمكانية قبول دفعات جديدة على الفاتورة
     */
    /**
     * هل الفاتورة متأخرة السداد؟ (عليها رصيد وتجاوزت تاريخ الاستحقاق ولم تُلغَ)
     */
    public function isOverdue(): bool
    {
        if (in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_VOID, self::STATUS_PAID])) {
            return false;
        }

        return (float) $this->balance_due > 0
            && $this->due_date
            && Carbon::parse($this->due_date)->endOfDay()->isPast();
    }

    public function canAcceptPayment(): bool
    {
        return !$this->isCancelled() && (float) $this->balance_due > 0;
    }

    // ============================================
    // نطاقات الاستعلام (Query Scopes)
    // ============================================

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', [self::STATUS_UNPAID, self::STATUS_OVERDUE])
                     ->where('balance_due', '>', 0);
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function scopePartiallyPaid($query)
    {
        return $query->where('status', self::STATUS_PARTIALLY_PAID);
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_OVERDUE)
            ->orWhere(function ($q) {
                $q->whereIn('status', [self::STATUS_UNPAID, self::STATUS_PARTIALLY_PAID])
                  ->where('due_date', '<', Carbon::now()->toDateString());
            });
    }

    // ============================================
    // العلاقات مع الكيانات الأخرى (Eloquent Relations)
    // ============================================

    /**
     * الاشتراك الدراسي المرتبط بالفاتورة (إن وجد)
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ChildSubscription::class, 'subscription_id');
    }

    /**
     * الطالب / الطفل المستفيد من الفاتورة
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    /**
     * ولي الأمر المسؤول مالياً عن سداد الفاتورة
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    /**
     * بنود الفاتورة التفصيلية (Line Items)
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    /**
     * التخصيصات المالية الموجهة لهذه الفاتورة من سندات القبض
     */
    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'invoice_id');
    }

    /**
     * الموظف الذي أنشأ سجل الفاتورة
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id', 'id');
    }
}
