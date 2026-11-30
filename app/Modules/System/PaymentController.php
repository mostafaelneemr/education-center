<?php

namespace App\Modules\System;

use App\Http\Requests\PaymentFormRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * متحكم سندات القبض والمدفوعات (PaymentController)
 *
 * مسؤول عن:
 * - عرض سجلات المقبوضات والبحث المتقدم.
 * - تسجيل سند قبض جديد وتوزيعه على الفواتير.
 * - استعراض تفاصيل السند وسجل التخصيصات.
 * - طباعة إيصال السند المالي الرسمي (Receipt).
 * - إلغاء واسترداد سندات القبض (Payment Reversal).
 */
class PaymentController extends SystemController
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        parent::__construct();
        $this->paymentService = $paymentService;
    }

    /**
     * قائمة سندات القبض
     */
    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->paymentService->loadDataTableData($request);
        }
        return $this->view('payment.index', $this->paymentService->loadViewData());
    }

    /**
     * شاشة تسجيل سند قبض جديد
     */
    public function create(Request $request)
    {
        return $this->view('payment.create', $this->paymentService->create($request->guardian_id, $request->invoice_id));
    }

    /**
     * حفظ وتأكيد سند القبض
     */
    public function store(PaymentFormRequest $request)
    {
        $result = $this->paymentService->recordPayment($request->validated());

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.payment.show', $result['data']->id)]
            );
        }

        return $this->fail($result['message']);
    }

    /**
     * تفاصيل سند القبض
     */
    public function show($id)
    {
        return $this->view('payment.show', $this->paymentService->findById($id));
    }

    /**
     * طباعة إيصال سند القبض
     */
    public function receipt($id)
    {
        $data = $this->paymentService->findById($id);
        return view('system.payment.receipt', $data);
    }

    /**
     * عكس / استرداد سند القبض وإرجاع الأرصدة للفواتير
     */
    public function reverse(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => __('يرجى ذكر سبب استرداد أو عكس سند القبض.'),
        ]);

        $payment = Payment::findOrFail($id);
        $result = $this->paymentService->reversePayment($payment, $request->reason);

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }

    /**
     * جلب الفواتير المستحقة لولي أمر معين لتسهيل عملية التخصيص عبر Ajax
     */
    public function getPendingInvoices(Request $request)
    {
        $guardianId = $request->guardian_id;
        if (!$guardianId) {
            return response()->json([]);
        }

        $invoices = Invoice::with('child')
            ->where('guardian_id', $guardianId)
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIALLY_PAID, Invoice::STATUS_OVERDUE])
            ->where('balance_due', '>', 0)
            ->orderBy('due_date', 'asc')
            ->get();

        return response()->json($invoices);
    }
}
