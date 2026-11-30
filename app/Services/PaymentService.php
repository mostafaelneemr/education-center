<?php

namespace App\Services;

use App\Models\ChildSubscription;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Carbon\Carbon;
use Datatables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * خدمة إدارة المقبوضات والمدفوعات وسندات القبض (PaymentService)
 *
 * تتولى هذه الخدمة كافة الإجراءات المالية المرتبطة بسندات القبض وتحصيل الأموال:
 * 1. تسجيل سند القبض وتوليد رقم فريد (PAY-YYYY-XXXX).
 * 2. تخصيص المبالغ المسددة على فاتورة واحدة أو عدة فواتير بالتزامن.
 * 3. التحقق الرياضي الصارم من عدم تجاوز مبالغ التخصيص لقيمة السند الإجمالي أو لأرصدة الفواتير.
 * 4. استخدام أقفال قاعدة البيانات (lockForUpdate) داخل معاملات ذرية لمنع تعارض الحسابات والتزامن.
 * 5. معالجة عمليات الإلغاء والاسترداد (Reversal / Refund) وإعادة احتساب الأرصدة وحالات الاشتراكات المرتبطة.
 */
class PaymentService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * إعداد بيانات شاشة قائمة سندات القبض
     */
    public function loadViewData(): array
    {
        $this->pageTitle(__('سندات القبض والمدفوعات'));
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('سندات القبض'), 'system.payment.index');

        $this->tableColumns([
            __('رقم السند'),
            __('ولي الأمر'),
            __('تاريخ القبض'),
            __('المبلغ'),
            __('طريقة الدفع'),
            __('الرقم المرجعي'),
            __('الحالة'),
            __('المستلم'),
            __('الخيارات'),
        ]);

        $this->jsColumns([
            'payment_number'   => 'payment_number',
            'guardian'         => 'guardian',
            'payment_date'     => 'payment_date',
            'amount'           => 'amount',
            'payment_method'   => 'payment_method',
            'reference_number' => 'reference_number',
            'status'           => 'status',
            'received_by'      => 'received_by',
            'action'           => 'action',
        ]);

        return $this->retunData;
    }

    /**
     * تجهيز بيانات جدول سندات القبض مع الفلاتر والبحث
     */
    public function loadDataTableData(?Request $request = null)
    {
        $request = $request ?: request();

        $query = Payment::with(['guardian', 'receivedBy', 'allocations.invoice'])
            ->select('payments.*');

        if ($request->filled('guardian_id')) {
            $query->where('guardian_id', $request->guardian_id);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        return Datatables::eloquent($query)
            ->editColumn('payment_number', function ($data) {
                return '<a href="' . route('system.payment.show', $data->id) . '" class="fw-bold text-primary">'
                    . e($data->payment_number) . '</a>';
            })
            ->addColumn('guardian', function ($data) {
                return $data->guardian ? e($data->guardian->full_name) : '-';
            })
            ->editColumn('payment_date', function ($data) {
                return $data->payment_date ? $data->payment_date->format('Y-m-d') : '-';
            })
            ->editColumn('amount', function ($data) {
                return '<span class="fw-bold text-success">' . number_format($data->amount, 2) . '</span>';
            })
            ->editColumn('payment_method', function ($data) {
                return $this->renderMethodBadge($data->payment_method);
            })
            ->editColumn('reference_number', function ($data) {
                return $data->reference_number ? e($data->reference_number) : '-';
            })
            ->editColumn('status', function ($data) {
                return $this->renderStatusBadge($data->status);
            })
            ->addColumn('received_by', function ($data) {
                return $data->receivedBy ? e($data->receivedBy->name) : '-';
            })
            ->addColumn('action', function ($data) {
                $btns = '<div class="btn-group">';
                $btns .= '<a href="' . route('system.payment.show', $data->id) . '" class="btn btn-sm btn-info" title="' . __('عرض') . '"><i class="fa fa-eye"></i></a>';
                $btns .= '<a href="' . route('system.payment.receipt', $data->id) . '" target="_blank" class="btn btn-sm btn-secondary" title="' . __('طباعة الإيصال') . '"><i class="fa fa-print"></i></a>';
                if ($data->canBeReversed()) {
                    $btns .= '<button type="button" class="btn btn-sm btn-danger reverse-payment-btn" data-id="' . $data->id . '" title="' . __('عكس / استرداد') . '"><i class="fa fa-undo"></i></button>';
                }
                $btns .= '</div>';
                return $btns;
            })
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * شارة طريقة الدفع
     */
    protected function renderMethodBadge(string $method): string
    {
        switch ($method) {
            case Payment::METHOD_CASH:
                return '<span class="badge badge-success">' . __('نقدي') . '</span>';
            case Payment::METHOD_BANK_TRANSFER:
                return '<span class="badge badge-primary">' . __('تحويل بنكي') . '</span>';
            case Payment::METHOD_POS_CARD:
                return '<span class="badge badge-info">' . __('بطاقة شبكة / POS') . '</span>';
            case Payment::METHOD_CHEQUE:
                return '<span class="badge badge-warning">' . __('شيك') . '</span>';
            default:
                return '<span class="badge badge-secondary">' . e($method) . '</span>';
        }
    }

    /**
     * شارة حالة سند القبض
     */
    protected function renderStatusBadge(string $status): string
    {
        switch ($status) {
            case Payment::STATUS_COMPLETED:
                return '<span class="badge badge-success">' . __('مكتمل ومعتمد') . '</span>';
            case Payment::STATUS_PENDING_VERIFICATION:
                return '<span class="badge badge-warning">' . __('قيد التحقق') . '</span>';
            case Payment::STATUS_REFUNDED:
                return '<span class="badge badge-danger">' . __('مسترد / معكوس') . '</span>';
            case Payment::STATUS_REJECTED:
                return '<span class="badge badge-dark">' . __('مرفوض') . '</span>';
            default:
                return '<span class="badge badge-light">' . e($status) . '</span>';
        }
    }

    /**
     * تسجيل سند قبض جديد وتخصيصه على الفواتير المستحقة (Payment Recording & Allocation)
     *
     * قواعد العمل الصارمة المطبقة:
     * 1. معاملة قاعدة بيانات ذرية (DB Transaction) تضمن حفظ السند وتخصيصاته وتحديث الفواتير ككتلة واحدة.
     * 2. التحقق من الرقم المرجعي الخارجي (reference_number) لمنع تكرار تسجيل نفس الحوالة.
     * 3. صمام أمان التخصيص: لا يمكن أن يتجاوز مجموع مبالغ التخصيصات قيمة السند الإجمالي.
     * 4. صمام أمان الفاتورة: لا يمكن تخصيص مبلغ يفوق الرصيد المتبقي (balance_due) لأي فاتورة، لمنع الأرصدة السالبة.
     * 5. قفل متزامن (lockForUpdate) على الفواتير المحددة لمنع تضارب المعاملات المتزامنة.
     * 6. تحديث رصيد الفاتورة المدفوع والمتبقي وتغيير حالتها تلقائياً (Paid / Partially Paid).
     * 7. مزامنة الحالة المالية للاشتراك (ChildSubscription->payment_status) إذا كانت الفاتورة مرتبطة باشتراك.
     *
     * @param array $data بيانات السند والتخصيصات
     * @param int|null $userId معرف الموظف المستلم
     * @return array مصفوفة النتيجة (status, data, message)
     */
    public function recordPayment(array $data, ?int $userId = null): array
    {
        DB::beginTransaction();
        try {
            $userId = $userId ?: (auth('user')->id() ?: (auth()->id() ?: null));
            $paymentAmount = round(floatval($data['amount']), 2);

            if ($paymentAmount <= 0) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('يجب أن يكون مبلغ سند القبض أكبر من الصفر.'),
                ];
            }

            // التحقق من تكرار الرقم المرجعي الخارجي للحوالات البنكية لمنع السداد المزدوج
            if (!empty($data['reference_number'])) {
                $refExists = Payment::where('reference_number', $data['reference_number'])
                    ->whereNotIn('status', [Payment::STATUS_REJECTED, Payment::STATUS_REFUNDED])
                    ->exists();

                if ($refExists) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('الرقم المرجعي أو رقم المعاملة البنكية مسجل مسبقاً لسند آخر نشط.'),
                    ];
                }
            }

            // فحص مصفوفة التخصيصات (Allocations)
            $allocations = $data['allocations'] ?? [];
            $totalAllocated = 0.00;

            foreach ($allocations as $alloc) {
                $totalAllocated += round(floatval($alloc['allocated_amount'] ?? ($alloc['amount'] ?? 0)), 2);
            }
            $totalAllocated = round($totalAllocated, 2);

            // قاعدة: لا يجوز أن تتجاوز التخصيصات قيمة السند
            if ($totalAllocated > $paymentAmount) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('مجموع المبالغ المخصصة للفواتير (:alloc) يتجاوز قيمة سند القبض الإجمالي (:amount).', [
                        'alloc'  => number_format($totalAllocated, 2),
                        'amount' => number_format($paymentAmount, 2),
                    ]),
                ];
            }

            // توليد رقم السند الفريد عبر القفل
            $paymentNumber = Payment::generateUniquePaymentNumber(
                isset($data['payment_date']) ? (int) date('Y', strtotime($data['payment_date'])) : null
            );

            // إنشاء سجل سند القبض
            $payment = new Payment();
            $payment->payment_number     = $paymentNumber;
            $payment->guardian_id        = $data['guardian_id'];
            $payment->payment_date       = $data['payment_date'] ?? date('Y-m-d');
            $payment->amount             = $paymentAmount;
            $payment->payment_method     = $data['payment_method'];
            $payment->reference_number   = $data['reference_number'] ?? null;
            $payment->bank_name          = $data['bank_name'] ?? null;
            $payment->bank_account_last4 = $data['bank_account_last4'] ?? null;
            $payment->transfer_date      = $data['transfer_date'] ?? null;
            $payment->transfer_slip_path = $data['transfer_slip_path'] ?? null;
            $payment->status             = Payment::STATUS_COMPLETED;
            $payment->received_by_user_id= $userId;
            $payment->notes              = $data['notes'] ?? null;
            $payment->save();

            // تنفيذ التخصيصات وتحديث أرصدة الفواتير تحت قفل متزامن
            foreach ($allocations as $alloc) {
                $allocAmount = round(floatval($alloc['allocated_amount'] ?? ($alloc['amount'] ?? 0)), 2);
                if ($allocAmount <= 0) {
                    continue;
                }

                $invoice = Invoice::where('id', $alloc['invoice_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                // منع تخصيص سند ولي أمر لفاتورة تخص ولي أمر آخر
                if ((int) $invoice->guardian_id !== (int) $payment->guardian_id) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('الفاتورة رقم :number لا تخص ولي الأمر صاحب سند القبض.', ['number' => $invoice->invoice_number]),
                    ];
                }

                // التحقق من أهلية الفاتورة لقبول السداد
                if (!$invoice->canAcceptPayment()) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('الفاتورة رقم :number ملغاة أو ليس عليها رصيد مستحق.', ['number' => $invoice->invoice_number]),
                    ];
                }

                // التحقق من عدم تجاوز المبلغ المخصص لرصيد الفاتورة
                if ($allocAmount > (float) $invoice->balance_due) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('المبلغ المخصص (:alloc) للفاتورة :number يتجاوز رصيدها المتبقي (:balance).', [
                            'alloc'   => number_format($allocAmount, 2),
                            'number'  => $invoice->invoice_number,
                            'balance' => number_format($invoice->balance_due, 2),
                        ]),
                    ];
                }

                // إنشاء سجل التخصيص
                PaymentAllocation::create([
                    'payment_id'       => $payment->id,
                    'invoice_id'       => $invoice->id,
                    'allocated_amount' => $allocAmount,
                    'allocation_date'  => $payment->payment_date,
                    'notes'            => $alloc['notes'] ?? null,
                ]);

                // تحديث رصيد الفاتورة
                $newPaid = round((float) $invoice->paid_amount + $allocAmount, 2);
                $newBalance = max(0.00, round((float) $invoice->total_amount - $newPaid, 2));

                $invoice->paid_amount = $newPaid;
                $invoice->balance_due = $newBalance;

                // تحديث حالة الفاتورة بناءً على الرصيد الجديد
                if ($newBalance <= 0) {
                    $invoice->status = Invoice::STATUS_PAID;
                } else {
                    $invoice->status = Invoice::STATUS_PARTIALLY_PAID;
                }
                $invoice->save();

                // مزامنة حالة الاشتراك المرتبط بالفاتورة إن وجد
                if ($invoice->subscription_id) {
                    $sub = ChildSubscription::find($invoice->subscription_id);
                    if ($sub) {
                        if ($invoice->status === Invoice::STATUS_PAID) {
                            $sub->payment_status = 'paid';
                        } elseif ($invoice->status === Invoice::STATUS_PARTIALLY_PAID) {
                            $sub->payment_status = 'partially_paid';
                        }
                        $sub->save();
                    }
                }
            }

            DB::commit();

            // إطلاق إشعار السداد المعتمد آلياً لولي الأمر بعد اكتمال المعاملة
            try {
                app(\App\Services\AutomatedNotificationTriggerService::class)->onPaymentConfirmed($payment);
            } catch (\Throwable $notifEx) {
                report($notifEx);
            }

            return [
                'status'  => true,
                'data'    => $payment->fresh(['allocations.invoice', 'guardian']),
                'message' => __('تم تسجيل سند القبض رقم :number بنجاح بمبلغ :amount.', [
                    'number' => $payment->payment_number,
                    'amount' => number_format($payment->amount, 2),
                ]),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('حدث خطأ أثناء تسجيل سند القبض: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * إلغاء وعكس سند قبض مالي (Payment Reversal / Refund)
     *
     * إجراءات العملية:
     * 1. التحقق من أن السند في حالة "مكتمل" ولم يتم عكسه مسبقاً لمنع التكرار المزدوج.
     * 2. الدوران على كافة الفواتير التي استقبلت تخصيصات من هذا السند:
     *    - خصم المبلغ المخصص من رصيد الفاتورة المدفوع (paid_amount).
     *    - إعادة زيادة الرصيد المتبقي (balance_due).
     *    - إعادة حالة الفاتورة إلى "غير مسددة" (Unpaid) أو "مسددة جزئياً" (Partially Paid).
     *    - مزامنة الحالة المالية للاشتراك المرتبط.
     * 3. تغيير حالة السند إلى "refunded" وإثبات سبب الاسترداد والمستخدم في سجل الملاحظات.
     * 4. عدم حذف سجل السند إطلاقاً للحفاظ على تاريخ التدقيق المالي (Audit Trail).
     *
     * @param Payment|int $payment
     * @param string $reason
     * @param int|null $userId
     * @return array
     */
    public function reversePayment($payment, string $reason, ?int $userId = null): array
    {
        $paymentId = $payment instanceof Payment ? $payment->id : $payment;

        DB::beginTransaction();
        try {
            // قفل سجل السند داخل المعاملة حتى لا يُعكس مرتين بطلبين متزامنين
            $paymentObj = Payment::where('id', $paymentId)->lockForUpdate()->firstOrFail();

            if (!$paymentObj->canBeReversed()) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('لا يمكن عكس سند القبض نظراً لكونه معكوساً مسبقاً أو في حالة لا تسمح بالإلغاء.'),
                ];
            }

            $userId = $userId ?: (auth('user')->id() ?: (auth()->id() ?: null));

            // جلب كافة التخصيصات المرتبطة بالسند
            $allocations = $paymentObj->allocations()->get();

            foreach ($allocations as $alloc) {
                $invoice = Invoice::where('id', $alloc->invoice_id)
                    ->lockForUpdate()
                    ->first();

                if ($invoice) {
                    $allocAmount = (float) $alloc->allocated_amount;
                    $newPaid = max(0.00, round((float) $invoice->paid_amount - $allocAmount, 2));
                    $newBalance = max(0.00, round((float) $invoice->total_amount - $newPaid, 2));

                    $invoice->paid_amount = $newPaid;
                    $invoice->balance_due = $newBalance;

                    // استعادة حالة الفاتورة
                    if ($newPaid <= 0) {
                        if ($invoice->due_date && Carbon::parse($invoice->due_date)->isPast()) {
                            $invoice->status = Invoice::STATUS_OVERDUE;
                        } else {
                            $invoice->status = Invoice::STATUS_UNPAID;
                        }
                    } else {
                        $invoice->status = Invoice::STATUS_PARTIALLY_PAID;
                    }
                    $invoice->save();

                    // تحديث حالة الاشتراك المرتبط
                    if ($invoice->subscription_id) {
                        $sub = ChildSubscription::find($invoice->subscription_id);
                        if ($sub) {
                            if ($newPaid <= 0) {
                                $sub->payment_status = 'unpaid';
                            } else {
                                $sub->payment_status = 'partially_paid';
                            }
                            $sub->save();
                        }
                    }
                }
            }

            // تحديث حالة السند إلى مسترد دون حذفه
            $paymentObj->status = Payment::STATUS_REFUNDED;
            $note = "\n[" . date('Y-m-d H:i') . "] تم عكس/استرداد السند بواسطة المستخدم (#{$userId}). السبب: " . $reason;
            $paymentObj->notes = trim($paymentObj->notes . $note);
            $paymentObj->save();

            DB::commit();

            // إطلاق إشعار عكس واسترداد السند لولي الأمر
            try {
                app(\App\Services\AutomatedNotificationTriggerService::class)->onPaymentReversed($paymentObj, $reason);
            } catch (\Throwable $notifEx) {
                report($notifEx);
            }

            return [
                'status'  => true,
                'data'    => $paymentObj,
                'message' => __('تم عكس سند القبض رقم :number بنجاح وإعادة الأرصدة إلى الفواتير الأصلية.', [
                    'number' => $paymentObj->payment_number,
                ]),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('حدث خطأ أثناء عكس سند القبض: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * إعداد بيانات شاشة إضافة سند قبض جديد
     *
     * @param int|null $guardianId
     * @param int|null $invoiceId
     * @return array
     */
    public function create(?int $guardianId = null, ?int $invoiceId = null): array
    {
        $this->pageTitle(__('تسجيل سند قبض جديد'));
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('سندات القبض'), 'system.payment.index');
        $this->breadcrumb(__('سند جديد'));

        $this->viewData['guardians'] = Guardian::where('status', 'active')->orderBy('first_name_ar')->get();
        $this->viewData['selectedGuardianId'] = $guardianId;
        $this->viewData['selectedInvoiceId'] = $invoiceId;

        // في حال تم تمرير فاتورة محددة، جلب بياناتها
        $targetInvoice = null;
        if ($invoiceId) {
            $targetInvoice = Invoice::with(['child', 'guardian'])->find($invoiceId);
            if ($targetInvoice && !$guardianId) {
                $this->viewData['selectedGuardianId'] = $targetInvoice->guardian_id;
            }
        }
        $this->viewData['targetInvoice'] = $targetInvoice;

        return $this->viewData;
    }

    /**
     * تفاصيل سند القبض للعرض
     *
     * @param int $id
     * @return array
     */
    public function findById($id): array
    {
        $payment = Payment::with([
            'guardian',
            'receivedBy',
            'verifiedBy',
            'allocations.invoice.child',
        ])->findOrFail($id);

        $this->pageTitle(__('تفاصيل سند القبض') . ' ' . $payment->payment_number);
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('سندات القبض'), 'system.payment.index');
        $this->breadcrumb($payment->payment_number);

        $this->viewData['result'] = $payment;
        return $this->viewData;
    }

    /**
     * إحصائيات المقبوضات المالية العامة
     */
    public function getSummaryStats(): array
    {
        $totalCollected = (float) Payment::where('status', Payment::STATUS_COMPLETED)->sum('amount');
        $todayCollected = (float) Payment::where('status', Payment::STATUS_COMPLETED)
            ->whereDate('payment_date', Carbon::today())
            ->sum('amount');
        $totalRefunded  = (float) Payment::where('status', Payment::STATUS_REFUNDED)->sum('amount');

        return [
            'total_collected' => $totalCollected,
            'today_collected' => $todayCollected,
            'total_refunded'  => $totalRefunded,
        ];
    }
}
