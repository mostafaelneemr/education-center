<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * خدمة التقارير المالية والإحصائيات (FinancialReportService)
 *
 * تتولى هذه الخدمة تجميع وعرض المؤشرات المالية الأساسية للإدارة:
 * 1. إجمالي المبالغ المفوترة (Total Invoiced).
 * 2. إجمالي المتحصلات النقدية والبنكية (Total Collections).
 * 3. الأرصدة المدينة المستحقة (Outstanding Receivables).
 * 4. أعمار الديون (Aging of Accounts Receivable) مقسمة لشرائح زمنية:
 *    - ديون جارية (Current / Not Overdue)
 *    - متأخرة من 1 إلى 30 يوماً
 *    - متأخرة من 31 إلى 60 يوماً
 *    - متأخرة أكثر من 60 يوماً
 * 5. توزيع المتحصلات حسب وسيلة الدفع (Cash, Transfer, POS, Cheque).
 */
class FinancialReportService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * إعداد لوحة مؤشرات التقارير المالية
     *
     * @param array $filters فلاتر التاريخ (from_date, to_date)
     * @return array
     */
    public function getDashboardData(array $filters = []): array
    {
        $this->pageTitle(__('التقارير المالية والتحصيلات'));
        $this->breadcrumb(__('النظام المالي'));
        $this->breadcrumb(__('التقارير'), 'system.finance.reports');

        $fromDate = $filters['from_date'] ?? null;
        $toDate   = $filters['to_date'] ?? null;

        // 1. استعلام الفواتير مع تطبيق النطاق الزمني
        $invoiceQuery = Invoice::whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID]);
        if ($fromDate) {
            $invoiceQuery->whereDate('issue_date', '>=', $fromDate);
        }
        if ($toDate) {
            $invoiceQuery->whereDate('issue_date', '<=', $toDate);
        }

        $totalInvoiced = (float) (clone $invoiceQuery)->sum('total_amount');
        $totalPaidOnInvoices = (float) (clone $invoiceQuery)->sum('paid_amount');
        $totalBalanceDue = (float) (clone $invoiceQuery)->sum('balance_due');
        $invoicesCount = (clone $invoiceQuery)->count();

        // 2. استعلام المقبوضات المكتملة
        $paymentQuery = Payment::where('status', Payment::STATUS_COMPLETED);
        if ($fromDate) {
            $paymentQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate) {
            $paymentQuery->whereDate('payment_date', '<=', $toDate);
        }

        $totalCollected = (float) (clone $paymentQuery)->sum('amount');
        $paymentsCount  = (clone $paymentQuery)->count();

        // 3. توزيع المدفوعات حسب طريقة الدفع
        $byMethodRaw = (clone $paymentQuery)
            ->select('payment_method', DB::raw('SUM(amount) as total_amount'), DB::raw('COUNT(id) as count'))
            ->groupBy('payment_method')
            ->get();

        $collectionsByMethod = [];
        foreach ($byMethodRaw as $row) {
            $collectionsByMethod[$row->payment_method] = [
                'total' => (float) $row->total_amount,
                'count' => (int) $row->count,
            ];
        }

        // 4. تقرير أعمار الديون والفواتير المتأخرة (Accounts Receivable Aging)
        $today = Carbon::today();
        $unpaidInvoices = Invoice::whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIALLY_PAID, Invoice::STATUS_OVERDUE])
            ->where('balance_due', '>', 0)
            ->get();

        $aging = [
            'current'      => 0.00, // لم تستحق بعد
            'days_1_30'    => 0.00, // متأخرة 1-30 يوم
            'days_31_60'   => 0.00, // متأخرة 31-60 يوم
            'days_over_60' => 0.00, // متأخرة أكثر من 60 يوم
        ];

        foreach ($unpaidInvoices as $inv) {
            $balance = (float) $inv->balance_due;
            if (!$inv->due_date || Carbon::parse($inv->due_date)->gte($today)) {
                $aging['current'] += $balance;
            } else {
                $daysOverdue = Carbon::parse($inv->due_date)->diffInDays($today);
                if ($daysOverdue <= 30) {
                    $aging['days_1_30'] += $balance;
                } elseif ($daysOverdue <= 60) {
                    $aging['days_31_60'] += $balance;
                } else {
                    $aging['days_over_60'] += $balance;
                }
            }
        }

        // 5. استردادات المدفوعات (Refunds)
        $totalRefunded = (float) Payment::where('status', Payment::STATUS_REFUNDED)->sum('amount');

        $this->viewData['report'] = [
            'total_invoiced'        => $totalInvoiced,
            'total_paid_invoices'   => $totalPaidOnInvoices,
            'total_balance_due'     => $totalBalanceDue,
            'invoices_count'        => $invoicesCount,
            'total_collected'       => $totalCollected,
            'payments_count'        => $paymentsCount,
            'total_refunded'        => $totalRefunded,
            'collections_by_method' => $collectionsByMethod,
            'aging'                 => $aging,
            'filters'               => [
                'from_date' => $fromDate,
                'to_date'   => $toDate,
            ],
        ];

        return $this->viewData;
    }
}
