<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Child;
use App\Models\GradeLevel;
use App\Models\GroupEnrollment;
use App\Models\PermissionGroup;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Center\GroupEnrollmentService;
use App\Services\Center\TeacherAgreementService;
use App\Support\History;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * المرحلة الأولى من السنتر: الفروع والقاعات والمدرسون واتفاقاتهم والمجموعات وتسجيل الطلاب والسجل
 */
class CenterFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Branch $branch;
    protected Room $room;
    protected Teacher $teacher;
    protected GradeLevel $grade;
    protected Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::firstOrCreate(['id' => 140], ['name' => 'Center Admin Test', 'is_supervisor' => 1, 'system' => 'master']);
        $this->grantAllSystemRoutes($group->id);
        $this->admin = User::create([
            'name' => 'Center Admin', 'email' => 'center_admin_' . uniqid() . '@example.com', 'password' => bcrypt('secret123'),
            'status' => 1, 'permission_group_id' => $group->id, 'default_language' => 'ar', 'force_reset_password' => 0,
        ]);
        $this->actingAs($this->admin, 'user');

        AcademicYear::firstOrCreate(['name_ar' => 'عام السنتر التجريبي'], [
            'name_en' => 'Center Test Year', 'start_date' => now()->startOfYear()->toDateString(),
            'end_date' => now()->endOfYear()->toDateString(), 'is_active' => true, 'status' => 'active',
        ]);
        $this->branch = Branch::create(['name' => 'فرع الاختبار', 'is_active' => true]);
        $this->room = Room::create(['branch_id' => $this->branch->id, 'name' => 'قاعة ' . uniqid(), 'capacity' => 30, 'is_active' => true]);
        $this->teacher = Teacher::create(['name' => 'أ. أحمد', 'phone' => '01000000000', 'status' => 'active']);
        $this->grade = GradeLevel::firstOrFail();
        $this->subject = Subject::firstOrFail();
    }

    private function makeGroup(array $attrs = []): StudyGroup
    {
        return StudyGroup::create(array_merge([
            'code' => StudyGroup::generateUniqueCode(), 'branch_id' => $this->branch->id, 'name_ar' => 'فيزياء ' . uniqid(), 'name_en' => 'Physics',
            'academic_year_id' => AcademicYear::orderByDesc('id')->value('id'), 'grade_level_id' => $this->grade->id, 'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id, 'room_id' => $this->room->id, 'max_capacity' => 2, 'sessions_per_month' => 4,
            'monthly_price' => 400, 'half_month_price' => 220, 'session_price' => null, 'status' => 'active',
        ], $attrs));
    }

    private function makeStudent(string $name = 'طالب'): Child
    {
        return Child::create([
            'first_name_ar' => $name, 'last_name_ar' => 'اختبار', 'gender' => 'male', 'status' => 'registered',
            'admission_date' => now()->toDateString(), 'grade_level_id' => $this->grade->id, 'student_code' => Child::generateUniqueCode(),
        ]);
    }

    public function test_new_agreement_closes_the_previous_one_and_group_agreement_wins(): void
    {
        $service = app(TeacherAgreementService::class);
        $first = $service->create($this->teacher, ['type' => 'per_session', 'rate' => 300, 'effective_from' => '2026-01-01']);
        $second = $service->create($this->teacher, ['type' => 'monthly', 'rate' => 5000, 'effective_from' => '2026-03-01']);

        $this->assertSame('2026-02-28', $first->fresh()->effective_to->toDateString());
        $this->assertNull($second->fresh()->effective_to);
        $this->assertSame('per_session', $this->teacher->agreementFor(null, '2026-02-15')->type);
        $this->assertSame('monthly', $this->teacher->agreementFor(null, '2026-03-15')->type);

        $group = $this->makeGroup();
        $service->create($this->teacher, ['type' => 'percentage', 'rate' => 60, 'effective_from' => '2026-03-01', 'study_group_id' => $group->id]);
        $this->assertSame('percentage', $this->teacher->agreementFor($group->id, '2026-04-01')->type);
        $this->assertSame('monthly', $this->teacher->agreementFor(null, '2026-04-01')->type, 'الاتفاق الخاص بمجموعة لا يغيّر الافتراضي');

        $this->expectException(ValidationException::class);
        $service->create($this->teacher, ['type' => 'monthly', 'rate' => 4000, 'effective_from' => '2026-02-01']);
    }

    public function test_enrollment_respects_capacity_duplicates_and_available_prices(): void
    {
        $service = app(GroupEnrollmentService::class);
        $group = $this->makeGroup();
        [$a, $b, $c] = [$this->makeStudent('أ'), $this->makeStudent('ب'), $this->makeStudent('ج')];

        $service->enroll($a, $group, 'monthly');
        $service->enroll($b, $group, 'half_month');
        $this->assertSame(0, $group->fresh()->available_seats);

        try {
            $service->enroll($c, $group, 'monthly');
            $this->fail('كان يجب رفض التسجيل في مجموعة مكتملة');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('study_group_id', $e->errors());
        }

        $other = $this->makeGroup(['max_capacity' => 10]);
        try {
            $service->enroll($c, $other, 'per_session');
            $this->fail('كان يجب رفض طريقة دفع بدون سعر');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('billing_type', $e->errors());
        }

        $service->enroll($c, $other, 'monthly');
        $this->expectException(ValidationException::class);
        $service->enroll($c, $other, 'monthly');
    }

    public function test_transfer_and_withdraw_are_recorded_in_student_history(): void
    {
        $service = app(GroupEnrollmentService::class);
        $from = $this->makeGroup(['max_capacity' => 5]);
        $to = $this->makeGroup(['max_capacity' => 5]);
        $student = $this->makeStudent();

        $enrollment = $service->enroll($student, $from, 'monthly');
        $new = $service->transfer($enrollment, $to);

        $this->assertSame('transferred', $enrollment->fresh()->status);
        $this->assertSame('active', $new->status);
        $this->assertSame($to->id, $new->study_group_id);

        $service->withdraw($new->fresh(), 'سفر');
        $this->assertSame('withdrawn', $new->fresh()->status);
        $this->assertSame(0, GroupEnrollment::where('child_id', $student->id)->where('status', 'active')->count());

        $events = History::for($student)->where('log_name', History::LOG_NAME)->pluck('description')->implode("\n");
        $this->assertStringContainsString('سُجّل في مجموعة ' . $from->name_ar, $events);
        $this->assertStringContainsString('انتقل من مجموعة ' . $from->name_ar . ' إلى ' . $to->name_ar, $events);
        $this->assertStringContainsString('انسحب من مجموعة ' . $to->name_ar, $events);
        $this->assertStringContainsString('سفر', $events);
    }

    public function test_center_pages_render_and_forms_work(): void
    {
        $group = $this->makeGroup(['max_capacity' => 5]);
        app(TeacherAgreementService::class)->create($this->teacher, ['type' => 'per_student', 'rate' => 15, 'min_attendance' => 3, 'effective_from' => now()->toDateString()]);

        $this->post(route('system.center.students.store'), [
            'first_name_ar' => 'سارة', 'last_name_ar' => 'محمود', 'gender' => 'female', 'grade_level_id' => $this->grade->id,
            'branch_id' => $this->branch->id, 'guardian_name' => 'محمود', 'guardian_phone' => '0109' . rand(1000000, 9999999),
        ])->assertRedirect();
        $student = Child::where('first_name_ar', 'سارة')->latest('id')->firstOrFail();
        $this->assertCount(1, $student->guardians);

        $this->post(route('system.center.groups.enroll', $group->id), ['child_id' => $student->id, 'billing_type' => 'half_month'])->assertRedirect();
        $this->assertSame('half_month', GroupEnrollment::where('child_id', $student->id)->value('billing_type'));

        // مجموعة بدون أي سعر تُرفض
        $this->post(route('system.center.groups.store'), [
            'name_ar' => 'بدون سعر', 'branch_id' => $this->branch->id, 'grade_level_id' => $this->grade->id, 'subject_id' => $this->subject->id,
            'max_capacity' => 10, 'sessions_per_month' => 4, 'status' => 'active',
        ])->assertSessionHasErrors('monthly_price');

        foreach ([
            route('system.center.branches.index'), route('system.center.rooms.index'), route('system.center.teachers.index'),
            route('system.center.teachers.show', $this->teacher->id), route('system.center.teachers.create'),
            route('system.center.groups.index'), route('system.center.groups.show', $group->id), route('system.center.groups.create'),
            route('system.center.students.index'), route('system.center.students.show', $student->id), route('system.center.students.create'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('system.center.students.show', $student->id))->assertSee('سُجّل في مجموعة ' . $group->name_ar);
        $this->get(route('system.center.teachers.show', $this->teacher->id))->assertSee('بالطالب الحاضر');
    }
}
