<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Child;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\PermissionGroup;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Center\GroupEnrollmentService;
use App\Services\DashboardService;
use App\Services\ReportService;
use App\Support\CenterProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * اختبارات الانحدار لـ Sprint 2:
 * 2.1 صلاحيات موديولات السنتر في Permission Groups
 * 2.2 توحيد روابط ملفات الطلاب وأولياء الأمور (إلغاء روابط الحضانة القديمة)
 * 2.3 توحيد العملة (ج.م / ر.س) واسم السنتر وكود الدولة من CenterProfile
 * 2.4 ربط لوحة التحكم وتقارير الطلاب والملخص التنفيذي ببيانات مجموعات السنتر
 */
class Sprint2IntegrationRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Guardian $guardian;
    protected Child $student;
    protected StudyGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        CenterProfile::save(CenterProfile::KEY_COUNTRY, 'eg');
        CenterProfile::save(CenterProfile::KEY_NAME, 'سنتر النخبة للاختبار');

        $permGroup = PermissionGroup::firstOrCreate(
            ['id' => 142],
            ['name' => 'Sprint 2 Admin', 'is_supervisor' => 1, 'system' => 'master']
        );
        $this->grantAllSystemRoutes($permGroup->id);

        $this->admin = User::create([
            'name'                 => 'Sprint2 Admin ' . uniqid(),
            'email'                => 'sprint2_' . uniqid() . '@example.com',
            'mobile'               => '010' . rand(10000000, 99999999),
            'password'             => bcrypt('secret123'),
            'status'               => 1,
            'permission_group_id'  => $permGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        $year = AcademicYear::firstOrCreate(
            ['name_ar' => 'عام Sprint2'],
            ['name_en' => 'Sprint2 Year', 'start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString(), 'is_active' => true, 'status' => 'active']
        );
        $branch = Branch::create(['name' => 'فرع Sprint2', 'is_active' => true]);
        $room = Room::create(['branch_id' => $branch->id, 'name' => 'قاعة S2', 'capacity' => 25, 'is_active' => true]);
        $teacher = Teacher::create(['name' => 'أ. اختبار S2', 'phone' => '01099990000', 'status' => 'active']);
        $grade = GradeLevel::first() ?? GradeLevel::create(['code' => 'gr_s2', 'name_ar' => '3 ثانوي', 'name_en' => 'Grade 12', 'sort_order' => 1]);
        $subject = Subject::first() ?? Subject::create(['code' => 'subj_s2', 'name_ar' => 'فيزياء', 'name_en' => 'Physics']);

        $this->group = StudyGroup::create([
            'code'               => StudyGroup::generateUniqueCode(),
            'name_ar'            => 'مجموعة فيزياء Sprint2',
            'name_en'            => 'Physics Sprint2',
            'branch_id'          => $branch->id,
            'academic_year_id'   => $year->id,
            'grade_level_id'     => $grade->id,
            'subject_id'         => $subject->id,
            'teacher_id'         => $teacher->id,
            'room_id'            => $room->id,
            'max_capacity'       => 20,
            'sessions_per_month' => 4,
            'monthly_price'      => 350,
            'status'             => 'active',
        ]);

        $this->guardian = Guardian::create([
            'first_name_ar' => 'خالد',
            'last_name_ar'  => 'سالم',
            'first_name_en' => '',
            'last_name_en'  => '',
            'phone_primary' => '010' . rand(10000000, 99999999),
            'status'        => 'active',
        ]);

        $this->student = Child::create([
            'student_code'   => Child::generateUniqueCode(),
            'first_name_ar'  => 'عمر',
            'last_name_ar'   => 'خالد',
            'first_name_en'  => '',
            'last_name_en'   => '',
            'gender'         => 'male',
            'grade_level_id' => $grade->id,
            'branch_id'      => $branch->id,
            'status'         => 'registered',
            'admission_date' => now()->toDateString(),
        ]);

        $this->student->guardians()->attach($this->guardian->id, [
            'relationship'         => 'father',
            'is_primary'           => true,
            'is_financial_sponsor' => true,
            'can_pickup'           => true,
        ]);

        app(GroupEnrollmentService::class)->enroll($this->student, $this->group, 'monthly', now()->toDateString());
    }

    public function test_center_permissions_exist_and_work_for_custom_reception_role(): void
    {
        $createPage = $this->actingAs($this->admin, 'user')->get(route('system.permission-group.create'));
        $createPage->assertOk()
            ->assertSee('طلاب السنتر')
            ->assertSee('المجموعات الدراسية')
            ->assertSee('المدرسون واتفاقات المحاسبة')
            ->assertSee('الفروع')
            ->assertSee('القاعات')
            ->assertSee('إعدادات المنشأة')
            ->assertDontSee('Git version control')
            ->assertDontSee('View shipping log');

        // إنشاء دور مخصص لموظف استقبال بصلاحيات طلاب السنتر والمجموعات فقط
        $storeRes = $this->actingAs($this->admin, 'user')->postJson(route('system.permission-group.store'), [
            'name'        => 'موظف استقبال سنتر ' . uniqid(),
            'permissions' => ['عرض طلاب السنتر', 'عرض المجموعات', 'إدارة إعدادات المنشأة'],
        ]);
        $storeRes->assertOk()->assertJsonPath('status', true);

        $role = PermissionGroup::latest('id')->firstOrFail();
        $receptionist = User::create([
            'name'                 => 'Receptionist QA',
            'email'                => 'recep_' . uniqid() . '@example.com',
            'mobile'               => '010' . rand(10000000, 99999999),
            'password'             => bcrypt('secret123'),
            'status'               => 1,
            'permission_group_id'  => $role->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        // مسموح له بالدخول لشاشات السنتر المصرح بها
        $this->actingAs($receptionist, 'user')->get(route('system.center.students.index'))->assertOk();
        $this->actingAs($receptionist, 'user')->get(route('system.center.groups.index'))->assertOk();
        $this->actingAs($receptionist, 'user')->get(route('system.center-settings.index'))->assertOk();

        // ممنوع من شاشة المستخدمين غير المصرح بها (النظام يُرجع 401 لغير المصرح لهم)
        $denied = $this->actingAs($receptionist, 'user')->get(route('system.user.index'));
        $this->assertTrue(in_array($denied->getStatusCode(), [401, 403], true));
    }

    public function test_student_and_guardian_cross_links_point_to_center_student_profile(): void
    {
        $expectedStudentUrl = route('system.center.students.show', $this->student->id);
        $expectedGuardianUrl = route('system.guardian.show', $this->guardian->id);

        $guardianPage = $this->actingAs($this->admin, 'user')->get(route('system.guardian.show', $this->guardian->id));
        $guardianPage->assertOk()
            ->assertSee($expectedStudentUrl, false)
            ->assertDontSee(route('system.child.show', $this->student->id), false);

        $studentPage = $this->actingAs($this->admin, 'user')->get($expectedStudentUrl);
        $studentPage->assertOk()
            ->assertSee($expectedGuardianUrl, false);

        $reportPage = $this->actingAs($this->admin, 'user')->get(route('system.reports.students'));
        $reportPage->assertOk()
            ->assertSee($expectedStudentUrl, false)
            ->assertDontSee(route('system.child.show', $this->student->id), false);
    }

    public function test_currency_center_name_and_user_phone_code_follow_center_profile(): void
    {
        app()->setLocale('ar');

        $dashboard = $this->actingAs($this->admin, 'user')->get(route('system.dashboard'));
        $dashboard->assertOk()
            ->assertSee('ج.م')
            ->assertDontSee('المتحصلات (ر.س)')
            ->assertDontSee('<span class="fs-6 text-muted">ر.س</span>', false);

        $summary = $this->actingAs($this->admin, 'user')->get(route('system.reports.summary'));
        $summary->assertOk()
            ->assertSee('سنتر النخبة للاختبار')
            ->assertSee('القيمة المعتمدة (ج.م)')
            ->assertDontSee('نظام إدارة المركز التعليمي والحضانة')
            ->assertDontSee('القيمة المعتمدة (ر.س)');

        $invoicesReport = $this->actingAs($this->admin, 'user')->get(route('system.reports.invoices'));
        $invoicesReport->assertOk()
            ->assertSee('ج.م')
            ->assertDontSee('<span class="fs-7 text-muted">ر.س</span>', false);

        $paymentsReport = $this->actingAs($this->admin, 'user')->get(route('system.reports.payments'));
        $paymentsReport->assertOk()
            ->assertSee('ج.م')
            ->assertDontSee('<span class="fs-7 text-muted">ر.س</span>', false)
            ->assertDontSee('<span class="fs-8 text-muted">ر.س</span>', false);

        $payment = Payment::create([
            'payment_number' => Payment::generateUniquePaymentNumber(),
            'guardian_id'    => $this->guardian->id,
            'payment_date'   => now()->toDateString(),
            'amount'         => 350,
            'payment_method' => Payment::METHOD_CASH,
            'status'         => Payment::STATUS_COMPLETED,
            'received_by_user_id' => $this->admin->id,
        ]);

        $receipt = $this->actingAs($this->admin, 'user')->get(route('system.payment.receipt', $payment->id));
        $receipt->assertOk()
            ->assertSee('سنتر النخبة للاختبار')
            ->assertSee('350.00 ج.م')
            ->assertDontSee('المركز التعليمي / الحضانة')
            ->assertDontSee('عملة الحساب');

        $userCreate = $this->actingAs($this->admin, 'user')->get(route('system.user.create'));
        $userCreate->assertOk()
            ->assertSee("initialCountry: 'eg'", false);
    }

    public function test_dashboard_and_reports_reflect_live_center_group_enrollments(): void
    {
        $period = [
            'from_date' => now()->startOfMonth()->toDateString(),
            'to_date'   => now()->toDateString(),
        ];

        $dashboardMetrics = app(DashboardService::class)->getStudentMetrics($period);
        $this->assertGreaterThanOrEqual(1, $dashboardMetrics['total_active_students']);
        $this->assertGreaterThanOrEqual(1, $dashboardMetrics['new_enrollments']);

        $summaryData = app(ReportService::class)->getManagementSummaryReport([
            'date_from' => $period['from_date'],
            'date_to'   => $period['to_date'],
        ]);
        $this->assertGreaterThanOrEqual(1, $summaryData['academic']['total_enrolled']);
        $this->assertGreaterThanOrEqual(1, $summaryData['academic']['new_enrollments']);
        $this->assertGreaterThanOrEqual(1, $summaryData['subscriptions']['active_subscriptions']);

        $filteredStudents = $this->actingAs($this->admin, 'user')
            ->get(route('system.reports.students', ['study_group_id' => $this->group->id]));
        $filteredStudents->assertOk()
            ->assertSee($this->student->full_name)
            ->assertSee('مجموعة فيزياء Sprint2');
    }
}
