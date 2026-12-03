<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildPickupRecord;
use App\Models\ChildSubscription;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\GroupEnrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\StudyGroup;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * خدمة لوحة المعلومات والمؤشرات الإدارية (DashboardService)
 *
 * تتولى هذه الخدمة استخراج وتجميع كافة مؤشرات الأداء الرئيسية (KPIs) للإدارة العليا:
 * 1. مؤشرات الطلاب والتسجيل (إجمالي المقيدين، المسجلين الجدد، التوزيع حسب الصفوف والفصول، اتجاه التسجيل).
 * 2. مؤشرات الحضور والغياب (الحضور، الغياب، التأخير، نسبة الحضور اليومية، التحركات والاستلام).
 * 3. مؤشرات الاشتراكات والباقات (الاشتراكات النشطة، قيد الانتهاء، المنتهية، المعلقة، الرصيد المتبقي).
 * 4. المؤشرات المالية المعتمدة (المبالغ المفوترة، التحصيلات، المديونيات، الفواتير المتأخرة، الاستردادات).
 * 5. التنبيهات التشغيلية الحية (اشتراكات تنتهي قريباً، فواتير متأخرة، درجات حرارة مرتفعة، غياب متكرر).
 *
 * ضوابط واحتياطات الأمان والنزاهة:
 * - الاعتماد بالكامل على استعلامات التجميع (Aggregates) لمنع تحميل بيانات ضخمة في الذاكرة (Memory Leaks).
 * - منع مشاكل N+1 queries عبر الربط الاستباقي (Eager Loading) واستعلامات GROUP BY الصريحة.
 * - عدم احتساب الأيام المستقبلية في نسب الحضور لمنع تشويه المؤشرات.
 * - حماية الخصوصية ومراعاة صلاحيات المستخدم المسجل قبل عرض المؤشرات المالية أو الحساسة.
 */
class DashboardService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * استخراج بيانات لوحة القيادة الشاملة بناءً على صلاحيات المستخدم والفلاتر المحددة
     *
     * @param array $filters فلاتر النطاق الزمني والتاريخ
     * @param array $userPermissions صلاحيات المستخدم الحالي لتحديد الأقسام المسموح بعرضها
     * @return array مصفوفة تحتوي على كافة بيانات وأقسام لوحة التحكم
     */
    public function getDashboardMetrics(array $filters = [], array $userPermissions = []): array
    {
        $metrics = [
            'period' => [
                'date'      => $filters['date'] ?? Carbon::today()->toDateString(),
                'from_date' => $filters['from_date'] ?? Carbon::today()->startOfMonth()->toDateString(),
                'to_date'   => $filters['to_date'] ?? Carbon::today()->toDateString(),
            ],
            'students'      => null,
            'attendance'    => null,
            'subscriptions' => null,
            'finance'       => null,
            'alerts'        => [],
        ];

        // 1. مؤشرات الطلاب والتسجيل - تتطلب صلاحية عرض الطلاب أو المجموعات أو التسجيل
        $canViewStudents = empty($userPermissions) ||
            userCan('system.center.students.index') ||
            userCan('system.center.groups.index') ||
            userCan('system.child.index') ||
            userCan('system.enrollment.index');

        if ($canViewStudents) {
            $metrics['students'] = $this->getStudentMetrics($metrics['period']);
        }

        // 2. مؤشرات الحضور والغياب - تتطلب صلاحية عرض الحضور
        $canViewAttendance = empty($userPermissions) ||
            userCan('system.attendance.daily') ||
            userCan('system.attendance.index') ||
            userCan('system.attendance.history');

        if ($canViewAttendance) {
            $metrics['attendance'] = $this->getAttendanceMetrics($metrics['period']['date']);
        }

        // 3. مؤشرات الاشتراكات والباقات - تتطلب صلاحية عرض الاشتراكات
        $canViewSubscriptions = empty($userPermissions) ||
            userCan('system.child-subscription.index') ||
            userCan('system.subscription-plan.index');

        if ($canViewSubscriptions) {
            $metrics['subscriptions'] = $this->getSubscriptionMetrics();
        }

        // 4. المؤشرات المالية - تتطلب صلاحية مالية صريحة (فواتير، مقبوضات أو تقارير مالية)
        $canViewFinance = empty($userPermissions) ||
            userCan('system.invoice.index') ||
            userCan('system.finance.reports') ||
            userCan('system.payment.index');

        if ($canViewFinance) {
            $metrics['finance'] = $this->getFinancialMetrics($metrics['period']['from_date'], $metrics['period']['to_date']);
        }

        // 5. التنبيهات التشغيلية الحية المقيدة بالصلاحيات
        $metrics['alerts'] = $this->getOperationalAlerts($canViewSubscriptions, $canViewFinance, $canViewAttendance);

        return $metrics;
    }

    /**
     * حساب مؤشرات الطلاب والتسجيل الأكاديمي
     *
     * @param array $period النطاق الزمني
     * @return array
     */
    public function getStudentMetrics(array $period): array
    {
        // أ. إجمالي الطلاب النشطين المسجلين حالياً في المجموعات (أو الفصول القديمة) بدون تكرار
        $totalActiveStudents = Child::current()
            ->where(function ($q) {
                $q->whereHas('groupEnrollments', function ($g) {
                    $g->where('status', 'active');
                })->orWhereHas('enrollments', function ($e) {
                    $e->where('status', 'active');
                });
            })
            ->count();

        // ب. إجمالي كافة الطلاب المسجلين في النظام (نشط وغير نشط)
        $totalChildrenCount = Child::count();

        // ج. التسجيلات الجديدة خلال الفترة المحددة (مجموعات السنتر + التسجيلات القديمة)
        $newGroupChildIds = GroupEnrollment::where('status', 'active')
            ->whereBetween('start_date', [$period['from_date'], $period['to_date']])
            ->pluck('child_id');
        $newLegacyChildIds = Enrollment::where('status', 'active')
            ->whereBetween('enrollment_date', [$period['from_date'], $period['to_date']])
            ->pluck('child_id');
        $newEnrollments = $newGroupChildIds->merge($newLegacyChildIds)->unique()->count();

        // د. الطلاب المنسحبون أو غير النشطين (حسب الحالة المعتمدة في النظام)
        $withdrawnStudents = Child::whereIn('status', Child::INACTIVE_STATUSES)->count();

        // هـ. توزيع الطلاب حسب المجموعات الدراسية النشطة (مع الرجوع للفصول القديمة إن لم توجد مجموعات)
        $hasStudyGroups = StudyGroup::where('status', 'active')->exists();
        if ($hasStudyGroups) {
            $classroomDistribution = StudyGroup::where('status', 'active')
                ->withCount('activeEnrollments')
                ->orderBy('active_enrollments_count', 'desc')
                ->take(8)
                ->get()
                ->map(function ($group) {
                    return [
                        'id'       => $group->id,
                        'name'     => $group->name_ar ?: $group->name_en,
                        'count'    => (int) $group->active_enrollments_count,
                        'capacity' => (int) $group->max_capacity,
                    ];
                });
        } else {
            $classroomDistribution = Classroom::withCount(['enrollments' => function ($q) {
                    $q->where('status', 'active');
                }])
                ->orderBy('enrollments_count', 'desc')
                ->take(8)
                ->get()
                ->map(function ($classroom) {
                    return [
                        'id'       => $classroom->id,
                        'name'     => $classroom->name_ar ?: $classroom->name_en,
                        'count'    => (int) $classroom->enrollments_count,
                        'capacity' => (int) $classroom->capacity,
                    ];
                });
        }

        // و. توزيع الطلاب حسب الصف الدراسي
        if ($hasStudyGroups) {
            $gradeCounts = Child::current()
                ->whereNotNull('grade_level_id')
                ->select('grade_level_id', DB::raw('COUNT(id) as total'))
                ->groupBy('grade_level_id')
                ->orderByDesc('total')
                ->take(6)
                ->pluck('total', 'grade_level_id');

            $gradesById = GradeLevel::whereIn('id', $gradeCounts->keys())->get()->keyBy('id');
            $gradeDistribution = $gradeCounts->map(function ($count, $gradeId) use ($gradesById) {
                $grade = $gradesById->get($gradeId);
                return [
                    'name'  => $grade ? ($grade->name_ar ?: $grade->name_en) : '#' . $gradeId,
                    'count' => (int) $count,
                ];
            })->values();
        } else {
            $gradeDistribution = GradeLevel::withCount(['enrollments' => function ($q) {
                    $q->where('status', 'active');
                }])
                ->having('enrollments_count', '>', 0)
                ->orderBy('enrollments_count', 'desc')
                ->take(6)
                ->get()
                ->map(function ($grade) {
                    return [
                        'name'  => $grade->name_ar ?: $grade->name_en,
                        'count' => (int) $grade->enrollments_count,
                    ];
                });
        }

        // ز. اتجاه حركة التسجيل لآخر 6 أشهر
        $enrollmentTrends = $this->getMonthlyEnrollmentTrends(6);

        return [
            'total_active_students'  => $totalActiveStudents,
            'total_children_count'   => $totalChildrenCount,
            'new_enrollments'        => $newEnrollments,
            'withdrawn_students'     => $withdrawnStudents,
            'classroom_distribution' => $classroomDistribution,
            'grade_distribution'     => $gradeDistribution,
            'enrollment_trends'      => $enrollmentTrends,
        ];
    }

    /**
     * حساب مؤشرات الحضور والغياب ليوم محدد وللفترة الأخيرة
     *
     * @param string $date تاريخ الحضور المراد احتسابه (YYYY-MM-DD)
     * @return array
     */
    public function getAttendanceMetrics(string $date): array
    {
        $targetDate = Carbon::parse($date)->toDateString();

        // 1. عدد الطلاب المتوقع حضورهم (الطلاب النشطون ذوو التسجيل الساري)
        $totalExpected = Child::current()
            ->whereHas('enrollments', function ($q) {
                $q->where('status', 'active');
            })
            ->count();

        // 2. إحصائيات سجلات الحضور لليوم المحدد
        // الحالات المعتمدة: حاضر (present)، متأخر (late)، غائب (absent)، معذور (excused)، مريض (sick)
        $attendanceStats = ChildAttendance::whereDate('attendance_date', $targetDate)
            ->select('status', DB::raw('COUNT(DISTINCT child_id) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $presentCount = (int) ($attendanceStats['present'] ?? 0);
        $lateCount    = (int) ($attendanceStats['late'] ?? 0);
        $absentCount  = (int) ($attendanceStats['absent'] ?? 0);
        $excusedCount = (int) ($attendanceStats['excused'] ?? 0);
        $sickCount    = (int) ($attendanceStats['sick'] ?? 0);

        // إجمالي الحاضرين الفعليين = الحاضرون في الموعد + المتأخرون
        $totalPresent = $presentCount + $lateCount;
        // إجمالي الغائبين بمختلف أنواع الغياب
        $totalAbsent = $absentCount + $excusedCount + $sickCount;

        // إجمالي السجلات المسجلة لهذا اليوم
        $totalMarked = $totalPresent + $totalAbsent;

        // نسبة الحضور المحسوبة: الحاضرون مقسوماً على إجمالي المسجلين لهذا اليوم (أو المتوقعين إن وجدوا)
        $denominator = $totalMarked > 0 ? $totalMarked : $totalExpected;
        $attendanceRate = $denominator > 0 ? round(($totalPresent / $denominator) * 100, 1) : 0.0;

        // 3. حركات الدخول والخروج المسجلة
        $checkInsCount = ChildAttendance::whereDate('attendance_date', $targetDate)
            ->whereNotNull('check_in_time')
            ->distinct('child_id')
            ->count('child_id');

        $checkOutsCount = ChildAttendance::whereDate('attendance_date', $targetDate)
            ->whereNotNull('check_out_time')
            ->distinct('child_id')
            ->count('child_id');

        // 4. حركات الاستلام والتسليم الموثقة (Handover / Pickup)
        $handoverCount = ChildPickupRecord::whereDate('pickup_date', $targetDate)->count();

        // 5. توزيع الحضور حسب الفصول الدراسية لليوم المحدد
        $classroomAttendance = Classroom::withCount([
            'enrollments as total_enrolled' => function ($q) {
                $q->where('status', 'active');
            },
            'attendances as present_today' => function ($q) use ($targetDate) {
                $q->whereDate('attendance_date', $targetDate)
                  ->whereIn('status', ['present', 'late']);
            },
            'attendances as absent_today' => function ($q) use ($targetDate) {
                $q->whereDate('attendance_date', $targetDate)
                  ->whereIn('status', ['absent', 'excused', 'sick']);
            },
        ])
        ->having('total_enrolled', '>', 0)
        ->take(8)
        ->get()
        ->map(function ($c) {
            $enrolled = (int) $c->total_enrolled;
            $present  = (int) $c->present_today;
            $absent   = (int) $c->absent_today;
            $rate = ($present + $absent) > 0 ? round(($present / ($present + $absent)) * 100, 1) : 0.0;
            return [
                'id'       => $c->id,
                'name'     => $c->name_ar ?: $c->name_en,
                'enrolled' => $enrolled,
                'present'  => $present,
                'absent'   => $absent,
                'rate'     => $rate,
            ];
        });

        // 6. اتجاه الحضور اليومي لآخر 7 أيام عمل
        $dailyTrends = $this->getDailyAttendanceTrends($targetDate, 7);

        return [
            'date'                 => $targetDate,
            'total_expected'       => $totalExpected,
            'total_present'        => $totalPresent,
            'present_on_time'      => $presentCount,
            'late_count'           => $lateCount,
            'total_absent'         => $totalAbsent,
            'excused_count'        => $excusedCount,
            'sick_count'           => $sickCount,
            'attendance_rate'      => $attendanceRate,
            'check_ins_count'      => $checkInsCount,
            'check_outs_count'     => $checkOutsCount,
            'handover_count'       => $handoverCount,
            'classroom_attendance' => $classroomAttendance,
            'daily_trends'         => $dailyTrends,
        ];
    }

    /**
     * حساب مؤشرات الاشتراكات والباقات التعليمية
     *
     * @return array
     */
    public function getSubscriptionMetrics(): array
    {
        $today = Carbon::today();

        // 1. إجمالي الاشتراكات النشطة والسارية
        $activeSubscriptions = ChildSubscription::where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')
                  ->orWhereDate('end_date', '>=', $today);
            })
            ->count();

        // 2. اشتراكات تقترب من موعد الانتهاء (خلال الـ 7 أيام القادمة)
        $expiringSoon = ChildSubscription::where('status', 'active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, (clone $today)->addDays(7)])
            ->count();

        // 3. اشتراكات منتهية الصلاحية
        $expiredSubscriptions = ChildSubscription::where('status', 'expired')
            ->orWhere(function ($q) use ($today) {
                $q->where('status', 'active')
                  ->whereNotNull('end_date')
                  ->whereDate('end_date', '<', $today);
            })
            ->count();

        // 4. اشتراكات معلقة / مجمدة مؤقتاً
        $suspendedSubscriptions = ChildSubscription::whereIn('status', ['suspended', 'paused'])->count();

        // 5. باقات ذات رصيد ساعات أو حصص منخفض (أقل من أو يساوي وحدتين)
        $lowBalancePackages = ChildSubscription::where('status', 'active')
            ->whereNotNull('remaining_quantity')
            ->where('remaining_quantity', '>', 0)
            ->where('remaining_quantity', '<=', 2)
            ->count();

        // 6. باقات نفدت بالكامل
        $exhaustedPackages = ChildSubscription::where('status', 'exhausted')
            ->orWhere(function ($q) {
                $q->where('status', 'active')
                  ->whereNotNull('remaining_quantity')
                  ->where('remaining_quantity', '<=', 0);
            })
            ->count();

        // 7. توزيع الاشتراكات حسب الباقات والخطط
        $packageDistribution = DB::table('child_subscriptions')
            ->join('fee_plans', 'child_subscriptions.fee_plan_id', '=', 'fee_plans.id')
            ->whereNull('child_subscriptions.deleted_at')
            ->where('child_subscriptions.status', 'active')
            ->select('fee_plans.name_ar', 'fee_plans.name_en', DB::raw('COUNT(child_subscriptions.id) as count'))
            ->groupBy('fee_plans.id', 'fee_plans.name_ar', 'fee_plans.name_en')
            ->orderBy('count', 'desc')
            ->take(6)
            ->get()
            ->map(function ($row) {
                return [
                    'name'  => $row->name_ar ?: $row->name_en,
                    'count' => (int) $row->count,
                ];
            });

        return [
            'active_subscriptions'    => $activeSubscriptions,
            'expiring_soon'           => $expiringSoon,
            'expired_subscriptions'   => $expiredSubscriptions,
            'suspended_subscriptions' => $suspendedSubscriptions,
            'low_balance_packages'    => $lowBalancePackages,
            'exhausted_packages'      => $exhaustedPackages,
            'package_distribution'    => $packageDistribution,
        ];
    }

    /**
     * حساب المؤشرات المالية وفق دورة حياة الفواتير والمدفوعات المعتمدة
     *
     * @param string $fromDate تاريخ البدء
     * @param string $toDate تاريخ الانتهاء
     * @return array
     */
    public function getFinancialMetrics(string $fromDate, string $toDate): array
    {
        $today = Carbon::today();

        // 1. الفواتير الصادرة ضمن الفترة (استبعاد الفواتير الملغاة أو الباطلة لضمان النزاهة)
        $invoiceBaseQuery = Invoice::whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID]);

        $periodInvoices = (clone $invoiceBaseQuery)
            ->whereBetween('issue_date', [$fromDate, $toDate]);

        $totalInvoiced       = (float) (clone $periodInvoices)->sum('total_amount');
        $totalPaidOnInvoices = (float) (clone $periodInvoices)->sum('paid_amount');
        $invoicesCount       = (clone $periodInvoices)->count();

        // 2. إجمالي المديونيات المستحقة غير المسددة (Outstanding Receivables) لكافة الفواتير القائمة
        $totalOutstanding = (float) (clone $invoiceBaseQuery)
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIALLY_PAID, Invoice::STATUS_OVERDUE])
            ->sum('balance_due');

        // 3. الفواتير المتأخرة عن موعد استحقاقها (Overdue Invoices)
        $overdueQuery = (clone $invoiceBaseQuery)
            ->where('balance_due', '>', 0)
            ->whereDate('due_date', '<', $today);

        $overdueCount   = (clone $overdueQuery)->count();
        $overdueBalance = (float) (clone $overdueQuery)->sum('balance_due');

        // 4. المتحصلات المالية المكتملة فعلياً خلال الفترة
        $periodPayments = Payment::where('status', Payment::STATUS_COMPLETED)
            ->whereBetween('payment_date', [$fromDate, $toDate]);

        $totalCollected = (float) (clone $periodPayments)->sum('amount');
        $paymentsCount  = (clone $periodPayments)->count();

        // 5. المبالغ المستردة أو المعكوسة (Refunds / Reversals)
        $totalRefunded = (float) Payment::where('status', Payment::STATUS_REFUNDED)
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->sum('amount');

        // 6. اتجاهات التحصيل الشهري لآخر 6 أشهر
        $collectionTrends = $this->getMonthlyCollectionTrends(6);

        // 7. نسبة التحصيل للفترة المحددة
        $collectionRate = $totalInvoiced > 0 ? round(($totalCollected / $totalInvoiced) * 100, 1) : 0.0;

        return [
            'total_invoiced'       => $totalInvoiced,
            'total_paid_invoices'  => $totalPaidOnInvoices,
            'total_outstanding'    => $totalOutstanding,
            'overdue_count'        => $overdueCount,
            'overdue_balance'      => $overdueBalance,
            'total_collected'      => $totalCollected,
            'payments_count'       => $paymentsCount,
            'total_refunded'       => $totalRefunded,
            'collection_rate'      => $collectionRate,
            'invoices_count'       => $invoicesCount,
            'collection_trends'    => $collectionTrends,
        ];
    }

    /**
     * تجميع التنبيهات التشغيلية الحية مع الروابط المباشرة للسجلات
     *
     * @param bool $canViewSubscriptions
     * @param bool $canViewFinance
     * @param bool $canViewAttendance
     * @return array
     */
    public function getOperationalAlerts(bool $canViewSubscriptions, bool $canViewFinance, bool $canViewAttendance): array
    {
        $alerts = [];
        $today = Carbon::today();

        // 1. تنبيهات الاشتراكات التي تنتهي خلال 7 أيام
        if ($canViewSubscriptions) {
            $expiringSubs = ChildSubscription::with(['child', 'feePlan'])
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [$today, (clone $today)->addDays(7)])
                ->orderBy('end_date', 'asc')
                ->take(5)
                ->get();

            foreach ($expiringSubs as $sub) {
                $daysRemaining = $today->diffInDays($sub->end_date, false);
                $alerts[] = [
                    'type'        => 'warning',
                    'module'      => 'subscriptions',
                    'title'       => __('Subscription Expiring Soon'),
                    'description' => sprintf(
                        __('Subscription for %s (%s) expires on %s (%d days left).'),
                        $sub->child?->full_name ?? __('Child'),
                        $sub->feePlan?->name ?? __('Package'),
                        $sub->end_date?->format('Y-m-d'),
                        $daysRemaining
                    ),
                    'link'        => route('system.child-subscription.show', $sub->id),
                    'badge'       => "{$daysRemaining} " . __('days'),
                    'date'        => $sub->end_date?->format('Y-m-d'),
                ];
            }
        }

        // 2. تنبيهات الفواتير المتأخرة عن السداد
        if ($canViewFinance) {
            $overdueInvoices = Invoice::with(['child', 'guardian'])
                ->whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID, Invoice::STATUS_PAID])
                ->where('balance_due', '>', 0)
                ->whereDate('due_date', '<', $today)
                ->orderBy('due_date', 'asc')
                ->take(5)
                ->get();

            foreach ($overdueInvoices as $inv) {
                $daysOverdue = Carbon::parse($inv->due_date)->diffInDays($today);
                $alerts[] = [
                    'type'        => 'danger',
                    'module'      => 'finance',
                    'title'       => __('Overdue Invoice'),
                    'description' => sprintf(
                        __('Invoice #%s for %s is overdue by %d days. Balance: %s'),
                        $inv->invoice_number,
                        $inv->child?->full_name ?? ($inv->guardian?->full_name ?? __('Client')),
                        $daysOverdue,
                        number_format($inv->balance_due, 2)
                    ),
                    'link'        => route('system.invoice.show', $inv->id),
                    'badge'       => number_format($inv->balance_due, 2),
                    'date'        => $inv->due_date?->format('Y-m-d'),
                ];
            }
        }

        // 3. تنبيهات استثناءات الحضور (ارتفاع درجة الحرارة أو التأخير لليوم)
        if ($canViewAttendance) {
            $healthAlerts = ChildAttendance::with(['child', 'classroom'])
                ->whereDate('attendance_date', $today)
                ->where(function ($q) {
                    $q->where('body_temperature', '>=', 37.8)
                      ->orWhere('status', 'late');
                })
                ->orderBy('id', 'desc')
                ->take(5)
                ->get();

            foreach ($healthAlerts as $att) {
                $isFever = (float) $att->body_temperature >= 37.8;
                $alerts[] = [
                    'type'        => $isFever ? 'danger' : 'info',
                    'module'      => 'attendance',
                    'title'       => $isFever ? __('High Temperature Alert') : __('Late Arrival'),
                    'description' => sprintf(
                        __('%s in %s - %s'),
                        $att->child?->full_name ?? __('Child'),
                        $att->classroom?->name ?? __('Classroom'),
                        $isFever ? sprintf(__('Temperature: %s °C'), $att->body_temperature) : sprintf(__('Late check-in at %s'), $att->check_in_time)
                    ),
                    'link'        => route('system.attendance.daily', ['date' => $today->toDateString()]),
                    'badge'       => $isFever ? "{$att->body_temperature}°C" : __('Late'),
                    'date'        => $today->toDateString(),
                ];
            }
        }

        return $alerts;
    }

    /**
     * استعلام اتجاهات التسجيل الشهري لآخر N شهور
     */
    protected function getMonthlyEnrollmentTrends(int $months = 6): array
    {
        $labels = [];
        $data   = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subMonths($i);
            $monthKey = $date->format('Y-m');
            $monthLabel = $date->translatedFormat('M Y');

            $groupChildIds = GroupEnrollment::where('status', 'active')
                ->whereYear('start_date', $date->year)
                ->whereMonth('start_date', $date->month)
                ->pluck('child_id');

            $legacyChildIds = Enrollment::where('status', 'active')
                ->whereYear('enrollment_date', $date->year)
                ->whereMonth('enrollment_date', $date->month)
                ->pluck('child_id');

            $count = $groupChildIds->merge($legacyChildIds)->unique()->count();

            $labels[] = $monthLabel;
            $data[]   = $count;
        }

        return [
            'labels' => $labels,
            'data'   => $data,
        ];
    }

    /**
     * استعلام اتجاهات الحضور لآخر N أيام
     */
    protected function getDailyAttendanceTrends(string $endDate, int $days = 7): array
    {
        $labels  = [];
        $present = [];
        $absent  = [];
        $rates   = [];

        $end = Carbon::parse($endDate);

        for ($i = $days - 1; $i >= 0; $i--) {
            $currentDate = (clone $end)->subDays($i)->toDateString();
            $label = Carbon::parse($currentDate)->translatedFormat('D d/m');

            $pCount = ChildAttendance::whereDate('attendance_date', $currentDate)
                ->whereIn('status', ['present', 'late'])
                ->distinct('child_id')
                ->count('child_id');

            $aCount = ChildAttendance::whereDate('attendance_date', $currentDate)
                ->whereIn('status', ['absent', 'excused', 'sick'])
                ->distinct('child_id')
                ->count('child_id');

            $total = $pCount + $aCount;
            $rate  = $total > 0 ? round(($pCount / $total) * 100, 1) : 0.0;

            $labels[]  = $label;
            $present[] = $pCount;
            $absent[]  = $aCount;
            $rates[]   = $rate;
        }

        return [
            'labels'  => $labels,
            'present' => $present,
            'absent'  => $absent,
            'rates'   => $rates,
        ];
    }

    /**
     * استعلام اتجاهات التحصيل الشهري لآخر N شهور
     */
    protected function getMonthlyCollectionTrends(int $months = 6): array
    {
        $labels = [];
        $data   = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subMonths($i);
            $monthLabel = $date->translatedFormat('M Y');

            $sum = (float) Payment::where('status', Payment::STATUS_COMPLETED)
                ->whereYear('payment_date', $date->year)
                ->whereMonth('payment_date', $date->month)
                ->sum('amount');

            $labels[] = $monthLabel;
            $data[]   = round($sum, 2);
        }

        return [
            'labels' => $labels,
            'data'   => $data,
        ];
    }
}
