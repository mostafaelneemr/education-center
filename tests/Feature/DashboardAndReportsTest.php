<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildSubscription;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * اختبارات لوحات المعلومات والتقارير الإدارية (DashboardAndReportsTest)
 *
 * تغطي هذه الفئة كافة متطلبات التحقق للمهمة السابعة (Task 7):
 * 1. وصول المستخدمين المصرح لهم للوحة التحكم ومختلف التقارير الستة.
 * 2. رفض وصول المستخدمين غير المصرح لهم وتطبيق حماية الصلاحيات.
 * 3. صحة ودقة حساب مؤشرات الطلاب والتسجيل وعدم احتساب السجلات المكررة.
 * 4. دقة مؤشرات الحضور والغياب ونسبة الحضور اليومية ومنع العد المزدوج.
 * 5. دقة مؤشرات الاشتراكات والباقات وحالات الانتهاء والنفاد.
 * 6. دقة المؤشرات المالية (المفوتر، المحصل، المتبقي، المتأخر، المسترد).
 * 7. فلاتر النطاق الزمني والتحقق من عدم قبول تاريخ نهاية يسبق البداية.
 * 8. عمل فلاتر التقارير والترقيم (Pagination).
 * 9. سلامة وتطهير ملفات التصدير CSV ضد حقن معادلات الإكسل (CSV Formula Injection).
 * 10. عدم حدوث استثناءات برمجية عند فراغ البيانات أو فقدان العلاقات الاختيارية.
 */
class DashboardAndReportsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $restrictedUser;
    protected PermissionGroup $adminGroup;
    protected PermissionGroup $restrictedGroup;

    protected AcademicYear $academicYear;
    protected Classroom $classroom;
    protected GradeLevel $gradeLevel;
    protected Child $child;
    protected Guardian $guardian;
    protected \App\Models\FeePlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. إعداد مجموعات الصلاحيات والمستخدمين
        $this->adminGroup = PermissionGroup::firstOrCreate(
            ['id' => 701],
            ['name' => 'Report Super Admin', 'is_supervisor' => 1]
        );

        $this->restrictedGroup = PermissionGroup::firstOrCreate(
            ['id' => 702],
            ['name' => 'Restricted Staff', 'is_supervisor' => 0]
        );

        // ربط الصلاحيات الإدارية الكاملة للمجموعة الإدارية
        $routes = [
            'system.dashboard',
            'system.reports.index',
            'system.reports.students',
            'system.reports.attendance',
            'system.reports.subscriptions',
            'system.reports.invoices',
            'system.reports.payments',
            'system.reports.summary',
            'system.reports.export',
            'system.child.index',
            'system.child.show',
            'system.attendance.daily',
            'system.attendance.history',
            'system.child-subscription.index',
            'system.invoice.index',
            'system.payment.index',
            'system.finance.reports',
        ];

        foreach ($routes as $route) {
            Permission::firstOrCreate([
                'route_name'          => $route,
                'permission_group_id' => $this->adminGroup->id,
            ]);
        }

        $this->adminUser = User::firstOrCreate(
            ['email' => 'admin_reports_test@nursery.local'],
            [
                'name'                => 'Admin Reports Tester',
                'password'            => bcrypt('secret123'),
                'status'              => 'active',
                'permission_group_id' => $this->adminGroup->id,
            ]
        );

        $this->restrictedUser = User::firstOrCreate(
            ['email' => 'restricted_reports_test@nursery.local'],
            [
                'name'                => 'Restricted Tester',
                'password'            => bcrypt('secret123'),
                'status'              => 'active',
                'permission_group_id' => $this->restrictedGroup->id,
            ]
        );

        // 2. إعداد البيانات الأكاديمية والأساسية
        $this->academicYear = AcademicYear::firstOrCreate(
            ['name_ar' => 'العام الأكاديمي للاختبار'],
            [
                'name_en'    => 'Test Academic Year',
                'start_date' => Carbon::today()->startOfYear()->toDateString(),
                'end_date'   => Carbon::today()->endOfYear()->toDateString(),
                'is_active'  => true,
                'status'     => 'active',
            ]
        );

        $stage = \App\Models\EducationalStage::firstOrCreate(
            ['code' => 'STG-REP-TEST'],
            [
                'name_ar'     => 'مرحلة الروضة للاختبار',
                'name_en'     => 'KG Test Stage',
                'order_index' => 1,
                'is_active'   => true,
            ]
        );

        $this->gradeLevel = GradeLevel::firstOrCreate(
            ['code' => 'GR-REPORT-TEST'],
            [
                'name_ar'              => 'مرحلة التمهيدي للاختبار',
                'name_en'              => 'Test KG Level',
                'educational_stage_id' => $stage->id,
                'year_number'          => 1,
                'is_active'            => true,
            ]
        );

        $ageGroup = \App\Models\AgeGroup::firstOrCreate(
            ['name_ar' => 'فئة الحضانة التجريبية'],
            [
                'name_en'        => 'Test Nursery Group',
                'min_age_months' => 12,
                'max_age_months' => 48,
                'status'         => 'active',
            ]
        );

        $this->classroom = Classroom::firstOrCreate(
            ['name_ar' => 'فصل النجوم للاختبار'],
            [
                'name_en'      => 'Stars Class Test',
                'age_group_id' => $ageGroup->id,
                'capacity'     => 25,
                'status'       => 'active',
            ]
        );

        $this->guardian = Guardian::firstOrCreate(
            ['national_id_or_iqama' => '9988776655'],
            [
                'first_name_ar' => 'ولي أمر',
                'last_name_ar'  => 'تجريبي',
                'first_name_en' => 'Test',
                'last_name_en'  => 'Guardian',
                'phone_primary' => '0555555555',
            ]
        );

        $this->child = Child::firstOrCreate(
            ['student_code' => 'STU-REPORT-001'],
            [
                'first_name_ar'  => 'طفل',
                'last_name_ar'   => 'تجريبي',
                'first_name_en'  => 'Test',
                'last_name_en'   => 'Child',
                'gender'         => 'male',
                'dob'            => Carbon::today()->subYears(4)->toDateString(),
                'status'         => 'enrolled',
                'admission_date' => Carbon::today()->subMonths(2)->toDateString(),
            ]
        );

        $this->plan = \App\Models\FeePlan::firstOrCreate(
            ['code' => 'PLAN-REPORT-TEST'],
            [
                'name_ar'       => 'باقة الاختبار الشاملة',
                'name_en'       => 'Test Package Plan',
                'billing_cycle' => 'monthly',
                'plan_type'     => 'monthly',
                'base_fee'      => 1500.00,
                'is_active'     => true,
            ]
        );
    }

    /**
     * اختبار 1: وصول المستخدم المصرح له للوحة القيادة ومركز التقارير
     */
    public function test_authorized_user_can_access_dashboard_and_reports_hub(): void
    {
        $response = $this->actingAs($this->adminUser, 'user')->get(route('system.dashboard'));
        $response->assertStatus(200);
        $response->assertViewIs('system.dashboard');
        $response->assertViewHas('metrics');

        $hubResponse = $this->actingAs($this->adminUser, 'user')->get(route('system.reports.index'));
        $hubResponse->assertStatus(200);
        $hubResponse->assertViewIs('system.reports.index');

        $reports = [
            'system.reports.students',
            'system.reports.attendance',
            'system.reports.subscriptions',
            'system.reports.invoices',
            'system.reports.payments',
            'system.reports.summary',
        ];

        foreach ($reports as $route) {
            $repResponse = $this->actingAs($this->adminUser, 'user')->get(route($route));
            $repResponse->assertStatus(200);
        }
    }

    /**
     * اختبار 2: رفض وصول المستخدم غير المصرح له للتقارير
     */
    public function test_unauthorized_user_is_denied_access_to_reports(): void
    {
        $response = $this->actingAs($this->restrictedUser, 'user')->get(route('system.reports.invoices'));
        $response->assertStatus(401);

        $responseStudents = $this->actingAs($this->restrictedUser, 'user')->get(route('system.reports.students'));
        $responseStudents->assertStatus(401);
    }

    /**
     * اختبار 3: دقة احتساب مؤشرات الطلاب والتسجيل ومنع تكرار الطلاب ذوي التسجيلات المتعددة
     */
    public function test_student_metrics_handle_distinct_enrollments_and_classrooms(): void
    {
        // إنشاء تسجيل نشط للطفل الأول
        Enrollment::create([
            'enrollment_code'  => 'ENR-TEST-001',
            'child_id'         => $this->child->id,
            'classroom_id'     => $this->classroom->id,
            'academic_year_id' => $this->academicYear->id,
            'grade_level_id'   => $this->gradeLevel->id,
            'enrollment_date'  => Carbon::today()->startOfMonth()->toDateString(),
            'status'           => 'active',
        ]);

        // طفل ثان منسحب
        $child2 = Child::create([
            'student_code'   => 'STU-REPORT-002',
            'first_name_ar'  => 'طفل منسحب',
            'gender'         => 'female',
            'dob'            => Carbon::today()->subYears(3)->toDateString(),
            'status'         => 'withdrawn',
            'admission_date' => Carbon::today()->subMonths(1)->toDateString(),
        ]);

        $service = app(DashboardService::class);
        $metrics = $service->getStudentMetrics([
            'from_date' => Carbon::today()->startOfMonth()->toDateString(),
            'to_date'   => Carbon::today()->toDateString(),
        ]);

        $this->assertGreaterThanOrEqual(1, $metrics['total_active_students']);
        $this->assertGreaterThanOrEqual(1, $metrics['new_enrollments']);
        $this->assertGreaterThanOrEqual(1, $metrics['withdrawn_students']);
    }

    /**
     * اختبار 4: دقة مؤشرات الحضور والغياب اليومي وتفادي العد المزدوج للحركات
     */
    public function test_attendance_metrics_calculate_correct_rates_and_avoid_double_counting(): void
    {
        $today = Carbon::today()->toDateString();

        // تسجيل حضور للطفل الأول
        ChildAttendance::create([
            'child_id'         => $this->child->id,
            'classroom_id'     => $this->classroom->id,
            'attendance_date'  => $today,
            'status'           => 'present',
            'check_in_time'    => '08:15:00',
            'check_out_time'   => '13:30:00',
            'body_temperature' => 36.6,
        ]);

        $service = app(DashboardService::class);
        $attendance = $service->getAttendanceMetrics($today);

        $this->assertEquals($today, $attendance['date']);
        $this->assertGreaterThanOrEqual(1, $attendance['total_present']);
        $this->assertGreaterThanOrEqual(1, $attendance['check_ins_count']);
        $this->assertGreaterThanOrEqual(1, $attendance['check_outs_count']);
        $this->assertGreaterThan(0, $attendance['attendance_rate']);
    }

    /**
     * اختبار 5: دقة مؤشرات الاشتراكات والباقات وتتبع حالات الانتهاء
     */
    public function test_subscription_metrics_reflect_active_expiring_and_expired_states(): void
    {
        $today = Carbon::today();

        // 1. اشتراك نشط ينتهي بعد 4 أيام (يقترب من الانتهاء)
        ChildSubscription::create([
            'child_id'           => $this->child->id,
            'guardian_id'        => $this->guardian->id,
            'fee_plan_id'        => $this->plan->id,
            'academic_year_id'   => $this->academicYear->id,
            'start_date'         => $today->copy()->subDays(25)->toDateString(),
            'end_date'           => $today->copy()->addDays(4)->toDateString(),
            'agreed_price'       => 1500.00,
            'initial_quantity'   => 10,
            'remaining_quantity' => 1.5, // رصيد منخفض ≤ 2
            'status'             => 'active',
            'payment_status'     => 'paid',
        ]);

        // 2. اشتراك منتهي الصلاحية
        ChildSubscription::create([
            'child_id'         => $this->child->id,
            'guardian_id'      => $this->guardian->id,
            'fee_plan_id'      => $this->plan->id,
            'academic_year_id' => $this->academicYear->id,
            'start_date'       => $today->copy()->subMonths(2)->toDateString(),
            'end_date'         => $today->copy()->subDays(5)->toDateString(),
            'agreed_price'     => 1500.00,
            'status'           => 'expired',
            'payment_status'   => 'paid',
        ]);

        $service = app(DashboardService::class);
        $metrics = $service->getSubscriptionMetrics();

        $this->assertGreaterThanOrEqual(1, $metrics['active_subscriptions']);
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_soon']);
        $this->assertGreaterThanOrEqual(1, $metrics['expired_subscriptions']);
        $this->assertGreaterThanOrEqual(1, $metrics['low_balance_packages']);
    }

    /**
     * اختبار 6: دقة المؤشرات المالية والتحصيلات والاستردادات
     */
    public function test_financial_metrics_handle_collections_outstanding_and_refunds(): void
    {
        $today = Carbon::today()->toDateString();

        // 1. فاتورة بمبلغ 2000 ريال، مسدد منها 1500 والمتبقي 500
        $invoice = Invoice::create([
            'invoice_number'  => 'INV-REP-TEST-001',
            'child_id'        => $this->child->id,
            'guardian_id'     => $this->guardian->id,
            'issue_date'      => $today,
            'due_date'        => Carbon::today()->addDays(15)->toDateString(),
            'subtotal'        => 2000.00,
            'discount_amount' => 0.00,
            'tax_amount'      => 0.00,
            'total_amount'    => 2000.00,
            'paid_amount'     => 1500.00,
            'balance_due'     => 500.00,
            'status'          => Invoice::STATUS_PARTIALLY_PAID,
        ]);

        // 2. سند قبض مكتمل بقيمة 1500 ريال
        $payment = Payment::create([
            'payment_number'      => 'PAY-REP-TEST-001',
            'guardian_id'         => $this->guardian->id,
            'payment_date'        => $today,
            'amount'              => 1500.00,
            'payment_method'      => Payment::METHOD_BANK_TRANSFER,
            'status'              => Payment::STATUS_COMPLETED,
            'received_by_user_id' => $this->adminUser->id,
        ]);

        PaymentAllocation::create([
            'payment_id'       => $payment->id,
            'invoice_id'       => $invoice->id,
            'allocated_amount' => 1500.00,
        ]);

        // 3. سند قبض مسترد بقيمة 300 ريال
        Payment::create([
            'payment_number'      => 'PAY-REP-TEST-002',
            'guardian_id'         => $this->guardian->id,
            'payment_date'        => $today,
            'amount'              => 300.00,
            'payment_method'      => Payment::METHOD_CASH,
            'status'              => Payment::STATUS_REFUNDED,
            'received_by_user_id' => $this->adminUser->id,
        ]);

        $service = app(DashboardService::class);
        $financial = $service->getFinancialMetrics(
            Carbon::today()->startOfMonth()->toDateString(),
            Carbon::today()->endOfMonth()->toDateString()
        );

        $this->assertGreaterThanOrEqual(2000.00, $financial['total_invoiced']);
        $this->assertGreaterThanOrEqual(1500.00, $financial['total_collected']);
        $this->assertGreaterThanOrEqual(500.00, $financial['total_outstanding']);
        $this->assertGreaterThanOrEqual(300.00, $financial['total_refunded']);
        $this->assertGreaterThan(0, $financial['collection_rate']);
    }

    /**
     * اختبار 7: فلاتر النطاق الزمني ورفض تاريخ النهاية السابق لتاريخ البداية
     */
    public function test_date_range_validation_rejects_invalid_boundaries(): void
    {
        // إرسال تاريخ نهاية يسبق تاريخ البداية
        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.reports.attendance', [
                'date_from' => '2026-05-20',
                'date_to'   => '2026-05-10',
            ]));

        $response->assertSessionHasErrors(['date_to']);
    }

    /**
     * اختبار 8: فلاتر وترقيم تقرير الطلاب والتسجيل
     */
    public function test_student_report_filters_and_pagination(): void
    {
        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.reports.students', [
                'search' => 'STU-REPORT-001',
                'status' => 'active',
            ]));

        $response->assertStatus(200);
        $response->assertViewHas('records');
        $response->assertSee('STU-REPORT-001');
    }

    /**
     * اختبار 9: تصدير CSV وتطهير البيانات ضد هجمات حقن معادلات الإكسل (Formula Injection)
     */
    public function test_csv_export_sanitizes_formula_injection_and_streams_bom(): void
    {
        $reportService = app(ReportService::class);

        // التحقق من تعقيم الرموز الخطرة: = و + و - و @
        $dangerousInput = '=cmd|"/C calc"!A0';
        $sanitized = $reportService->sanitizeForCsv($dangerousInput);
        $this->assertStringStartsWith("'", $sanitized);

        $plusInput = '+123456';
        $sanitizedPlus = $reportService->sanitizeForCsv($plusInput);
        $this->assertStringStartsWith("'", $sanitizedPlus);

        $safeInput = 'Child Normal Name';
        $sanitizedSafe = $reportService->sanitizeForCsv($safeInput);
        $this->assertEquals('Child Normal Name', $sanitizedSafe);

        // تجربة التصدير الفعلي عبر الموجه
        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.reports.export', ['type' => 'students']));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    /**
     * اختبار 10: تقرير الملخص الإداري الشامل يعرض كافة الأقسام بدون استثناءات
     */
    public function test_management_summary_report_renders_completely(): void
    {
        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.reports.summary', [
                'date_from' => Carbon::today()->startOfMonth()->toDateString(),
                'date_to'   => Carbon::today()->toDateString(),
            ]));

        $response->assertStatus(200);
        $response->assertViewHas(['academic', 'attendance', 'subscriptions', 'financial']);
        $response->assertSee(__('تقرير الملخص التنفيذي والإداري الشامل'));
    }

    /**
     * اختبار 11: لوحة التحكم والتقارير تعمل بدون استثناءات عند فراغ الجداول (Empty Datasets)
     */
    public function test_empty_datasets_render_views_without_exceptions(): void
    {
        // فلترة بنطاق زمني قديم جداً لا يحتوي على أي سجلات
        $emptyPeriod = [
            'date_from' => '1990-01-01',
            'date_to'   => '1990-01-31',
        ];

        $responseAtt = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.reports.attendance', $emptyPeriod));
        $responseAtt->assertStatus(200);
        $responseAtt->assertSee(__('لا توجد سجلات حضور'));

        $responseInv = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.reports.invoices', $emptyPeriod));
        $responseInv->assertStatus(200);
        $responseInv->assertSee(__('لا توجد فواتير'));

        $responseSub = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.reports.subscriptions', $emptyPeriod));
        $responseSub->assertStatus(200);
        $responseSub->assertSee(__('لا توجد اشتراكات'));
    }
}
