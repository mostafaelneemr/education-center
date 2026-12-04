<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Child;
use App\Models\GradeLevel;
use App\Models\GroupSchedule;
use App\Models\GroupSession;
use App\Models\Guardian;
use App\Models\ParentCommunication;
use App\Models\PermissionGroup;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherSettlement;
use App\Models\User;
use App\Services\Center\GroupEnrollmentService;
use App\Services\Center\TeacherAgreementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * اختبارات المرحلة الرابعة (Sprint 4 - العمليات الأساسية للسنتر):
 * 4.1 ربط الفاتورة بمجموعات الطالب وأسعارها وولي أمره تلقائياً
 * 4.2 جدول مواعيد المجموعات الأسبوعي وكشف تعارض القاعات والمدرسين
 * 4.3 فتح الحصص وتسجيل الحضور والغياب بالكود + تنبيه الغياب التلقائي
 * 4.4 احتساب مستحقات المدرسين وإصدار وصرف كشوف الحسابات
 */
class Sprint4CenterOperationsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Branch $branch;
    protected Room $room1;
    protected Room $room2;
    protected Teacher $teacher1;
    protected Teacher $teacher2;
    protected StudyGroup $group1;
    protected StudyGroup $group2;
    protected Guardian $guardian;
    protected Child $student1;
    protected Child $student2;

    protected function setUp(): void
    {
        parent::setUp();

        $permGroup = PermissionGroup::firstOrCreate(
            ['id' => 144],
            ['name' => 'Sprint 4 Admin', 'is_supervisor' => 1, 'system' => 'master']
        );
        $this->grantAllSystemRoutes($permGroup->id);

        $this->admin = User::create([
            'name'                 => 'Sprint4 Admin ' . uniqid(),
            'email'                => 'sprint4_' . uniqid() . '@example.com',
            'mobile'               => '010' . rand(10000000, 99999999),
            'password'             => bcrypt('secret123'),
            'status'               => 1,
            'permission_group_id'  => $permGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        $year = AcademicYear::firstOrCreate(
            ['name_ar' => 'عام S4'],
            ['name_en' => 'S4 Year', 'start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString(), 'is_active' => true, 'status' => 'active']
        );
        $grade = GradeLevel::forCenter()->first() ?? GradeLevel::create(['code' => 'gr_s4', 'name_ar' => '3 ثانوي', 'name_en' => 'Grade 12', 'year_number' => 3, 'is_active' => true]);
        $subject = Subject::first() ?? Subject::create(['code' => 'subj_s4', 'name_ar' => 'فيزياء', 'name_en' => 'Physics']);

        $this->branch = Branch::create(['name' => 'فرع S4', 'is_active' => true]);
        $this->room1 = Room::create(['branch_id' => $this->branch->id, 'name' => 'قاعة S4-1', 'capacity' => 25, 'is_active' => true]);
        $this->room2 = Room::create(['branch_id' => $this->branch->id, 'name' => 'قاعة S4-2', 'capacity' => 25, 'is_active' => true]);

        $this->teacher1 = Teacher::create(['name' => 'أ. محمد S4', 'phone' => '01091111111', 'status' => 'active']);
        $this->teacher2 = Teacher::create(['name' => 'أ. علي S4', 'phone' => '01092222222', 'status' => 'active']);

        // اتفاق أ. محمد: 300 بالحصة بحد أدنى طالب واحد
        app(TeacherAgreementService::class)->create($this->teacher1, [
            'type'           => 'per_session',
            'rate'           => 300,
            'min_attendance' => 1,
            'effective_from' => now()->startOfMonth()->subMonth()->toDateString(),
        ]);

        $this->group1 = StudyGroup::create([
            'code' => StudyGroup::generateUniqueCode(), 'name_ar' => 'فيزياء S4 - أ', 'name_en' => 'Physics S4 A',
            'branch_id' => $this->branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id,
            'subject_id' => $subject->id, 'teacher_id' => $this->teacher1->id, 'room_id' => $this->room1->id,
            'max_capacity' => 20, 'sessions_per_month' => 4, 'monthly_price' => 450, 'session_price' => 130, 'status' => 'active',
        ]);

        $this->group2 = StudyGroup::create([
            'code' => StudyGroup::generateUniqueCode(), 'name_ar' => 'فيزياء S4 - ب', 'name_en' => 'Physics S4 B',
            'branch_id' => $this->branch->id, 'academic_year_id' => $year->id, 'grade_level_id' => $grade->id,
            'subject_id' => $subject->id, 'teacher_id' => $this->teacher2->id, 'room_id' => $this->room1->id,
            'max_capacity' => 20, 'sessions_per_month' => 4, 'monthly_price' => 400, 'status' => 'active',
        ]);

        $this->guardian = Guardian::create([
            'first_name_ar' => 'سمير', 'last_name_ar' => 'فؤاد', 'first_name_en' => '', 'last_name_en' => '',
            'phone_primary' => '010' . rand(80000000, 89999999), 'status' => 'active',
        ]);

        $this->student1 = Child::create([
            'student_code' => Child::generateUniqueCode(), 'first_name_ar' => 'كريم', 'last_name_ar' => 'سمير',
            'first_name_en' => '', 'last_name_en' => '', 'gender' => 'male', 'grade_level_id' => $grade->id,
            'branch_id' => $this->branch->id, 'status' => 'registered',
        ]);
        $this->student2 = Child::create([
            'student_code' => Child::generateUniqueCode(), 'first_name_ar' => 'ندى', 'last_name_ar' => 'سمير',
            'first_name_en' => '', 'last_name_en' => '', 'gender' => 'female', 'grade_level_id' => $grade->id,
            'branch_id' => $this->branch->id, 'status' => 'registered',
        ]);

        foreach ([$this->student1, $this->student2] as $st) {
            $st->guardians()->attach($this->guardian->id, [
                'relationship' => 'father', 'is_primary' => true, 'is_financial_sponsor' => true, 'can_pickup' => true,
            ]);
            app(GroupEnrollmentService::class)->enroll($st, $this->group1, 'monthly', now()->toDateString());
        }
    }

    public function test_student_billing_info_returns_guardian_and_active_group_prices(): void
    {
        $res = $this->actingAs($this->admin, 'user')
            ->getJson(route('system.invoice.student-billing-info', ['child_id' => $this->student1->id]));

        $res->assertOk()
            ->assertJsonPath('primary_guardian_id', $this->guardian->id)
            ->assertJsonCount(1, 'enrollments')
            ->assertJsonPath('enrollments.0.group_name', 'فيزياء S4 - أ')
            ->assertJsonPath('enrollments.0.billing_type', 'monthly')
            ->assertJsonPath('enrollments.0.price', 450);
    }

    public function test_schedule_detects_room_and_teacher_conflicts(): void
    {
        // إضافة موعد صحيح للمجموعة 1 (السبت 16:00 - 18:00 في قاعة S4-1 مع أ. محمد)
        $ok = $this->actingAs($this->admin, 'user')->post(route('system.center.schedules.store'), [
            'study_group_id' => $this->group1->id,
            'day_of_week'    => 6,
            'start_time'     => '16:00',
            'end_time'       => '18:00',
        ]);
        $ok->assertRedirect();
        $this->assertEquals(1, GroupSchedule::where('study_group_id', $this->group1->id)->count());

        // تعارض قاعة: المجموعة 2 (مدرس مختلف لكن نفس القاعة S4-1 في وقت متداخل 17:00 - 19:00)
        $roomConflict = $this->actingAs($this->admin, 'user')->post(route('system.center.schedules.store'), [
            'study_group_id' => $this->group2->id,
            'day_of_week'    => 6,
            'start_time'     => '17:00',
            'end_time'       => '19:00',
        ]);
        $roomConflict->assertSessionHasErrors(['room_id']);

        // تعارض مدرس: نفس المدرس (أ. محمد) في قاعة مختلفة S4-2 في وقت متداخل 16:30 - 17:30
        $groupSameTeacher = StudyGroup::create([
            'code' => StudyGroup::generateUniqueCode(), 'name_ar' => 'فيزياء S4 - ج', 'name_en' => 'Physics S4 C',
            'branch_id' => $this->branch->id, 'academic_year_id' => $this->group1->academic_year_id,
            'grade_level_id' => $this->group1->grade_level_id, 'subject_id' => $this->group1->subject_id,
            'teacher_id' => $this->teacher1->id, 'room_id' => $this->room2->id,
            'max_capacity' => 20, 'sessions_per_month' => 4, 'monthly_price' => 450, 'status' => 'active',
        ]);

        $teacherConflict = $this->actingAs($this->admin, 'user')->post(route('system.center.schedules.store'), [
            'study_group_id' => $groupSameTeacher->id,
            'day_of_week'    => 6,
            'start_time'     => '16:30',
            'end_time'       => '17:30',
        ]);
        $teacherConflict->assertSessionHasErrors(['start_time']);

        // عرض صفحة الجدول الأسبوعي يعمل بنجاح
        $this->actingAs($this->admin, 'user')
            ->get(route('system.center.schedules.index'))
            ->assertOk()
            ->assertSee('فيزياء S4 - أ');
    }

    public function test_session_attendance_checkin_absence_notification_and_teacher_settlement_lifecycle(): void
    {
        // 1. فتح حصة جديدة
        $openRes = $this->actingAs($this->admin, 'user')->post(route('system.center.sessions.store'), [
            'study_group_id' => $this->group1->id,
            'session_date'   => now()->toDateString(),
            'start_time'     => '16:00',
            'end_time'       => '18:00',
            'topic'          => 'مراجعة الكهرباء',
        ]);
        $session = GroupSession::where('study_group_id', $this->group1->id)->latest('id')->firstOrFail();
        $openRes->assertRedirect(route('system.center.sessions.show', $session->id));

        // 2. تسجيل حضور سريع بالكود للطالب 1
        $this->actingAs($this->admin, 'user')->post(route('system.center.sessions.check-in', $session->id), [
            'student_code' => $this->student1->student_code,
        ])->assertRedirect(route('system.center.sessions.show', $session->id));

        // 3. حفظ كشف الحضور (طالب 1 حاضر، طالب 2 غائب + إرسال تنبيه غياب + اعتماد الحصة كمكتملة)
        $this->actingAs($this->admin, 'user')->post(route('system.center.sessions.attendance', $session->id), [
            'attendance' => [
                $this->student1->id => ['status' => 'present', 'notes' => 'ممتاز'],
                $this->student2->id => ['status' => 'absent', 'notes' => ''],
            ],
            'notify_absent'    => 1,
            'complete_session' => 1,
        ])->assertRedirect(route('system.center.sessions.show', $session->id));

        $this->assertEquals('completed', $session->fresh()->status);
        $this->assertEquals(1, $session->presentAttendances()->count());

        // التحقق من إرسال تنبيه غياب لولي الأمر للطالب 2
        $this->assertTrue(
            ParentCommunication::where('guardian_id', $this->guardian->id)
                ->where('child_id', $this->student2->id)
                ->where('category', 'attendance')
                ->exists()
        );

        // 4. معاينة حساب مستحقات أ. محمد (1 حصة مكتملة × 300 = 300)
        $previewRes = $this->actingAs($this->admin, 'user')->getJson(route('system.center.settlements.preview', [
            'teacher_id'  => $this->teacher1->id,
            'period_from' => now()->startOfMonth()->toDateString(),
            'period_to'   => now()->toDateString(),
        ]));
        $previewRes->assertOk()
            ->assertJsonPath('sessions_count', 1)
            ->assertJsonPath('present_students_count', 1)
            ->assertJsonPath('gross_amount', 300);

        // 5. إصدار كشف مستحقات (300 + 50 مكافأة - 20 خصم = 330 صافي)
        $this->actingAs($this->admin, 'user')->post(route('system.center.settlements.store'), [
            'teacher_id'  => $this->teacher1->id,
            'period_from' => now()->startOfMonth()->toDateString(),
            'period_to'   => now()->toDateString(),
            'bonuses'     => 50,
            'deductions'  => 20,
            'notes'       => 'تسوية شهرية اختبار',
        ])->assertRedirect();

        $settlement = TeacherSettlement::where('teacher_id', $this->teacher1->id)->latest('id')->firstOrFail();
        $this->assertEquals(330.0, (float) $settlement->net_amount);
        $this->assertEquals('draft', $settlement->status);

        // 6. صرف المستحقات وطباعة سند الصرف
        $this->actingAs($this->admin, 'user')->post(route('system.center.settlements.pay', $settlement->id), [
            'paid_at'          => now()->toDateString(),
            'payment_method'   => 'cash',
            'reference_number' => 'PAY-T-001',
        ])->assertRedirect(route('system.center.settlements.show', $settlement->id));

        $this->assertEquals('paid', $settlement->fresh()->status);

        $this->actingAs($this->admin, 'user')
            ->get(route('system.center.settlements.receipt', $settlement->id))
            ->assertOk()
            ->assertSee($settlement->settlement_number)
            ->assertSee('330.00');
    }
}
