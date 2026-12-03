<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildSubscription;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\GroupEnrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\FeePlan;
use App\Models\StudyGroup;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * خدمة التقارير الإدارية والتشغيلية الموحدة (ReportService)
 *
 * تتولى هذه الخدمة تنفيذ استعلامات الفلترة والتجميع لتقارير النظام الستة:
 * 1. تقرير الطلاب والتسجيل (Student & Enrollment Report).
 * 2. تقرير الحضور والغياب (Attendance Report).
 * 3. تقرير الاشتراكات والباقات (Subscription Report).
 * 4. تقرير الفواتير والذمم المالية (Financial & Invoices Report).
 * 5. تقرير سندات القبض والتحصيلات (Collection & Payment Report).
 * 6. تقرير الملخص التنفيذي للإدارة (Management Summary Report).
 *
 * كما تتولى تصدير البيانات إلى ملفات CSV متوافقة مع Excel باللغة العربية:
 * - تضمين UTF-8 BOM لضمان قراءة النصوص العربية مباشرة داخل برامج الجداول.
 * - تعقيم وتطهير كافة البيانات النصية ضد هجمات حقن معادلات الإكسل (CSV Formula Injection).
 * - استخدام تدفق البيانات (Streaming) للحفاظ على كفاءة الذاكرة عند تصدير آلاف السجلات.
 */
class ReportService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * 1. استخراج تقرير الطلاب والتسجيلات مع دعم الترقيم والفلترة
     *
     * @param array $filters
     * @param int $perPage
     * @return array
     */
    public function getStudentEnrollmentReport(array $filters = [], int $perPage = 25): array
    {
        $query = Child::with([
            'gradeLevel',
            'groupEnrollments' => function ($q) {
                $q->where('status', 'active')->latest('id');
            },
            'groupEnrollments.group',
            'enrollments' => function ($q) {
                $q->latest('id');
            },
            'enrollments.classroom',
            'enrollments.gradeLevel',
            'enrollments.academicYear',
            'guardians' => function ($q) {
                $q->wherePivot('is_primary', true);
            },
        ]);

        // فلتر البحث بالاسم أو الكود أو رقم الهوية
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('student_code', 'LIKE', "%{$search}%")
                  ->orWhere('first_name_ar', 'LIKE', "%{$search}%")
                  ->orWhere('last_name_ar', 'LIKE', "%{$search}%")
                  ->orWhere('first_name_en', 'LIKE', "%{$search}%")
                  ->orWhere('last_name_en', 'LIKE', "%{$search}%")
                  ->orWhere('national_id_or_birth_cert_no', 'LIKE', "%{$search}%");
            });
        }

        // فلتر الحالة
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // فلتر المجموعة الدراسية للسنتر
        if (!empty($filters['study_group_id'])) {
            $query->whereHas('groupEnrollments', function ($q) use ($filters) {
                $q->where('study_group_id', $filters['study_group_id'])
                  ->where('status', 'active');
            });
        }

        // فلتر الفصل الدراسي
        if (!empty($filters['classroom_id'])) {
            $query->whereHas('enrollments', function ($q) use ($filters) {
                $q->where('classroom_id', $filters['classroom_id'])
                  ->where('status', 'active');
            });
        }

        // فلتر العام الأكاديمي
        if (!empty($filters['academic_year_id'])) {
            $query->whereHas('enrollments', function ($q) use ($filters) {
                $q->where('academic_year_id', $filters['academic_year_id']);
            });
        }

        // فلتر المرحلة / الصف الدراسي
        if (!empty($filters['grade_level_id'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('grade_level_id', $filters['grade_level_id'])
                  ->orWhereHas('enrollments', function ($e) use ($filters) {
                      $e->where('grade_level_id', $filters['grade_level_id']);
                  });
            });
        }

        // فلتر تاريخ القبول / التسجيل
        if (!empty($filters['date_from'])) {
            $query->whereDate('admission_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('admission_date', '<=', $filters['date_to']);
        }

        $records = $query->orderBy('id', 'desc')->paginate($perPage);

        // إحصائيات سريعة للرأس
        $totalStudents = Child::count();
        $activeStudents = Child::current()->count();
        $inactiveStudents = Child::whereIn('status', Child::INACTIVE_STATUSES)->count();

        return [
            'records' => $records,
            'summary' => [
                'total_students'    => $totalStudents,
                'active_students'   => $activeStudents,
                'inactive_students' => $inactiveStudents,
            ],
            'classrooms'    => Classroom::orderBy('name_ar')->get(),
            'studyGroups'   => StudyGroup::where('status', 'active')->orderBy('name_ar')->get(),
            'gradeLevels'   => GradeLevel::orderBy('name_ar')->get(),
            'academicYears' => AcademicYear::orderBy('id', 'desc')->get(),
            'filters'       => $filters,
        ];
    }

    /**
     * 2. استخراج تقرير الحضور والغياب
     *
     * @param array $filters
     * @param int $perPage
     * @return array
     */
    public function getAttendanceReport(array $filters = [], int $perPage = 25): array
    {
        $query = ChildAttendance::with(['child', 'classroom', 'enrollment']);

        // فلتر النطاق الزمني
        if (!empty($filters['date_from'])) {
            $query->whereDate('attendance_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('attendance_date', '<=', $filters['date_to']);
        }

        // فلتر الفصل الدراسي
        if (!empty($filters['classroom_id'])) {
            $query->where('classroom_id', $filters['classroom_id']);
        }

        // فلتر حالة الحضور
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // فلتر طفل محدد
        if (!empty($filters['child_id'])) {
            $query->where('child_id', $filters['child_id']);
        }

        // فلتر البحث باسم الطفل
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->whereHas('child', function ($q) use ($search) {
                $q->where('first_name_ar', 'LIKE', "%{$search}%")
                  ->orWhere('last_name_ar', 'LIKE', "%{$search}%")
                  ->orWhere('student_code', 'LIKE', "%{$search}%");
            });
        }

        // حساب ملخص الإحصائيات قبل تطبيق الترقيم (Pagination)
        $summaryQuery = clone $query;
        $totalRecords = (clone $summaryQuery)->count();

        $stats = (clone $summaryQuery)
            ->select('status', DB::raw('COUNT(id) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $presentCount = (int) ($stats['present'] ?? 0);
        $lateCount    = (int) ($stats['late'] ?? 0);
        $absentCount  = (int) ($stats['absent'] ?? 0);
        $excusedCount = (int) ($stats['excused'] ?? 0);
        $sickCount    = (int) ($stats['sick'] ?? 0);

        $totalPresent = $presentCount + $lateCount;
        $totalAbsent  = $absentCount + $excusedCount + $sickCount;
        $attendanceRate = $totalRecords > 0 ? round(($totalPresent / $totalRecords) * 100, 1) : 0.0;

        $records = $query->orderBy('attendance_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return [
            'records' => $records,
            'summary' => [
                'total_records'   => $totalRecords,
                'total_present'   => $totalPresent,
                'present_on_time' => $presentCount,
                'late_count'      => $lateCount,
                'total_absent'    => $totalAbsent,
                'attendance_rate' => $attendanceRate,
            ],
            'classrooms' => Classroom::orderBy('name_ar')->get(),
            'filters'    => $filters,
        ];
    }

    /**
     * 3. استخراج تقرير الاشتراكات والباقات
     *
     * @param array $filters
     * @param int $perPage
     * @return array
     */
    public function getSubscriptionReport(array $filters = [], int $perPage = 25): array
    {
        $query = ChildSubscription::with(['child', 'guardian', 'feePlan', 'academicYear']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['fee_plan_id'])) {
            $query->where('fee_plan_id', $filters['fee_plan_id']);
        }

        if (!empty($filters['child_id'])) {
            $query->where('child_id', $filters['child_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('start_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('start_date', '<=', $filters['date_to']);
        }

        // فلتر الاشتراكات التي تقترب من الانتهاء
        if (!empty($filters['expiring_days'])) {
            $days = (int) $filters['expiring_days'];
            $today = Carbon::today();
            $query->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [$today, (clone $today)->addDays($days)]);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->whereHas('child', function ($q) use ($search) {
                $q->where('first_name_ar', 'LIKE', "%{$search}%")
                  ->orWhere('last_name_ar', 'LIKE', "%{$search}%")
                  ->orWhere('student_code', 'LIKE', "%{$search}%");
            });
        }

        // حساب مجاميع الإحصائيات
        $today = Carbon::today();
        $totalActive = ChildSubscription::where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })->count();

        $totalExpiringSoon = ChildSubscription::where('status', 'active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, (clone $today)->addDays(7)])
            ->count();

        $totalExpired = ChildSubscription::where('status', 'expired')
            ->orWhere(function ($q) use ($today) {
                $q->where('status', 'active')->whereNotNull('end_date')->whereDate('end_date', '<', $today);
            })->count();

        $records = $query->orderBy('id', 'desc')->paginate($perPage);

        return [
            'records' => $records,
            'summary' => [
                'total_active'        => $totalActive,
                'total_expiring_soon' => $totalExpiringSoon,
                'total_expired'       => $totalExpired,
            ],
            'plans'   => FeePlan::orderBy('name_ar')->get(),
            'filters' => $filters,
        ];
    }

    /**
     * 4. استخراج تقرير الفواتير والذمم المالية
     *
     * @param array $filters
     * @param int $perPage
     * @return array
     */
    public function getInvoiceReport(array $filters = [], int $perPage = 25): array
    {
        $query = Invoice::with(['child', 'guardian', 'subscription.feePlan']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['child_id'])) {
            $query->where('child_id', $filters['child_id']);
        }

        if (!empty($filters['guardian_id'])) {
            $query->where('guardian_id', $filters['guardian_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('issue_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('issue_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('child', function ($qc) use ($search) {
                      $qc->where('first_name_ar', 'LIKE', "%{$search}%")
                         ->orWhere('last_name_ar', 'LIKE', "%{$search}%");
                  });
            });
        }

        // ملخص الأرقام المالية للفواتير
        $summaryQuery = clone $query;
        $totalInvoiced    = (float) (clone $summaryQuery)->whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])->sum('total_amount');
        $totalPaid        = (float) (clone $summaryQuery)->whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])->sum('paid_amount');
        $totalBalanceDue  = (float) (clone $summaryQuery)->whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])->sum('balance_due');
        $totalInvoicesCount = (clone $summaryQuery)->count();

        $records = $query->orderBy('issue_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return [
            'records' => $records,
            'summary' => [
                'total_invoiced'     => $totalInvoiced,
                'total_paid'         => $totalPaid,
                'total_balance_due'  => $totalBalanceDue,
                'total_count'        => $totalInvoicesCount,
            ],
            'filters' => $filters,
        ];
    }

    /**
     * 5. استخراج تقرير سندات القبض والتحصيلات
     *
     * @param array $filters
     * @param int $perPage
     * @return array
     */
    public function getPaymentReport(array $filters = [], int $perPage = 25): array
    {
        $query = Payment::with(['guardian', 'allocations.invoice', 'receivedBy']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (!empty($filters['guardian_id'])) {
            $query->where('guardian_id', $filters['guardian_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('payment_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('payment_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'LIKE', "%{$search}%")
                  ->orWhere('reference_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('guardian', function ($qg) use ($search) {
                      $qg->where('first_name_ar', 'LIKE', "%{$search}%")
                         ->orWhere('last_name_ar', 'LIKE', "%{$search}%");
                  });
            });
        }

        // إحصائيات المقبوضات المجمعة
        $summaryQuery = clone $query;
        $totalCollected = (float) (clone $summaryQuery)->where('status', Payment::STATUS_COMPLETED)->sum('amount');
        $totalRefunded  = (float) (clone $summaryQuery)->where('status', Payment::STATUS_REFUNDED)->sum('amount');
        $paymentsCount  = (clone $summaryQuery)->count();

        // توزيع طرق الدفع
        $methodStats = (clone $summaryQuery)
            ->where('status', Payment::STATUS_COMPLETED)
            ->select('payment_method', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        $records = $query->orderBy('payment_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return [
            'records' => $records,
            'summary' => [
                'total_collected' => $totalCollected,
                'total_refunded'  => $totalRefunded,
                'payments_count'  => $paymentsCount,
                'methods'         => $methodStats,
            ],
            'filters' => $filters,
        ];
    }

    /**
     * 6. تقرير الملخص الإداري الشامل (Management Summary Report)
     *
     * @param array $filters
     * @return array
     */
    public function getManagementSummaryReport(array $filters = []): array
    {
        $fromDate = $filters['date_from'] ?? Carbon::today()->startOfMonth()->toDateString();
        $toDate   = $filters['date_to'] ?? Carbon::today()->toDateString();

        // أ. المؤشرات الأكاديمية والطلاب (مجموعات السنتر + التسجيلات القديمة)
        $totalEnrolled = Child::current()
            ->where(function ($q) {
                $q->whereHas('groupEnrollments', function ($g) {
                    $g->where('status', 'active');
                })->orWhereHas('enrollments', function ($e) {
                    $e->where('status', 'active');
                });
            })->count();

        $newGroupChildIds = GroupEnrollment::where('status', 'active')
            ->whereBetween('start_date', [$fromDate, $toDate])
            ->pluck('child_id');
        $newLegacyChildIds = Enrollment::where('status', 'active')
            ->whereBetween('enrollment_date', [$fromDate, $toDate])
            ->pluck('child_id');
        $newEnrollments = $newGroupChildIds->merge($newLegacyChildIds)->unique()->count();

        $withdrawnStudents = Child::whereIn('status', Child::INACTIVE_STATUSES)->count();

        // ب. مؤشرات الحضور خلال الفترة
        $attendanceQuery = ChildAttendance::whereBetween('attendance_date', [$fromDate, $toDate]);
        $totalAttendanceRecords = (clone $attendanceQuery)->count();

        $attendanceStats = (clone $attendanceQuery)
            ->select('status', DB::raw('COUNT(id) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $presentDays = (int) ($attendanceStats['present'] ?? 0) + (int) ($attendanceStats['late'] ?? 0);
        $absentDays  = (int) ($attendanceStats['absent'] ?? 0) + (int) ($attendanceStats['excused'] ?? 0) + (int) ($attendanceStats['sick'] ?? 0);
        $overallAttendanceRate = $totalAttendanceRecords > 0 ? round(($presentDays / $totalAttendanceRecords) * 100, 1) : 0.0;

        // ج. مؤشرات الاشتراكات (الباقات + تسجيلات المجموعات النشطة بالسنتر)
        $today = Carbon::today();
        $activeSubs = ChildSubscription::where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })->count()
            + GroupEnrollment::where('status', 'active')->count();

        $subsStartedInPeriod = ChildSubscription::whereBetween('start_date', [$fromDate, $toDate])->count()
            + GroupEnrollment::whereBetween('start_date', [$fromDate, $toDate])->count();

        // د. المؤشرات المالية المعتمدة
        $invoicesInPeriod = Invoice::whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])
            ->whereBetween('issue_date', [$fromDate, $toDate]);

        $totalInvoiced = (float) (clone $invoicesInPeriod)->sum('total_amount');

        $totalCollected = (float) Payment::where('status', Payment::STATUS_COMPLETED)
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->sum('amount');

        $totalOutstanding = (float) Invoice::whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_VOID])
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIALLY_PAID, Invoice::STATUS_OVERDUE])
            ->sum('balance_due');

        $totalRefunded = (float) Payment::where('status', Payment::STATUS_REFUNDED)
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->sum('amount');

        $collectionRate = $totalInvoiced > 0 ? round(($totalCollected / $totalInvoiced) * 100, 1) : 0.0;

        return [
            'period' => [
                'from_date' => $fromDate,
                'to_date'   => $toDate,
            ],
            'academic' => [
                'total_enrolled'     => $totalEnrolled,
                'new_enrollments'    => $newEnrollments,
                'withdrawn_students' => $withdrawnStudents,
            ],
            'attendance' => [
                'total_records'   => $totalAttendanceRecords,
                'present_days'    => $presentDays,
                'absent_days'     => $absentDays,
                'attendance_rate' => $overallAttendanceRate,
            ],
            'subscriptions' => [
                'active_subscriptions' => $activeSubs,
                'new_subscriptions'    => $subsStartedInPeriod,
            ],
            'financial' => [
                'total_invoiced'    => $totalInvoiced,
                'total_collected'   => $totalCollected,
                'total_outstanding' => $totalOutstanding,
                'total_refunded'    => $totalRefunded,
                'collection_rate'   => $collectionRate,
            ],
            'filters' => $filters,
        ];
    }

    /**
     * تطهير القيم النصية لمنع هجمات حقن معادلات الإكسل (CSV Formula Injection)
     *
     * @param mixed $value القيمة المراد تصديرها
     * @return string
     */
    public function sanitizeForCsv($value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;

        // إذا بدأت القيمة بأحد رموز المعادلات الخطرة: = أو + أو - أو @ أو علامات التبويب، يتم إضافة علامة تنصيص مفردة
        if (preg_match('/^[\=\+\-\@\t\r]/', $str)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * تصدير تقرير الطلاب والتسجيلات بصيغة CSV آمنة
     */
    public function exportStudentReport(array $filters = []): StreamedResponse
    {
        $filename = 'students-report-' . date('Y-m-d') . '.csv';
        $reportData = $this->getStudentEnrollmentReport($filters, 5000);

        return response()->streamDownload(function () use ($reportData) {
            $handle = fopen('php://output', 'w');
            // كتابة UTF-8 BOM لدعم اللغة العربية في إكسل
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // عناوين الأعمدة
            fputcsv($handle, [
                __('Student Code'),
                __('Full Name (Arabic)'),
                __('Full Name (English)'),
                __('Gender'),
                __('Birth Date'),
                __('National ID'),
                __('Classroom'),
                __('Grade Level'),
                __('Academic Year'),
                __('Admission Date'),
                __('Status'),
                __('Primary Guardian'),
            ]);

            foreach ($reportData['records'] as $student) {
                $primaryGuardian = $student->guardians->first();
                $activeEnrollment = $student->enrollments->where('status', 'active')->first() ?? $student->enrollments->first();
                $activeGroupNames = $student->groupEnrollments
                    ->map(fn ($ge) => $ge->group?->name_ar)
                    ->filter()
                    ->implode('، ');

                fputcsv($handle, [
                    $this->sanitizeForCsv($student->student_code),
                    $this->sanitizeForCsv($student->full_name_ar),
                    $this->sanitizeForCsv($student->full_name_en),
                    $this->sanitizeForCsv(__($student->gender)),
                    $this->sanitizeForCsv($student->dob?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv($student->national_id_or_birth_cert_no ?? ''),
                    $this->sanitizeForCsv($activeGroupNames ?: ($activeEnrollment?->classroom?->name ?? '')),
                    $this->sanitizeForCsv($student->gradeLevel?->name_ar ?? ($activeEnrollment?->gradeLevel?->name ?? '')),
                    $this->sanitizeForCsv($activeEnrollment?->academicYear?->name ?? ''),
                    $this->sanitizeForCsv($student->admission_date?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv(__($student->status)),
                    $this->sanitizeForCsv($primaryGuardian?->full_name ?? ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * تصدير تقرير الحضور والغياب بصيغة CSV آمنة
     */
    public function exportAttendanceReport(array $filters = []): StreamedResponse
    {
        $filename = 'attendance-report-' . date('Y-m-d') . '.csv';
        $reportData = $this->getAttendanceReport($filters, 5000);

        return response()->streamDownload(function () use ($reportData) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                __('Date'),
                __('Student Code'),
                __('Student Name'),
                __('Classroom'),
                __('Status'),
                __('Check-in Time'),
                __('Check-out Time'),
                __('Duration'),
                __('Temperature (°C)'),
                __('Remarks / Notes'),
            ]);

            foreach ($reportData['records'] as $att) {
                fputcsv($handle, [
                    $this->sanitizeForCsv($att->attendance_date?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv($att->child?->student_code ?? ''),
                    $this->sanitizeForCsv($att->child?->full_name ?? ''),
                    $this->sanitizeForCsv($att->classroom?->name ?? ''),
                    $this->sanitizeForCsv(__($att->status)),
                    $this->sanitizeForCsv($att->check_in_time ?? ''),
                    $this->sanitizeForCsv($att->check_out_time ?? ''),
                    $this->sanitizeForCsv($att->duration_formatted ?? ''),
                    $this->sanitizeForCsv($att->body_temperature ?? ''),
                    $this->sanitizeForCsv($att->remarks ?? ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * تصدير تقرير الاشتراكات بصيغة CSV آمنة
     */
    public function exportSubscriptionReport(array $filters = []): StreamedResponse
    {
        $filename = 'subscriptions-report-' . date('Y-m-d') . '.csv';
        $reportData = $this->getSubscriptionReport($filters, 5000);

        return response()->streamDownload(function () use ($reportData) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                __('Student Name'),
                __('Guardian'),
                __('Package / Plan'),
                __('Price'),
                __('Start Date'),
                __('End Date'),
                __('Initial Qty'),
                __('Remaining Qty'),
                __('Status'),
                __('Payment Status'),
            ]);

            foreach ($reportData['records'] as $sub) {
                fputcsv($handle, [
                    $this->sanitizeForCsv($sub->child?->full_name ?? ''),
                    $this->sanitizeForCsv($sub->guardian?->full_name ?? ''),
                    $this->sanitizeForCsv($sub->feePlan?->name ?? ''),
                    $this->sanitizeForCsv(number_format($sub->agreed_price, 2)),
                    $this->sanitizeForCsv($sub->start_date?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv($sub->end_date?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv($sub->initial_quantity ?? ''),
                    $this->sanitizeForCsv($sub->remaining_quantity ?? ''),
                    $this->sanitizeForCsv(__($sub->status)),
                    $this->sanitizeForCsv(__($sub->payment_status)),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * تصدير تقرير الفواتير المالية بصيغة CSV آمنة
     */
    public function exportInvoiceReport(array $filters = []): StreamedResponse
    {
        $filename = 'invoices-report-' . date('Y-m-d') . '.csv';
        $reportData = $this->getInvoiceReport($filters, 5000);

        return response()->streamDownload(function () use ($reportData) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                __('Invoice Number'),
                __('Child'),
                __('Guardian'),
                __('Issue Date'),
                __('Due Date'),
                __('Subtotal'),
                __('Discount'),
                __('Tax'),
                __('Total Amount'),
                __('Paid Amount'),
                __('Balance Due'),
                __('Status'),
            ]);

            foreach ($reportData['records'] as $inv) {
                fputcsv($handle, [
                    $this->sanitizeForCsv($inv->invoice_number),
                    $this->sanitizeForCsv($inv->child?->full_name ?? ''),
                    $this->sanitizeForCsv($inv->guardian?->full_name ?? ''),
                    $this->sanitizeForCsv($inv->issue_date?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv($inv->due_date?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv(number_format($inv->subtotal, 2)),
                    $this->sanitizeForCsv(number_format($inv->discount_amount, 2)),
                    $this->sanitizeForCsv(number_format($inv->tax_amount, 2)),
                    $this->sanitizeForCsv(number_format($inv->total_amount, 2)),
                    $this->sanitizeForCsv(number_format($inv->paid_amount, 2)),
                    $this->sanitizeForCsv(number_format($inv->balance_due, 2)),
                    $this->sanitizeForCsv(__($inv->status)),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * تصدير تقرير سندات القبض والتحصيلات بصيغة CSV آمنة
     */
    public function exportPaymentReport(array $filters = []): StreamedResponse
    {
        $filename = 'payments-report-' . date('Y-m-d') . '.csv';
        $reportData = $this->getPaymentReport($filters, 5000);

        return response()->streamDownload(function () use ($reportData) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                __('Payment Number'),
                __('Guardian'),
                __('Payment Date'),
                __('Amount'),
                __('Payment Method'),
                __('Reference Number'),
                __('Bank Name'),
                __('Status'),
                __('Received By'),
            ]);

            foreach ($reportData['records'] as $pmt) {
                fputcsv($handle, [
                    $this->sanitizeForCsv($pmt->payment_number),
                    $this->sanitizeForCsv($pmt->guardian?->full_name ?? ''),
                    $this->sanitizeForCsv($pmt->payment_date?->format('Y-m-d') ?? ''),
                    $this->sanitizeForCsv(number_format($pmt->amount, 2)),
                    $this->sanitizeForCsv(__($pmt->payment_method)),
                    $this->sanitizeForCsv($pmt->reference_number ?? ''),
                    $this->sanitizeForCsv($pmt->bank_name ?? ''),
                    $this->sanitizeForCsv(__($pmt->status)),
                    $this->sanitizeForCsv($pmt->receivedBy?->name ?? ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * تصدير تقرير الملخص الإداري الشامل بصيغة CSV
     */
    public function exportManagementSummaryReport(array $filters = []): StreamedResponse
    {
        $filename = 'management-summary-' . date('Y-m-d') . '.csv';
        $summary = $this->getManagementSummaryReport($filters);

        return response()->streamDownload(function () use ($summary) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [__('Metric'), __('Value')]);
            fputcsv($handle, [__('Reporting Period'), $summary['period']['from_date'] . ' -> ' . $summary['period']['to_date']]);
            fputcsv($handle, [__('Total Active Students'), $summary['academic']['total_enrolled']]);
            fputcsv($handle, [__('New Enrollments in Period'), $summary['academic']['new_enrollments']]);
            fputcsv($handle, [__('Inactive/Withdrawn Students'), $summary['academic']['withdrawn_students']]);
            fputcsv($handle, [__('Total Attendance Days Recorded'), $summary['attendance']['total_records']]);
            fputcsv($handle, [__('Total Present Days'), $summary['attendance']['present_days']]);
            fputcsv($handle, [__('Total Absent Days'), $summary['attendance']['absent_days']]);
            fputcsv($handle, [__('Overall Attendance Rate (%)'), $summary['attendance']['attendance_rate'] . '%']);
            fputcsv($handle, [__('Active Subscriptions'), $summary['subscriptions']['active_subscriptions']]);
            fputcsv($handle, [__('Subscriptions Started in Period'), $summary['subscriptions']['new_subscriptions']]);
            fputcsv($handle, [__('Total Invoiced (SAR)'), number_format($summary['financial']['total_invoiced'], 2)]);
            fputcsv($handle, [__('Total Collected (SAR)'), number_format($summary['financial']['total_collected'], 2)]);
            fputcsv($handle, [__('Total Outstanding Receivables (SAR)'), number_format($summary['financial']['total_outstanding'], 2)]);
            fputcsv($handle, [__('Total Refunded (SAR)'), number_format($summary['financial']['total_refunded'], 2)]);
            fputcsv($handle, [__('Collection Rate (%)'), $summary['financial']['collection_rate'] . '%']);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
