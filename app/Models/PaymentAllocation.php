<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * نموذج تخصيص الدفعة المالية (PaymentAllocation Model)
 *
 * يمثل هذا الجدول حلقة الوصل (Many-to-Many with pivot data) بين سندات القبض والفواتير.
 * يتيح لسند قبض واحد أن يغطي عدة فواتير في معاملة واحدة، أو لفاتورة واحدة أن تتلقى عدة دفعات مجزأة.
 *
 * القواعد المالية:
 * - لا يمكن أن يتجاوز مجموع مبالغ التخصيصات قيمة سند القبض الإجمالي.
 * - لا يمكن أن يتجاوز المبلغ المخصص لفاتورة معينة رصيدها المتبقي (balance_due).
 * - لا يمكن إنشاء أكثر من سجل تخصيص لنفس الزوج (payment_id, invoice_id) نظراً لوجود قيد فريد.
 */
class PaymentAllocation extends GlobalModel
{
    protected $table = 'payment_allocations';

    protected $fillable = [
        'payment_id',
        'invoice_id',
        'allocated_amount',
        'allocation_date',
        'notes',
    ];

    protected $casts = [
        'allocation_date'  => 'date',
        'allocated_amount' => 'decimal:2',
    ];

    /**
     * سند القبض الأصلي الذي تم اقتطاع هذا المبلغ منه
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    /**
     * الفاتورة المالية التي تم تخصيص هذا المبلغ لسدادها أو سداد جزء منها
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
