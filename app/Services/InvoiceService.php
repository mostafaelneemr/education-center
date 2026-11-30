<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\FeePackageAddon;
use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Carbon\Carbon;
use Datatables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * خدمة إدارة الفواتير المالية (InvoiceService)
 *
 * تتولى هذه الخدمة تنفيذ كافة العمليات التجارية والمالية المتعلقة بالفواتير:
 * 1. إنشاء الفواتير اليدوية والآلية (عبر الاشتراكات) بحسابات دقيقة على الخادم.
 * 2. الحفاظ على نسخة طبق الأصل (Immutable Snapshot) من الأسعار وبنود التعاقد وقت الإصدار.
 * 3. منع تكرار إصدار الفواتير لنفس استحقاق الاشتراك الدراسي (Idempotency).
 * 4. إدارة دورة حياة الفاتورة (إصدار، تحديث، إلغاء، وإعادة احتساب الأرصدة).
 * 5. توفير بيانات العرض والطباعة وسجلات الجداول التفاعلية (DataTables).
 */
class InvoiceService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * إعداد بيانات شاشة قائمة الفواتير
     *
     * @return array
     */
    public function loadViewData(): array
    {
        $this->pageTitle(__('الفواتير المالية'));
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('الفواتير'), 'system.invoice.index');

        $this->tableColumns([
            __('رقم الفاتورة'),
            __('الطالب'),
            __('ولي الأمر'),
            __('تاريخ الإصدار'),
            __('تاريخ الاستحقاق'),
            __('الإجمالي'),
            __('المدفوع'),
            __('المتبقي'),
            __('الحالة'),
            __('الخيارات'),
        ]);

        $this->jsColumns([
            'invoice_number' => 'invoice_number',
            'child'          => 'child',
            'guardian'       => 'guardian',
            'issue_date'     => 'issue_date',
            'due_date'       => 'due_date',
            'total_amount'   => 'total_amount',
            'paid_amount'    => 'paid_amount',
            'balance_due'    => 'balance_due',
            'status'         => 'status',
            'action'         => 'action',
        ]);

        return $this->retunData;
    }

    /**
     * تجهيز بيانات الفواتير لجدول الـ DataTable مع دعم الفلاتر والبحث
     *
     * @param Request|null $request
     * @return mixed
     */
    public function loadDataTableData(?Request $request = null)
    {
        $request = $request ?: request();

        $query = Invoice::with(['child', 'guardian', 'subscription'])
            ->select('invoices.*');

        // تطبيق الفلاتر عند توفرها في الطلب
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('child_id')) {
            $query->where('child_id', $request->child_id);
        }
        if ($request->filled('guardian_id')) {
            $query->where('guardian_id', $request->guardian_id);
        }
        if ($request->filled('subscription_id')) {
            $query->where('subscription_id', $request->subscription_id);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('issue_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('issue_date', '<=', $request->to_date);
        }

        return Datatables::eloquent($query)
            ->editColumn('invoice_number', function ($data) {
                return '<a href="' . route('system.invoice.show', $data->id) . '" class="fw-bold text-primary">'
                    . e($data->invoice_number) . '</a>';
            })
            ->addColumn('child', function ($data) {
                return $data->child ? e($data->child->full_name) : '-';
            })
            ->addColumn('guardian', function ($data) {
                return $data->guardian ? e($data->guardian->full_name) : '-';
            })
            ->editColumn('issue_date', function ($data) {
                return $data->issue_date ? $data->issue_date->format('Y-m-d') : '-';
            })
            ->editColumn('due_date', function ($data) {
                return $data->due_date ? $data->due_date->format('Y-m-d') : '-';
            })
            ->editColumn('total_amount', function ($data) {
                return number_format($data->total_amount, 2);
            })
            ->editColumn('paid_amount', function ($data) {
                return number_format($data->paid_amount, 2);
            })
            ->editColumn('balance_due', function ($data) {
                $cls = $data->balance_due > 0 ? 'text-danger fw-bold' : 'text-success';
                return '<span class="' . $cls . '">' . number_format($data->balance_due, 2) . '</span>';
            })
            ->editColumn('status', function ($data) {
                return $this->renderStatusBadge($data->status);
            })
            ->addColumn('action', function ($data) {
                $btns = '<div class="btn-group">';
                $btns .= '<a href="' . route('system.invoice.show', $data->id) . '" class="btn btn-sm btn-info" title="' . __('عرض') . '"><i class="fa fa-eye"></i></a>';
                $btns .= '<a href="' . route('system.invoice.print', $data->id) . '" target="_blank" class="btn btn-sm btn-secondary" title="' . __('طباعة') . '"><i class="fa fa-print"></i></a>';
                if ($data->canAcceptPayment()) {
                    $btns .= '<a href="' . route('system.payment.create', ['invoice_id' => $data->id, 'guardian_id' => $data->guardian_id]) . '" class="btn btn-sm btn-success" title="' . __('سداد') . '"><i class="fa fa-money"></i></a>';
                }
                if ($data->canBeCancelled()) {
                    $btns .= '<button type="button" class="btn btn-sm btn-danger cancel-invoice-btn" data-id="' . $data->id . '" title="' . __('إلغاء') . '"><i class="fa fa-times"></i></button>';
                }
                $btns .= '</div>';
                return $btns;
            })
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * تحويل كود حالة الفاتورة إلى شارة HTML منسقة وواضحة للمستخدم
     *
     * @param string $status
     * @return string
     */
    protected function renderStatusBadge(string $status): string
    {
        switch ($status) {
            case Invoice::STATUS_PAID:
                return '<span class="badge badge-success">' . __('مسددة بالكامل') . '</span>';
            case Invoice::STATUS_PARTIALLY_PAID:
                return '<span class="badge badge-warning">' . __('مسددة جزئياً') . '</span>';
            case Invoice::STATUS_UNPAID:
                return '<span class="badge badge-primary">' . __('غير مسددة') . '</span>';
            case Invoice::STATUS_OVERDUE:
                return '<span class="badge badge-danger">' . __('متأخرة السداد') . '</span>';
            case Invoice::STATUS_CANCELLED:
                return '<span class="badge badge-secondary">' . __('ملغاة') . '</span>';
            case Invoice::STATUS_DRAFT:
                return '<span class="badge badge-light">' . __('مسودة') . '</span>';
            default:
                return '<span class="badge badge-info">' . e($status) . '</span>';
        }
    }

    /**
     * إنشاء فاتورة مالية جديدة مع احتساب إجمالياتها بالكامل على الخادم (Server-Side Calculation)
     *
     * خطوات العملية:
     * 1. فتح معاملة قاعدة بيانات ذرية (Database Transaction).
     * 2. توليد رقم فاتورة تسلسلي فريد ومحمي من التزامن عبر generateUniqueInvoiceNumber().
     * 3. تكرار بنود الفاتورة وحساب الخصم والضريبة والإجمالي لكل بند بدقة عشرية آمنة (BC Math / Round).
     * 4. تجميع الإجماليات وتعيين رصيد الاستحقاق الابتدائي (balance_due = total_amount).
     * 5. حفظ سجل الفاتورة وسجلات البنود دفعة واحدة.
     *
     * @param array $data بيانات الفاتورة وبنودها
     * @param int|null $userId معرف الموظف الذي قام بالإنشاء
     * @return array مصفوفة النتيجة (status, data, message)
     */
    public function createInvoice(array $data, ?int $userId = null): array
    {
        DB::beginTransaction();
        try {
            $userId = $userId ?: (auth('user')->id() ?: (auth()->id() ?: null));

            // توليد رقم الفاتورة الفريد المحمي بقفل قاعدة البيانات
            $invoiceNumber = Invoice::generateUniqueInvoiceNumber(
                isset($data['issue_date']) ? (int) date('Y', strtotime($data['issue_date'])) : null
            );

            // إنشاء رأس الفاتورة
            $invoice = new Invoice();
            $invoice->invoice_number    = $invoiceNumber;
            $invoice->child_id          = $data['child_id'];
            $invoice->guardian_id       = $data['guardian_id'];
            $invoice->subscription_id   = $data['subscription_id'] ?? null;
            $invoice->issue_date        = $data['issue_date'] ?? date('Y-m-d');
            $invoice->due_date          = $data['due_date'] ?? date('Y-m-d', strtotime('+7 days'));
            $invoice->period_start_date = $data['period_start_date'] ?? null;
            $invoice->period_end_date   = $data['period_end_date'] ?? null;
            $invoice->status            = $data['status'] ?? Invoice::STATUS_UNPAID;
            $invoice->notes             = $data['notes'] ?? null;
            $invoice->created_by_user_id = $userId;
            $invoice->paid_amount       = 0.00;
            $invoice->subtotal          = 0.00;
            $invoice->discount_amount   = 0.00;
            $invoice->tax_amount        = 0.00;
            $invoice->total_amount      = 0.00;
            $invoice->balance_due       = 0.00;
            $invoice->save();

            // معالجة بنود الفاتورة وحساب قيمها على الخادم
            $subtotalSum = 0.00;
            $discountSum = 0.00;
            $taxSum = 0.00;
            $totalSum = 0.00;

            foreach ($data['items'] as $itemData) {
                $unitPrice = floatval($itemData['unit_price'] ?? 0.0);
                $qty = floatval($itemData['quantity'] ?? 1.0);
                $disc = floatval($itemData['discount_amount'] ?? 0.0);
                $taxRate = floatval($itemData['tax_rate'] ?? 0.0);

                // حساب مبالغ البند بدقة عشرية
                $calc = InvoiceItem::calculateAmounts($unitPrice, $qty, $disc, $taxRate);

                $item = new InvoiceItem();
                $item->invoice_id      = $invoice->id;
                $item->fee_plan_id     = $itemData['fee_plan_id'] ?? null;
                $item->addon_id        = $itemData['addon_id'] ?? null;
                $item->item_type       = $itemData['item_type'] ?? InvoiceItem::TYPE_OTHER;
                $item->description_ar  = $itemData['description_ar'];
                $item->description_en  = $itemData['description_en'] ?? $itemData['description_ar'];
                $item->quantity        = $qty;
                $item->unit_price      = $unitPrice;
                $item->discount_amount = $calc['discount_amount'];
                $item->tax_rate        = $taxRate;
                $item->tax_amount      = $calc['tax_amount'];
                $item->total_amount    = $calc['total_amount'];
                $item->save();

                $subtotalSum += ($unitPrice * $qty);
                $discountSum += $calc['discount_amount'];
                $taxSum += $calc['tax_amount'];
                $totalSum += $calc['total_amount'];
            }

            // تحديث الإجماليات النهائية في رأس الفاتورة
            $invoice->subtotal        = round($subtotalSum, 2);
            $invoice->discount_amount = round($discountSum, 2);
            $invoice->tax_amount      = round($taxSum, 2);
            $invoice->total_amount    = round($totalSum, 2);
            $invoice->balance_due     = round($totalSum, 2);

            // التحقق من تاريخ الاستحقاق لتحديد الحالة الأولية بدقة
            if (Carbon::parse($invoice->due_date)->isPast() && $invoice->total_amount > 0) {
                $invoice->status = Invoice::STATUS_OVERDUE;
            } else {
                $invoice->status = Invoice::STATUS_UNPAID;
            }

            $invoice->save();

            DB::commit();

            // إطلاق إشعار الفاتورة آلياً لولي الأمر بعد التأكيد
            try {
                app(\App\Services\AutomatedNotificationTriggerService::class)->onInvoiceIssued($invoice);
            } catch (\Throwable $notifEx) {
                report($notifEx);
            }

            return [
                'status'  => true,
                'data'    => $invoice->fresh(['items', 'child', 'guardian']),
                'message' => __('تم إصدار الفاتورة رقم :number بنجاح بمبلغ إجمالي :amount.', [
                    'number' => $invoice->invoice_number,
                    'amount' => number_format($invoice->total_amount, 2),
                ]),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('فشل إنشاء الفاتورة: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * توليد فاتورة مالية مباشرة من اشتراك دراسي (Subscription Invoice Generation)
     *
     * قواعد العمل الصارمة المطبقة:
     * 1. تجميد السعر التعاقدي (Contractual Price Snapshot):
     *    يتم استخدام السعر المتفق عليه في الاشتراك ($subscription->agreed_price)
     *    وليس السعر الحالي لكتالوج الباقة، لحماية حقوق المستفيدين من التغييرات اللاحقة.
     * 2. منع تكرار إصدار الفواتير لنفس الاشتراك (Idempotency):
     *    يتم فحص الفواتير السابقة غير الملغاة للاشتراك، وفي حال وجود فاتورة قائمة لا يتم إنشاء فاتورة مكررة.
     * 3. تضمين الخدمات والرسوم الإضافية التابعة للاشتراك (Addons) كبنود مستقلة في الفاتورة.
     * 4. الحفاظ على استقلالية الحالة التشغيلية للاشتراك (Active/Suspended) عن الحالة المالية (Unpaid/Paid).
     *
     * @param ChildSubscription $subscription
     * @param array $options خيارات إضافية (تاريخ الاستحقاق، شروط إضافية)
     * @param int|null $userId
     * @return array
     */
    public function createFromSubscription(ChildSubscription $subscription, array $options = [], ?int $userId = null): array
    {
        // 1. التحقق من عدم وجود فاتورة غير ملغاة مسبقاً لنفس الاشتراك (صمام الأمان ضد التكرار)
        $allowMultiple = $options['allow_multiple'] ?? false;
        if (!$allowMultiple) {
            $existingInvoice = Invoice::where('subscription_id', $subscription->id)
                ->whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])
                ->first();

            if ($existingInvoice) {
                return [
                    'status'   => true,
                    'data'     => $existingInvoice,
                    'message'  => __('توجد فاتورة مصدرة بالفعل لهذا الاشتراك برقم :number.', ['number' => $existingInvoice->invoice_number]),
                    'existing' => true,
                ];
            }
        }

        // تحميل العلاقات الضرورية
        $subscription->loadMissing(['child', 'guardian', 'feePlan', 'addons.addon']);

        $plan = $subscription->feePlan;
        if (!$plan) {
            return [
                'status'  => false,
                'message' => __('خطة الرسوم المرتبطة بهذا الاشتراك غير موجودة.'),
            ];
        }

        // تحديد ولي الأمر المسؤول (من الاشتراك أو من علاقات الطفل)
        $guardianId = $subscription->guardian_id;
        if (!$guardianId && $subscription->child && $subscription->child->guardians->isNotEmpty()) {
            $primaryGuardian = $subscription->child->guardians->firstWhere('pivot.is_primary', true)
                ?: $subscription->child->guardians->first();
            $guardianId = $primaryGuardian->id;
        }

        if (!$guardianId) {
            return [
                'status'  => false,
                'message' => __('لا يمكن إصدار فاتورة بدون تحديد ولي أمر مسؤول مالياً.'),
            ];
        }

        // تجهيز بنود الفاتورة: البند الأساسي يمثل قيمة الاشتراك المتفق عليها
        $items = [];
        $planPrice = floatval($subscription->agreed_price);

        $items[] = [
            'item_type'       => InvoiceItem::TYPE_PLAN_FEE,
            'fee_plan_id'     => $plan->id,
            'description_ar'  => __('اشتراك دراسي: :plan', ['plan' => $plan->name_ar]),
            'description_en'  => 'Tuition/Subscription: ' . $plan->name_en,
            'quantity'        => 1.0,
            'unit_price'      => $planPrice,
            'discount_amount' => 0.00,
            'tax_rate'        => \App\Support\CenterProfile::vatRate(), // ضريبة القيمة المضافة حسب دولة المنشأة
        ];

        // إضافة الخدمات الإضافية التابعة للاشتراك إن وجدت
        if ($subscription->addons && $subscription->addons->isNotEmpty()) {
            foreach ($subscription->addons as $subAddon) {
                if ($subAddon->addon) {
                    $items[] = [
                        'item_type'       => InvoiceItem::TYPE_ADDON_FEE,
                        'addon_id'        => $subAddon->addon_id,
                        'description_ar'  => __('خدمة إضافية: :addon', ['addon' => $subAddon->addon->name_ar]),
                        'description_en'  => 'Add-on: ' . $subAddon->addon->name_en,
                        'quantity'        => 1.0,
                        'unit_price'      => floatval($subAddon->agreed_price ?: $subAddon->addon->default_amount),
                        'discount_amount' => 0.00,
                        'tax_rate'        => $subAddon->addon->is_taxable ? floatval($subAddon->addon->tax_rate) : 0.00,
                    ];
                }
            }
        }

        // تواريخ الفاتورة
        $issueDate = $options['issue_date'] ?? date('Y-m-d');
        $dueDate   = $options['due_date'] ?? Carbon::parse($issueDate)->addDays(7)->toDateString();

        $invoiceData = [
            'child_id'          => $subscription->child_id,
            'guardian_id'       => $guardianId,
            'subscription_id'   => $subscription->id,
            'issue_date'        => $issueDate,
            'due_date'          => $dueDate,
            'period_start_date' => $subscription->start_date ? $subscription->start_date->toDateString() : null,
            'period_end_date'   => $subscription->end_date ? $subscription->end_date->toDateString() : null,
            'notes'             => $options['notes'] ?? __('فاتورة تلقائية لاشتراك الطالب :child', ['child' => $subscription->child->full_name ?? '']),
            'items'             => $items,
        ];

        return $this->createInvoice($invoiceData, $userId);
    }

    /**
     * إلغاء الفاتورة المالية بصورة آمنة ومعتمدة
     *
     * قواعد الإلغاء:
     * - لا يمكن إلغاء فاتورة تم سداد أي جزء منها إلا بعد عكس سندات القبض أولاً.
     * - تحديث حالة الفاتورة إلى "cancelled" وإثبات سبب الإلغاء في الملاحظات مع اسم الموظف والتاريخ.
     *
     * @param Invoice|int $invoice
     * @param string $reason سبب الإلغاء
     * @param int|null $userId الموظف المسؤول
     * @return array
     */
    public function cancelInvoice($invoice, string $reason, ?int $userId = null): array
    {
        $invoiceObj = $invoice instanceof Invoice ? $invoice : Invoice::findOrFail($invoice);

        if (!$invoiceObj->canBeCancelled()) {
            return [
                'status'  => false,
                'message' => __('لا يمكن إلغاء الفاتورة نظراً لوجود مبالغ مسددة عليها. يجب عكس سندات القبض أولاً.'),
            ];
        }

        DB::beginTransaction();
        try {
            $invoiceObj->status = Invoice::STATUS_CANCELLED;
            $note = "\n[" . date('Y-m-d H:i') . "] تم إلغاء الفاتورة. السبب: " . $reason;
            $invoiceObj->notes = trim($invoiceObj->notes . $note);
            $invoiceObj->save();

            DB::commit();

            return [
                'status'  => true,
                'data'    => $invoiceObj,
                'message' => __('تم إلغاء الفاتورة رقم :number بنجاح.', ['number' => $invoiceObj->invoice_number]),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('حدث خطأ أثناء إلغاء الفاتورة: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * جلب الفاتورة مع كافة بياناتها التفصيلية لشاشات العرض والطباعة
     *
     * @param int $id
     * @return array
     */
    public function findById($id): array
    {
        $invoice = Invoice::with([
            'child',
            'guardian',
            'subscription.feePlan',
            'items.feePlan',
            'items.addon',
            'paymentAllocations.payment.receivedBy',
            'createdBy',
        ])->findOrFail($id);

        $this->pageTitle(__('تفاصيل الفاتورة') . ' ' . $invoice->invoice_number);
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('الفواتير'), 'system.invoice.index');
        $this->breadcrumb($invoice->invoice_number);

        $this->viewData['result'] = $invoice;
        return $this->viewData;
    }

    /**
     * تجهيز بيانات شاشة إنشاء الفاتورة الجديدة
     *
     * @param int|null $childId
     * @return array
     */
    public function create(?int $childId = null): array
    {
        $this->pageTitle(__('إصدار فاتورة مالية جديدة'));
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('الفواتير'), 'system.invoice.index');
        $this->breadcrumb(__('إصدار جديد'));

        $this->viewData['children'] = Child::current()->orderBy('first_name_ar')->get();
        $this->viewData['guardians'] = Guardian::where('status', 'active')->orderBy('first_name_ar')->get();
        $this->viewData['addons'] = FeePackageAddon::active()->orderBy('name_ar')->get();
        $this->viewData['feePlans'] = FeePlan::where('is_active', true)->orderBy('name_ar')->get();
        $this->viewData['selectedChildId'] = $childId;

        return $this->viewData;
    }

    /**
     * إحصائيات وملخص الفواتير المالية العامة
     *
     * @return array
     */
    public function getSummaryStats(): array
    {
        $totalInvoiced = (float) Invoice::whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])->sum('total_amount');
        $totalPaid     = (float) Invoice::whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])->sum('paid_amount');
        $totalBalance  = (float) Invoice::whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])->sum('balance_due');
        $overdueCount  = Invoice::overdue()->count();
        $unpaidCount   = Invoice::unpaid()->count();

        return [
            'total_invoiced' => $totalInvoiced,
            'total_paid'     => $totalPaid,
            'total_balance'  => $totalBalance,
            'overdue_count'  => $overdueCount,
            'unpaid_count'   => $unpaidCount,
        ];
    }
}
