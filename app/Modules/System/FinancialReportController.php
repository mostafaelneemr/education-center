<?php

namespace App\Modules\System;

use App\Services\FinancialReportService;
use Illuminate\Http\Request;

/**
 * متحكم التقارير المالية والإحصائيات (FinancialReportController)
 *
 * مسؤول عن تقديم لوحة المؤشرات المالية للمركز:
 * - تقارير الفواتير والمتحصلات.
 * - تقارير أعمار الديون والمبالغ المتأخرة.
 * - التوزيع الإحصائي لوسائل الدفع.
 */
class FinancialReportController extends SystemController
{
    protected $reportService;

    public function __construct(FinancialReportService $reportService)
    {
        parent::__construct();
        $this->reportService = $reportService;
    }

    public function index(Request $request)
    {
        return $this->view('finance.reports', $this->reportService->getDashboardData($request->all()));
    }
}
