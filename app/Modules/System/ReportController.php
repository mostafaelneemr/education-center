<?php

namespace App\Modules\System;

use App\Http\Requests\ReportFilterRequest;
use App\Services\ReportService;
use Illuminate\Http\Request;

/**
 * وحدة التحكم بالتقارير المركزية (ReportController)
 *
 * تتولى هذه الوحدة إدارة واجهات واستعلامات التقارير الرسمية الستة في النظام:
 * 1. تقرير الطلاب والتسجيل (Student & Enrollment Report).
 * 2. تقرير الحضور والغياب (Attendance Report).
 * 3. تقرير الاشتراكات والباقات (Subscription Report).
 * 4. تقرير الفواتير والذمم المدينة (Financial & Invoices Report).
 * 5. تقرير سندات القبض والتحصيلات (Collection & Payment Report).
 * 6. تقرير الملخص التنفيذي للإدارة (Management Summary Report).
 *
 * كما تدعم تصدير البيانات إلى ملفات CSV المعقمة ضد حقن المعادلات مع حفظ معاملات الفلترة.
 */
class ReportController extends SystemController
{
    protected ReportService $reportService;

    public function __construct(Request $request, ReportService $reportService)
    {
        parent::__construct();
        $this->reportService = $reportService;
    }

    /**
     * مركز التقارير الموحد (Reporting Hub)
     */
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = __('مركز التقارير الموحد');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Home'), 'url' => url('system')],
            ['text' => __('Reports Hub')],
        ];

        return $this->view('reports.index', $this->viewData);
    }

    /**
     * 1. تقرير الطلاب والتسجيلات
     */
    public function students(ReportFilterRequest $request)
    {
        $this->viewData['pageTitle'] = __('تقرير الطلاب والتسجيل الأكاديمي');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Home'), 'url' => url('system')],
            ['text' => __('Reports Hub'), 'url' => route('system.reports.index')],
            ['text' => __('Student & Enrollment Report')],
        ];

        $filters = $request->validated();
        $data = $this->reportService->getStudentEnrollmentReport($filters);

        $this->viewData = array_merge($this->viewData, $data);

        return $this->view('reports.students', $this->viewData);
    }

    /**
     * 2. تقرير الحضور والغياب
     */
    public function attendance(ReportFilterRequest $request)
    {
        $this->viewData['pageTitle'] = __('تقرير الحضور والغياب والتحركات');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Home'), 'url' => url('system')],
            ['text' => __('Reports Hub'), 'url' => route('system.reports.index')],
            ['text' => __('Attendance Report')],
        ];

        $filters = $request->validated();
        $data = $this->reportService->getAttendanceReport($filters);

        $this->viewData = array_merge($this->viewData, $data);

        return $this->view('reports.attendance', $this->viewData);
    }

    /**
     * 3. تقرير الاشتراكات والباقات
     */
    public function subscriptions(ReportFilterRequest $request)
    {
        $this->viewData['pageTitle'] = __('تقرير الاشتراكات والباقات التعليمية');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Home'), 'url' => url('system')],
            ['text' => __('Reports Hub'), 'url' => route('system.reports.index')],
            ['text' => __('Subscription Report')],
        ];

        $filters = $request->validated();
        $data = $this->reportService->getSubscriptionReport($filters);

        $this->viewData = array_merge($this->viewData, $data);

        return $this->view('reports.subscriptions', $this->viewData);
    }

    /**
     * 4. تقرير الفواتير والذمم المالية
     */
    public function invoices(ReportFilterRequest $request)
    {
        $this->viewData['pageTitle'] = __('تقرير الفواتير والذمم المالية');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Home'), 'url' => url('system')],
            ['text' => __('Reports Hub'), 'url' => route('system.reports.index')],
            ['text' => __('Financial & Invoices Report')],
        ];

        $filters = $request->validated();
        $data = $this->reportService->getInvoiceReport($filters);

        $this->viewData = array_merge($this->viewData, $data);

        return $this->view('reports.invoices', $this->viewData);
    }

    /**
     * 5. تقرير سندات القبض والتحصيلات
     */
    public function payments(ReportFilterRequest $request)
    {
        $this->viewData['pageTitle'] = __('تقرير سندات القبض والتحصيلات المالية');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Home'), 'url' => url('system')],
            ['text' => __('Reports Hub'), 'url' => route('system.reports.index')],
            ['text' => __('Collection & Payment Report')],
        ];

        $filters = $request->validated();
        $data = $this->reportService->getPaymentReport($filters);

        $this->viewData = array_merge($this->viewData, $data);

        return $this->view('reports.payments', $this->viewData);
    }

    /**
     * 6. تقرير الملخص الإداري الشامل
     */
    public function summary(ReportFilterRequest $request)
    {
        $this->viewData['pageTitle'] = __('تقرير الملخص التنفيذي والإداري الشامل');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Home'), 'url' => url('system')],
            ['text' => __('Reports Hub'), 'url' => route('system.reports.index')],
            ['text' => __('Executive Management Summary')],
        ];

        $filters = $request->validated();
        $data = $this->reportService->getManagementSummaryReport($filters);

        $this->viewData = array_merge($this->viewData, $data);

        return $this->view('reports.summary', $this->viewData);
    }

    /**
     * تصدير التقارير إلى ملفات CSV آمنة ومعقمة
     */
    public function export(ReportFilterRequest $request, string $type)
    {
        $filters = $request->validated();

        return match ($type) {
            'students'      => $this->reportService->exportStudentReport($filters),
            'attendance'    => $this->reportService->exportAttendanceReport($filters),
            'subscriptions' => $this->reportService->exportSubscriptionReport($filters),
            'invoices'      => $this->reportService->exportInvoiceReport($filters),
            'payments'      => $this->reportService->exportPaymentReport($filters),
            'summary'       => $this->reportService->exportManagementSummaryReport($filters),
            default         => abort(404, __('تقرير غير معروف')),
        };
    }
}
