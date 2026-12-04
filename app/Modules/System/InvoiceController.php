<?php

namespace App\Modules\System;

use App\Http\Requests\InvoiceFormRequest;
use App\Models\ChildSubscription;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

/**
 * متحكم الفواتير المالية (InvoiceController)
 *
 * مسؤول عن استقبال ومعالجة طلبات المستخدمين المتعلقة بالفواتير المالية:
 * - عرض قائمة الفواتير والبحث والتصفية وجداول البيانات (DataTables).
 * - إصدار فواتير يدوية وفواتير آلية من الاشتراكات الدراسية.
 * - استعراض تفاصيل الفاتورة وطباعتها بصيغة ملائمة للمتصفح والطابعات.
 * - إلغاء الفواتير غير المسددة مع توثيق الأسباب.
 */
class InvoiceController extends SystemController
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        parent::__construct();
        $this->invoiceService = $invoiceService;
    }

    /**
     * عرض قائمة الفواتير المالية
     */
    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->invoiceService->loadDataTableData($request);
        }
        return $this->view('invoice.index', $this->invoiceService->loadViewData());
    }

    /**
     * شاشة إصدار فاتورة جديدة
     */
    public function create(Request $request)
    {
        return $this->view('invoice.create', $this->invoiceService->create($request->child_id));
    }

    /**
     * جلب ولي الأمر المسؤول والمجموعات النشطة وأسعارها للطالب لتسهيل إصدار الفاتورة
     */
    public function studentBillingInfo(Request $request)
    {
        $childId = (int) $request->input('child_id');
        if (!$childId) {
            return response()->json(['primary_guardian_id' => null, 'enrollments' => []]);
        }

        $student = \App\Models\Child::with([
            'guardians',
            'groupEnrollments' => fn ($q) => $q->where('status', 'active')->with(['group.subject', 'group.teacher']),
        ])->find($childId);

        if (!$student) {
            return response()->json(['primary_guardian_id' => null, 'enrollments' => []]);
        }

        $primaryGuardian = $student->guardians
            ->sortByDesc(fn ($g) => ((int) ($g->pivot->is_financial_sponsor ?? 0) * 2) + (int) ($g->pivot->is_primary ?? 0))
            ->first();

        $billingTypes = \App\Models\GroupEnrollment::BILLING_TYPES;
        $enrollments = $student->groupEnrollments
            ->filter(fn ($e) => $e->group !== null)
            ->map(function ($e) use ($billingTypes) {
                $price = $e->group->priceFor($e->billing_type);
                return [
                    'enrollment_id' => $e->id,
                    'group_id'      => $e->study_group_id,
                    'group_name'    => $e->group->name_ar,
                    'subject_name'  => $e->group->subject->name_ar ?? '',
                    'teacher_name'  => $e->group->teacher->name ?? '',
                    'billing_type'  => $e->billing_type,
                    'billing_label' => $billingTypes[$e->billing_type] ?? $e->billing_type,
                    'price'         => $price !== null ? round((float) $price, 2) : 0.0,
                ];
            })
            ->values();

        return response()->json([
            'primary_guardian_id' => $primaryGuardian?->id,
            'enrollments'         => $enrollments,
        ]);
    }

    /**
     * حفظ وتأكيد إصدار الفاتورة المالية
     */
    public function store(InvoiceFormRequest $request)
    {
        $result = $this->invoiceService->createInvoice($request->validated());

        if ($result['status']) {
            return $this->respondSuccess($request, $result['message'], route('system.invoice.show', $result['data']->id));
        }

        return $this->respondFail($request, $result['message']);
    }

    /**
     * عرض تفاصيل الفاتورة وبنودها وسجل سدادها
     */
    public function show($id)
    {
        return $this->view('invoice.show', $this->invoiceService->findById($id));
    }

    /**
     * طباعة الفاتورة المالية
     */
    public function print($id)
    {
        $data = $this->invoiceService->findById($id);
        return view('system.invoice.print', $data);
    }

    /**
     * إصدار فاتورة من اشتراك دراسي قائم
     */
    public function createFromSubscription(Request $request, $subscriptionId)
    {
        $subscription = ChildSubscription::findOrFail($subscriptionId);
        $result = $this->invoiceService->createFromSubscription($subscription, $request->all());

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.invoice.show', $result['data']->id)]
            );
        }

        return $this->fail($result['message']);
    }

    /**
     * إلغاء الفاتورة المالية
     */
    public function cancel(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => __('يرجى ذكر سبب إلغاء الفاتورة.'),
        ]);

        $invoice = Invoice::findOrFail($id);
        $result = $this->invoiceService->cancelInvoice($invoice, $request->reason);

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }
}
