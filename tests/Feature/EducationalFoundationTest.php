<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\CurriculumTrack;
use App\Models\EducationalStage;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\GradeSubject;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EducationalFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected $academicYear;
    protected $ageGroup;
    protected $stage;
    protected $gradeLevel;
    protected $curriculumTrack;
    protected $subject;
    protected $gradeSubject;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Ensure test database safety
        $this->assertEquals('mysql_testing', config('database.default'));
        $this->assertEquals('nursery_testing', DB::connection()->getDatabaseName());

        // 2. Active academic year for testing
        $this->academicYear = AcademicYear::current() ?? AcademicYear::create([
            'name_ar'    => 'العام الأكاديمي الأساسي 2026-2027',
            'name_en'    => 'Foundation Academic Year 2026-2027',
            'start_date' => '2026-09-01',
            'end_date'   => '2027-06-30',
            'is_active'  => true,
            'status'     => 'active',
        ]);

        // 3. Age Group for classrooms
        $this->ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'مجموعة الاختبار الأساسي'],
            [
                'name_en'        => 'Foundation Test Age Group',
                'min_age_months' => 12,
                'max_age_months' => 72,
                'status'         => 'active',
            ]
        );

        // 4. Stage & Grade Level
        $this->stage = EducationalStage::firstOrCreate(
            ['code' => 'stage_primary_test'],
            [
                'name_ar'     => 'المرحلة الابتدائية التجريبية',
                'name_en'     => 'Primary Stage Test',
                'order_index' => 2,
                'is_active'   => true,
            ]
        );

        $this->gradeLevel = GradeLevel::firstOrCreate(
            ['code' => 'gr_primary_1_test'],
            [
                'educational_stage_id' => $this->stage->id,
                'name_ar'              => 'الصف الأول الابتدائي التجريبي',
                'name_en'              => 'Primary 1 Test',
                'year_number'          => 1,
                'is_active'            => true,
            ]
        );

        // 5. Curriculum Track
        $this->curriculumTrack = CurriculumTrack::firstOrCreate(
            ['code' => 'egyptian_national_test'],
            [
                'name_ar'      => 'المسار الحكومي والوطني التجريبي',
                'name_en'      => 'Egyptian National Test Track',
                'country_code' => 'EGY',
                'is_active'    => true,
            ]
        );

        // 6. Subject
        $this->subject = Subject::firstOrCreate(
            ['code' => 'subj_math_test'],
            [
                'name_ar'    => 'رياضيات تجريبي',
                'name_en'    => 'Mathematics Test',
                'department' => 'Mathematics',
                'is_active'  => true,
            ]
        );

        // 7. Grade Subject Mapping
        $this->gradeSubject = GradeSubject::firstOrCreate(
            [
                'grade_level_id'      => $this->gradeLevel->id,
                'curriculum_track_id' => $this->curriculumTrack->id,
                'subject_id'          => $this->subject->id,
            ],
            [
                'full_marks' => 100.00,
                'pass_marks' => 50.00,
            ]
        );
    }

    public function test_strictly_runs_on_the_isolated_test_database(): void
    {
        $activeDb = DB::connection()->select('SELECT DATABASE() as db')[0]->db;
        $this->assertEquals('nursery_testing', $activeDb);
        $this->assertNotEquals('nursery', $activeDb);
    }

    public function test_correctly_relates_educational_stages_and_grade_levels(): void
    {
        $this->assertTrue($this->stage->gradeLevels->contains($this->gradeLevel));
        $this->assertEquals($this->stage->id, $this->gradeLevel->stage->id);
        $this->assertEquals($this->stage->id, $this->gradeLevel->educationalStage->id);
    }

    public function test_correctly_relates_grade_subjects_to_grade_track_and_subject(): void
    {
        $this->assertEquals($this->gradeLevel->id, $this->gradeSubject->gradeLevel->id);
        $this->assertEquals($this->curriculumTrack->id, $this->gradeSubject->curriculumTrack->id);
        $this->assertEquals($this->subject->id, $this->gradeSubject->subject->id);
    }

    public function test_enforces_database_uniqueness_on_grade_subjects_composite_key(): void
    {
        $this->expectException(QueryException::class);

        // Attempt duplicate insertion with same (grade_level_id, curriculum_track_id, subject_id)
        GradeSubject::create([
            'grade_level_id'      => $this->gradeLevel->id,
            'curriculum_track_id' => $this->curriculumTrack->id,
            'subject_id'          => $this->subject->id,
            'full_marks'          => 80.00,
            'pass_marks'          => 40.00,
        ]);
    }

    public function test_supports_multiple_parallel_study_groups_for_the_same_grade_subject(): void
    {
        $room = Classroom::create([
            'age_group_id'  => $this->ageGroup->id,
            'name_ar'       => 'قاعة التدريس 101',
            'name_en'       => 'Hall 101',
            'room_number'   => 'H-101',
            'capacity'      => 30,
            'facility_type' => 'classroom',
            'status'        => 'active',
        ]);

        $teacher = User::create([
            'name'                 => 'الأستاذ أحمد الشافعي',
            'email'                => 'ahmed_shafei_' . uniqid() . '@example.com',
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => 127,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        $groupA = StudyGroup::create([
            'code'               => StudyGroup::generateUniqueCode(),
            'name_ar'            => 'مجموعة الرياضيات أ - ابتدائي 1',
            'name_en'            => 'Math Group A - Primary 1',
            'academic_year_id'   => $this->academicYear->id,
            'grade_subject_id'   => $this->gradeSubject->id,
            'teacher_user_id'    => $teacher->id,
            'classroom_id'       => $room->id,
            'max_capacity'       => 25,
            'gender_restriction' => 'all',
            'status'             => 'active',
        ]);

        $groupB = StudyGroup::create([
            'code'               => StudyGroup::generateUniqueCode(),
            'name_ar'            => 'مجموعة الرياضيات ب - ابتدائي 1',
            'name_en'            => 'Math Group B - Primary 1',
            'academic_year_id'   => $this->academicYear->id,
            'grade_subject_id'   => $this->gradeSubject->id,
            'teacher_user_id'    => $teacher->id,
            'classroom_id'       => $room->id,
            'max_capacity'       => 20,
            'gender_restriction' => 'male',
            'status'             => 'active',
        ]);

        $this->assertNotEquals($groupA->code, $groupB->code);
        $this->assertEquals($groupA->grade_subject_id, $groupB->grade_subject_id);
        $this->assertEquals($groupA->academic_year_id, $groupB->academic_year_id);
        $this->assertEquals($room->id, $groupA->classroom->id);
        $this->assertEquals($teacher->id, $groupA->teacherUser->id);
        $this->assertTrue($room->studyGroups->contains($groupA));
        $this->assertTrue($room->studyGroups->contains($groupB));
    }

    public function test_manages_study_group_soft_deletes_without_losing_historical_associations(): void
    {
        $group = StudyGroup::create([
            'code'               => StudyGroup::generateUniqueCode(),
            'name_ar'            => 'مجموعة مؤقتة للحذف اللطيف',
            'name_en'            => 'Temporary Study Group',
            'academic_year_id'   => $this->academicYear->id,
            'grade_subject_id'   => $this->gradeSubject->id,
            'max_capacity'       => 15,
            'gender_restriction' => 'all',
            'status'             => 'active',
        ]);

        $groupId = $group->id;
        $group->delete();

        $this->assertSoftDeleted('study_groups', ['id' => $groupId]);
        $this->assertNull(StudyGroup::find($groupId));
        $this->assertNotNull(StudyGroup::withTrashed()->find($groupId));
    }

    public function test_academic_year_current_fails_safely_when_no_active_year_exists(): void
    {
        // Deactivate all active academic years in transaction
        AcademicYear::where('is_active', true)->update(['is_active' => false]);

        $currentYear = AcademicYear::current();
        $this->assertNull($currentYear, 'AcademicYear::current() must return null when no year is active, preventing silent write operations.');

        // suggestedForDisplay should still safely resolve a reference year without breaking
        $suggested = AcademicYear::suggestedForDisplay();
        $this->assertNotNull($suggested, 'AcademicYear::suggestedForDisplay() must provide a fallback for display purposes.');
    }

    public function test_student_model_subclasses_child_and_resolves_extended_attributes(): void
    {
        $student = Student::create([
            'first_name_ar'          => 'طارق',
            'first_name_en'          => 'Tarek',
            'second_name_ar'         => 'محمود',
            'second_name_en'         => 'Mahmoud',
            'last_name_ar'           => 'العوضي',
            'last_name_en'           => 'El-Awadi',
            'gender'                 => 'male',
            'dob'                    => '2016-04-15',
            'status'                 => 'active',
            'admission_date'         => '2026-09-01',
            'student_code'           => 'STU-2026-9901',
            'school_name'            => 'مدرسة النيل الدولية',
            'embassy_seating_number' => 'EGY-CAI-55421',
        ]);

        $this->assertEquals('children', $student->getTable());
        $this->assertInstanceOf(Child::class, $student);
        $this->assertEquals('STU-2026-9901', $student->student_code);
        $this->assertEquals('مدرسة النيل الدولية', $student->school_name);
        $this->assertEquals('EGY-CAI-55421', $student->embassy_seating_number);
    }

    public function test_connects_enrollments_to_grade_level_and_curriculum_track(): void
    {
        $room = Classroom::create([
            'age_group_id'  => $this->ageGroup->id,
            'name_ar'       => 'فصل الأمل',
            'name_en'       => 'Hope Classroom',
            'room_number'   => 'H-01',
            'capacity'      => 25,
            'facility_type' => 'classroom',
            'status'        => 'active',
        ]);

        $student = Student::create([
            'first_name_ar'  => 'سارة',
            'first_name_en'  => 'Sara',
            'last_name_ar'   => 'النمر',
            'last_name_en'   => 'El-Nimr',
            'gender'         => 'female',
            'dob'            => '2018-05-10',
            'status'         => 'active',
            'admission_date' => '2026-09-01',
            'student_code'   => 'STU-2026-9902',
        ]);

        $enrollment = Enrollment::create([
            'enrollment_code'     => Enrollment::generateUniqueCode(),
            'child_id'            => $student->id,
            'classroom_id'        => $room->id,
            'academic_year_id'    => $this->academicYear->id,
            'grade_level_id'      => $this->gradeLevel->id,
            'curriculum_track_id' => $this->curriculumTrack->id,
            'enrollment_date'     => '2026-09-01',
            'status'              => 'active',
        ]);

        $this->assertEquals($this->gradeLevel->id, $enrollment->gradeLevel->id);
        $this->assertEquals($this->curriculumTrack->id, $enrollment->curriculumTrack->id);
        $this->assertEquals($this->gradeLevel->id, $student->currentGradeLevel->id);
    }

    public function test_preserves_historical_enrollments_when_students_progress(): void
    {
        $oldYear = AcademicYear::create([
            'name_ar'    => 'العام المنقضي 2025-2026',
            'name_en'    => 'Past Academic Year 2025-2026',
            'start_date' => '2025-09-01',
            'end_date'   => '2026-06-30',
            'is_active'  => false,
            'status'     => 'completed',
        ]);

        $roomPast = Classroom::create([
            'age_group_id' => $this->ageGroup->id,
            'name_ar'      => 'فصل الزهور',
            'name_en'      => 'Flowers Classroom',
            'room_number'  => 'F-01',
            'capacity'     => 20,
            'status'       => 'active',
        ]);

        $roomCurrent = Classroom::create([
            'age_group_id' => $this->ageGroup->id,
            'name_ar'      => 'فصل النجوم',
            'name_en'      => 'Stars Classroom',
            'room_number'  => 'S-01',
            'capacity'     => 20,
            'status'       => 'active',
        ]);

        $student = Student::create([
            'first_name_ar'  => 'عمر',
            'first_name_en'  => 'Omar',
            'last_name_ar'   => 'سالم',
            'last_name_en'   => 'Salem',
            'gender'         => 'male',
            'dob'            => '2019-02-14',
            'status'         => 'active',
            'admission_date' => '2025-09-01',
            'student_code'   => 'STU-2025-001',
        ]);

        // Historical enrollment in old year (completed)
        $pastEnrollment = Enrollment::create([
            'enrollment_code'  => Enrollment::generateUniqueCode(),
            'child_id'         => $student->id,
            'classroom_id'     => $roomPast->id,
            'academic_year_id' => $oldYear->id,
            'grade_level_id'   => $this->gradeLevel->id,
            'enrollment_date'  => '2025-09-01',
            'end_date'         => '2026-06-30',
            'status'           => 'completed',
        ]);

        // Next grade level for current year
        $nextGrade = GradeLevel::create([
            'educational_stage_id' => $this->stage->id,
            'code'                 => 'gr_primary_2_test_' . uniqid(),
            'name_ar'              => 'الصف الثاني الابتدائي التجريبي',
            'name_en'              => 'Primary 2 Test',
            'year_number'          => 2,
            'is_active'            => true,
        ]);

        // New active enrollment in current year
        $currentEnrollment = Enrollment::create([
            'enrollment_code'  => Enrollment::generateUniqueCode(),
            'child_id'         => $student->id,
            'classroom_id'     => $roomCurrent->id,
            'academic_year_id' => $this->academicYear->id,
            'grade_level_id'   => $nextGrade->id,
            'enrollment_date'  => '2026-09-01',
            'status'           => 'active',
        ]);

        $student->refresh();

        // 1. All historical enrollments preserved
        $this->assertEquals(2, $student->enrollments()->count());
        $this->assertTrue($student->enrollments->contains($pastEnrollment));
        $this->assertTrue($student->enrollments->contains($currentEnrollment));

        // 2. Current grade level dynamically resolves to the active year's enrollment
        $this->assertEquals($nextGrade->id, $student->currentGradeLevel->id);
    }
}
