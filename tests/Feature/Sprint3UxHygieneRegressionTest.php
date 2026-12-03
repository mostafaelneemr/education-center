<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Child;
use App\Models\EducationalStage;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\PermissionGroup;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Center\GroupEnrollmentService;
use App\Support\History;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * اختبارات الانحدار لـ Sprint 3 (تجربة المستخدم ونظافة البيانات):
 * 3.1 استبعاد صفوف الحضانة (بيبي كلاس) كاختيار افتراضي في فورمات السنتر
 * 3.2 فلترة القاعات حسب الفرع في فورم المجموعة
 * 3.3 مودال سبب الانسحاب، تسجيل حركة النقل للخارج في سجل المجموعة القديمة، وبحث المجموعات
 * 3.4 عدم تكرار اسم العائلة في ولي الأمر التلقائي، وعرض أرقام الهواتف في التواصل بدون أقواس فارغة
 */
class Sprint3UxHygieneRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Branch $branchA;
    protected Branch $branchB;
    protected Room $roomA;
    protected Room $roomB;
    protected GradeLevel $secGrade;
    protected Subject $subject;
    protected Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $permGroup = PermissionGroup::firstOrCreate(
            ['id' => 143],
            ['name' => 'Sprint 3 Admin', 'is_supervisor' => 1, 'system' => 'master']
        );
        $this->grantAllSystemRoutes($permGroup->id);

        $this->admin = User::create([
            'name'                 => 'Sprint3 Admin ' . uniqid(),
            'email'                => 'sprint3_' . uniqid() . '@example.com',
            'mobile'               => '010' . rand(10000000, 99999999),
            'password'             => bcrypt('secret123'),
            'status'               => 1,
            'permission_group_id'  => $permGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        $nurseryStage = EducationalStage::firstOrCreate(
            ['code' => 'stage_nursery'],
            ['name_ar' => 'مرحلة رياض الأطفال', 'name_en' => 'Nursery', 'order_index' => 1, 'is_active' => true]
        );
        GradeLevel::firstOrCreate(
            ['code' => 'gr_nursery_baby'],
            ['educational_stage_id' => $nurseryStage->id, 'name_ar' => 'بيبي كلاس (رضع)', 'name_en' => 'Baby Class', 'year_number' => 1, 'is_active' => true]
        );

        $secStage = EducationalStage::firstOrCreate(
            ['code' => 'stage_secondary'],
            ['name_ar' => 'المرحلة الثانوية', 'name_en' => 'Secondary', 'order_index' => 4, 'is_active' => true]
        );
        $this->secGrade = GradeLevel::firstOrCreate(
            ['code' => 'gr_sec_3'],
            ['educational_stage_id' => $secStage->id, 'name_ar' => 'الصف الثالث الثانوي (الثانوية العامة)', 'name_en' => 'Grade 3 Secondary', 'year_number' => 3, 'is_active' => true]
        );

        $this->subject = Subject::firstOrCreate(
            ['code' => 'subj_physics'],
            ['name_ar' => 'الفيزياء', 'name_en' => 'Physics', 'department' => 'Sciences', 'is_active' => true]
        );

        $this->branchA = Branch::create(['name' => 'فرع أ S3', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'فرع ب S3', 'is_active' => true]);
        $this->roomA = Room::create(['branch_id' => $this->branchA->id, 'name' => 'قاعة أ S3', 'capacity' => 25, 'is_active' => true]);
        $this->roomB = Room::create(['branch_id' => $this->branchB->id, 'name' => 'قاعة ب S3', 'capacity' => 20, 'is_active' => true]);
        $this->teacher = Teacher::create(['name' => 'أ. مدرس S3', 'phone' => '01090000001', 'status' => 'active']);
    }

    public function test_center_forms_exclude_nursery_grades_and_include_branch_room_data_attributes(): void
    {
        $groupCreate = $this->actingAs($this->admin, 'user')->get(route('system.center.groups.create'));
        $groupCreate->assertOk()
            ->assertDontSee('بيبي كلاس (رضع)')
            ->assertSee('— اختر الصف —')
            ->assertSee('id="group_branch_id"', false)
            ->assertSee('id="group_room_id"', false)
            ->assertSee('data-branch-id="' . $this->branchA->id . '"', false)
            ->assertSee('data-branch-id="' . $this->branchB->id . '"', false);

        $studentCreate = $this->actingAs($this->admin, 'user')->get(route('system.center.students.create'));
        $studentCreate->assertOk()
            ->assertDontSee('بيبي كلاس (رضع)')
            ->assertSee('— اختر الصف —');
    }

    public function test_group_search_transfer_history_on_source_group_and_withdraw_modal(): void
    {
        $year = AcademicYear::firstOrCreate(
            ['name_ar' => 'عام S3'],
            ['name_en' => 'S3 Year', 'start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString(), 'is_active' => true, 'status' => 'active']
        );

        $g1 = StudyGroup::create([
            'code' => StudyGroup::generateUniqueCode(), 'name_ar' => 'مجموعة فيزياء مميزة S3', 'name_en' => 'Physics S3 A',
            'branch_id' => $this->branchA->id, 'academic_year_id' => $year->id, 'grade_level_id' => $this->secGrade->id,
            'subject_id' => $this->subject->id, 'teacher_id' => $this->teacher->id, 'room_id' => $this->roomA->id,
            'max_capacity' => 20, 'sessions_per_month' => 4, 'monthly_price' => 400, 'status' => 'active',
        ]);
        $g2 = StudyGroup::create([
            'code' => StudyGroup::generateUniqueCode(), 'name_ar' => 'مجموعة كيمياء بديلة S3', 'name_en' => 'Chemistry S3 B',
            'branch_id' => $this->branchA->id, 'academic_year_id' => $year->id, 'grade_level_id' => $this->secGrade->id,
            'subject_id' => $this->subject->id, 'teacher_id' => $this->teacher->id, 'room_id' => $this->roomA->id,
            'max_capacity' => 20, 'sessions_per_month' => 4, 'monthly_price' => 400, 'status' => 'active',
        ]);

        // بحث بالاسم في صفحة المجموعات
        $searchRes = $this->actingAs($this->admin, 'user')->get(route('system.center.groups.index', ['q' => 'فيزياء مميزة S3']));
        $searchRes->assertOk()
            ->assertSee('مجموعة فيزياء مميزة S3')
            ->assertDontSee('مجموعة كيمياء بديلة S3');

        // مودال سبب الانسحاب ظاهر بحقل نصي
        $showRes = $this->actingAs($this->admin, 'user')->get(route('system.center.groups.show', $g1->id));
        $showRes->assertOk()
            ->assertSee('id="withdrawModal"', false)
            ->assertSee('name="reason"', false);

        // نقل طالب يسجّل الحدث أيضاً في سجل المجموعة المنقول منها
        $student = Child::create([
            'student_code' => Child::generateUniqueCode(), 'first_name_ar' => 'طارق', 'last_name_ar' => 'حسن',
            'first_name_en' => '', 'last_name_en' => '', 'gender' => 'male', 'grade_level_id' => $this->secGrade->id,
            'branch_id' => $this->branchA->id, 'status' => 'registered',
        ]);

        $service = app(GroupEnrollmentService::class);
        $enr = $service->enroll($student, $g1, 'monthly', now()->toDateString());
        $service->transfer($enr, $g2, 'monthly', now()->toDateString());

        $sourceHistory = History::for($g1)->pluck('description')->implode(' | ');
        $this->assertStringContainsString('انتقل الطالب', $sourceHistory);
        $this->assertStringContainsString($g2->name_ar, $sourceHistory);
    }

    public function test_auto_created_guardian_name_does_not_duplicate_family_name_and_communication_shows_phone(): void
    {
        $phone = '010' . rand(70000000, 79999999);

        $res = $this->actingAs($this->admin, 'user')->post(route('system.center.students.store'), [
            'first_name_ar'         => 'ياسين',
            'last_name_ar'          => 'محمود',
            'gender'                => 'male',
            'grade_level_id'        => $this->secGrade->id,
            'branch_id'             => $this->branchA->id,
            'guardian_name'         => 'محمود اختبار',
            'guardian_phone'        => $phone,
            'guardian_relationship' => 'father',
        ]);
        $res->assertRedirect();

        $guardian = Guardian::where('phone_primary', $phone)->firstOrFail();
        $this->assertSame('محمود', $guardian->first_name_ar);
        $this->assertSame('اختبار', $guardian->last_name_ar);
        $this->assertSame('محمود اختبار', $guardian->full_name_ar);

        // شاشة إرسال الرسائل تعرض رقم الهاتف داخل الأقواس بدون () فارغة
        $commCreate = $this->actingAs($this->admin, 'user')->get(route('system.communication.create'));
        $commCreate->assertOk()
            ->assertSee("محمود اختبار ({$phone})")
            ->assertDontSee('محمود اختبار ()');
    }
}
