<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\PermissionGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ClassroomAndEnrollmentManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;
    protected $permissionGroup;
    protected $academicYear;
    protected $ageGroup;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Ensure Super Admin group exists
        $this->permissionGroup = PermissionGroup::firstOrCreate(
            ['id' => 127],
            [
                'name'          => 'Super Admin Test',
                'is_supervisor' => 1,
                'system'        => 'master',
            ]
        );
        $this->grantAllSystemRoutes($this->permissionGroup->id);

        // 2. Active admin user
        $this->adminUser = User::create([
            'name'                 => 'Admin Tester ' . uniqid(),
            'email'                => 'admin_tester_' . uniqid() . '@example.com',
            'mobile'               => '9665' . rand(10000000, 99999999),
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $this->permissionGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        // 3. Ensure Academic Year & Age Group exist
        $this->academicYear = AcademicYear::firstOrCreate(
            ['name_ar' => 'العام التجريبي 2026-2027'],
            [
                'name_en'    => 'Test Academic Year 2026-2027',
                'start_date' => '2026-09-01',
                'end_date'   => '2027-06-30',
                'is_active'  => true,
                'status'     => 'active',
            ]
        );

        $this->ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'فئة الحضانة التجريبية'],
            [
                'name_en'        => 'Test Nursery Group',
                'min_age_months' => 12,
                'max_age_months' => 36,
                'status'         => 'active',
            ]
        );
    }

    private function createChild(array $attributes = []): Child
    {
        return Child::create(array_merge([
            'first_name_ar'  => 'سيف',
            'first_name_en'  => 'Saif',
            'last_name_ar'   => 'الأحمدي',
            'last_name_en'   => 'Al-Ahmadi',
            'gender'         => 'male',
            'dob'            => '2024-03-15',
            'blood_type'     => 'O+',
            'nationality'    => 'Saudi',
            'status'         => 'registered',
            'admission_date' => '2026-09-01',
        ], $attributes));
    }

    private function createClassroom(array $attributes = []): Classroom
    {
        return Classroom::create(array_merge([
            'name_ar'      => 'فصل النجوم',
            'name_en'      => 'Stars Classroom',
            'room_number'  => 'R-' . rand(100, 999),
            'age_group_id' => $this->ageGroup->id,
            'capacity'     => 10,
            'status'       => 'active',
        ], $attributes));
    }

    /**
     * Test 1: Routes are properly defined and registered.
     */
    public function test_classroom_and_enrollment_routes_are_registered(): void
    {
        $this->assertNotEmpty(route('system.classroom.index'));
        $this->assertNotEmpty(route('system.classroom.create'));
        $this->assertNotEmpty(route('system.classroom.store'));
        $this->assertNotEmpty(route('system.classroom.show', 1));
        $this->assertNotEmpty(route('system.classroom.edit', 1));
        $this->assertNotEmpty(route('system.classroom.update', 1));
        $this->assertNotEmpty(route('system.classroom.destroy', 1));

        $this->assertNotEmpty(route('system.enrollment.index'));
        $this->assertNotEmpty(route('system.enrollment.create'));
        $this->assertNotEmpty(route('system.enrollment.store'));
        $this->assertNotEmpty(route('system.enrollment.show', 1));
        $this->assertNotEmpty(route('system.enrollment.edit', 1));
        $this->assertNotEmpty(route('system.enrollment.update', 1));
        $this->assertNotEmpty(route('system.enrollment.transfer', 1));
        $this->assertNotEmpty(route('system.enrollment.cancel', 1));
        $this->assertNotEmpty(route('system.enrollment.destroy', 1));
    }

    /**
     * Test 2: Can view classrooms index and fetch DataTables AJAX.
     */
    public function test_can_view_classrooms_list_and_datatables_ajax(): void
    {
        $classroom = $this->createClassroom(['name_ar' => 'فصل الورود', 'name_en' => 'Roses Class']);

        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.classroom.index'));
        $response->assertStatus(200);

        $ajaxResponse = $this->actingAs($this->adminUser, 'user')
            ->json('GET', route('system.classroom.index', ['isDataTable' => 'true']));
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonStructure(['data', 'recordsTotal', 'recordsFiltered']);
    }

    /**
     * Test 3: Can create a new classroom with valid data.
     */
    public function test_can_create_classroom_with_valid_data(): void
    {
        $data = [
            'name_ar'      => 'فصل العصافير',
            'name_en'      => 'Birds Classroom',
            'room_number'  => 'RM-202',
            'capacity'     => 15,
            'status'       => 'active',
            'age_group_id' => $this->ageGroup->id,
            'description_ar' => 'فصل مخصص للأطفال الدارجين',
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.classroom.store'), $data);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('classrooms', [
            'name_ar'     => 'فصل العصافير',
            'room_number' => 'RM-202',
            'capacity'    => 15,
            'status'      => 'active',
        ]);
    }

    /**
     * Test 4: Classroom validation rejects capacity <= 0 or invalid names.
     */
    public function test_classroom_validation_rejects_zero_or_negative_capacity(): void
    {
        $response = $this->actingAs($this->adminUser, 'user')
            ->json('POST', route('system.classroom.store'), [
                'name_ar'     => 'فصل غير صالح',
                'name_en'     => 'Invalid Classroom',
                'capacity'    => 0,
                'status'      => 'active',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['capacity']);
    }

    /**
     * Test 5: Can update classroom details.
     */
    public function test_can_update_classroom(): void
    {
        $classroom = $this->createClassroom(['name_ar' => 'فصل قديم', 'capacity' => 12]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->patch(route('system.classroom.update', $classroom->id), [
                'name_ar'     => 'فصل جديد ومحدث',
                'name_en'     => 'Updated Classroom',
                'room_number' => 'RM-555',
                'capacity'    => 20,
                'status'      => 'active',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $classroom->refresh();
        $this->assertEquals('فصل جديد ومحدث', $classroom->name_ar);
        $this->assertEquals(20, $classroom->capacity);
    }

    /**
     * Test 6: Cannot reduce classroom capacity below current active enrollments count.
     */
    public function test_cannot_reduce_capacity_below_active_enrollments(): void
    {
        $classroom = $this->createClassroom(['capacity' => 5]);

        // Enroll 3 children
        for ($i = 0; $i < 3; $i++) {
            $child = $this->createChild();
            Enrollment::create([
                'enrollment_code'    => Enrollment::generateUniqueCode(),
                'child_id'           => $child->id,
                'classroom_id'       => $classroom->id,
                'academic_year_id'   => $this->academicYear->id,
                'enrollment_date'    => '2026-09-01',
                'status'             => 'active',
                'created_by_user_id' => $this->adminUser->id,
            ]);
        }

        $this->assertEquals(3, $classroom->current_enrolled_count);

        // Try reducing capacity to 2 (which is < 3)
        $response = $this->actingAs($this->adminUser, 'user')
            ->json('PATCH', route('system.classroom.update', $classroom->id), [
                'name_ar'  => $classroom->name_ar,
                'name_en'  => $classroom->name_en,
                'capacity' => 2,
                'status'   => 'active',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['capacity']);
    }

    /**
     * Test 7: Cannot delete classroom while it has active enrollments.
     */
    public function test_cannot_delete_classroom_with_active_enrollments(): void
    {
        $classroom = $this->createClassroom(['capacity' => 5]);
        $child = $this->createChild();

        Enrollment::create([
            'enrollment_code'    => Enrollment::generateUniqueCode(),
            'child_id'           => $child->id,
            'classroom_id'       => $classroom->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->delete(route('system.classroom.destroy', $classroom->id));

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertDatabaseHas('classrooms', ['id' => $classroom->id, 'deleted_at' => null]);
    }

    /**
     * Test 8: Can soft-delete an empty classroom.
     */
    public function test_can_delete_empty_classroom(): void
    {
        $classroom = $this->createClassroom(['capacity' => 5]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->delete(route('system.classroom.destroy', $classroom->id));

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);
        $this->assertSoftDeleted('classrooms', ['id' => $classroom->id]);
    }

    /**
     * Test 9: Can view enrollments list and DataTables AJAX response.
     */
    public function test_can_view_enrollments_list_and_datatables_ajax(): void
    {
        $classroom = $this->createClassroom();
        $child = $this->createChild();

        Enrollment::create([
            'enrollment_code'    => 'ENR-2026-00001',
            'child_id'           => $child->id,
            'classroom_id'       => $classroom->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.enrollment.index'));
        $response->assertStatus(200);

        $ajaxResponse = $this->actingAs($this->adminUser, 'user')
            ->json('GET', route('system.enrollment.index', ['isDataTable' => 'true']));
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonStructure(['data', 'recordsTotal']);
    }

    /**
     * Test 10: Can enroll child in classroom with available seats and update child status to enrolled.
     */
    public function test_can_enroll_child_in_classroom(): void
    {
        $classroom = $this->createClassroom(['capacity' => 10]);
        $child = $this->createChild(['status' => 'registered']);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.enrollment.store'), [
                'child_id'         => $child->id,
                'classroom_id'     => $classroom->id,
                'academic_year_id' => $this->academicYear->id,
                'enrollment_date'  => '2026-09-10',
                'status'           => 'active',
                'notes'            => 'Initial registration',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('enrollments', [
            'child_id'     => $child->id,
            'classroom_id' => $classroom->id,
            'status'       => 'active',
        ]);

        $child->refresh();
        $this->assertEquals('enrolled', $child->status);
    }

    /**
     * Test 11: Capacity enforcement blocks enrollment when classroom is full.
     */
    public function test_capacity_enforcement_blocks_enrollment_when_full(): void
    {
        $classroom = $this->createClassroom(['capacity' => 2]);

        // Fill capacity (2 children)
        for ($i = 0; $i < 2; $i++) {
            $c = $this->createChild();
            Enrollment::create([
                'enrollment_code'    => Enrollment::generateUniqueCode(),
                'child_id'           => $c->id,
                'classroom_id'       => $classroom->id,
                'academic_year_id'   => $this->academicYear->id,
                'enrollment_date'    => '2026-09-01',
                'status'             => 'active',
                'created_by_user_id' => $this->adminUser->id,
            ]);
        }

        $classroom->refresh();
        $this->assertEquals(0, $classroom->available_seats);

        // Attempt 3rd child
        $thirdChild = $this->createChild(['first_name_ar' => 'زياد']);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.enrollment.store'), [
                'child_id'         => $thirdChild->id,
                'classroom_id'     => $classroom->id,
                'academic_year_id' => $this->academicYear->id,
                'enrollment_date'  => '2026-09-15',
                'status'           => 'active',
            ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertStringContainsString('maximum capacity', $response->json('message'));
    }

    /**
     * Test 12: Prevents multiple active enrollments for the same child.
     */
    public function test_prevents_multiple_active_enrollments_for_same_child(): void
    {
        $classroom1 = $this->createClassroom(['name_ar' => 'فصل 1', 'capacity' => 10]);
        $classroom2 = $this->createClassroom(['name_ar' => 'فصل 2', 'capacity' => 10]);
        $child = $this->createChild();

        // 1st active enrollment
        Enrollment::create([
            'enrollment_code'    => Enrollment::generateUniqueCode(),
            'child_id'           => $child->id,
            'classroom_id'       => $classroom1->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        // Attempt 2nd active enrollment in classroom2
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.enrollment.store'), [
                'child_id'         => $child->id,
                'classroom_id'     => $classroom2->id,
                'academic_year_id' => $this->academicYear->id,
                'enrollment_date'  => '2026-09-05',
                'status'           => 'active',
            ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertStringContainsString('already has an active enrollment', $response->json('message'));
    }

    /**
     * Test 13: Can transfer child safely from one classroom to another.
     */
    public function test_can_transfer_child_safely(): void
    {
        $sourceClassroom = $this->createClassroom(['name_ar' => 'الفصل القديم', 'capacity' => 10]);
        $destClassroom = $this->createClassroom(['name_ar' => 'الفصل الجديد', 'capacity' => 10]);
        $child = $this->createChild();

        $originalEnrollment = Enrollment::create([
            'enrollment_code'    => 'ENR-2026-99001',
            'child_id'           => $child->id,
            'classroom_id'       => $sourceClassroom->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.enrollment.transfer', $originalEnrollment->id), [
                'new_classroom_id' => $destClassroom->id,
                'transfer_date'    => '2026-10-01',
                'notes'            => 'Promoted to higher age level',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        // Old enrollment should be marked 'transferred' with end_date
        $originalEnrollment->refresh();
        $this->assertEquals('transferred', $originalEnrollment->status);
        $this->assertEquals('2026-10-01', $originalEnrollment->end_date->format('Y-m-d'));

        // New active enrollment created in destination classroom
        $this->assertDatabaseHas('enrollments', [
            'child_id'        => $child->id,
            'classroom_id'    => $destClassroom->id,
            'enrollment_date' => '2026-10-01',
            'status'          => 'active',
        ]);
    }

    /**
     * Test 14: Transfer is blocked if destination classroom is at full capacity.
     */
    public function test_transfer_is_blocked_if_destination_full(): void
    {
        $sourceClassroom = $this->createClassroom(['name_ar' => 'الفصل أ', 'capacity' => 5]);
        $destClassroom = $this->createClassroom(['name_ar' => 'الفصل ب الممتلئ', 'capacity' => 1]);

        // Fill destination classroom
        $otherChild = $this->createChild();
        Enrollment::create([
            'enrollment_code'    => Enrollment::generateUniqueCode(),
            'child_id'           => $otherChild->id,
            'classroom_id'       => $destClassroom->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $child = $this->createChild();
        $sourceEnrollment = Enrollment::create([
            'enrollment_code'    => Enrollment::generateUniqueCode(),
            'child_id'           => $child->id,
            'classroom_id'       => $sourceClassroom->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.enrollment.transfer', $sourceEnrollment->id), [
                'new_classroom_id' => $destClassroom->id,
                'transfer_date'    => '2026-10-01',
            ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertStringContainsString('full capacity', $response->json('message'));

        // Source enrollment remains active
        $sourceEnrollment->refresh();
        $this->assertEquals('active', $sourceEnrollment->status);
    }

    /**
     * Test 15: Can cancel active enrollment without deleting history and freeing seat.
     */
    public function test_can_cancel_active_enrollment(): void
    {
        $classroom = $this->createClassroom(['capacity' => 5]);
        $child = $this->createChild(['status' => 'enrolled']);

        $enrollment = Enrollment::create([
            'enrollment_code'    => Enrollment::generateUniqueCode(),
            'child_id'           => $child->id,
            'classroom_id'       => $classroom->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $this->assertEquals(1, $classroom->current_enrolled_count);
        $this->assertEquals(4, $classroom->available_seats);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.enrollment.cancel', $enrollment->id), [
                'reason' => 'Family moved out of town',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $enrollment->refresh();
        $this->assertEquals('cancelled', $enrollment->status);
        $this->assertNotNull($enrollment->end_date);
        $this->assertStringContainsString('Family moved out of town', $enrollment->notes);

        // Classroom seat is freed up
        $classroom->refresh();
        $this->assertEquals(0, $classroom->current_enrolled_count);
        $this->assertEquals(5, $classroom->available_seats);

        // Child status reverts to registered
        $child->refresh();
        $this->assertEquals('registered', $child->status);
    }

    /**
     * Test 16: Available seats calculation is accurate and never negative.
     */
    public function test_available_seats_calculation_is_never_negative(): void
    {
        $classroom = $this->createClassroom(['capacity' => 1]);

        // Manually create 2 active enrollments to test safe bounds
        for ($i = 0; $i < 2; $i++) {
            $child = $this->createChild();
            Enrollment::create([
                'enrollment_code'    => Enrollment::generateUniqueCode(),
                'child_id'           => $child->id,
                'classroom_id'       => $classroom->id,
                'academic_year_id'   => $this->academicYear->id,
                'enrollment_date'    => '2026-09-01',
                'status'             => 'active',
                'created_by_user_id' => $this->adminUser->id,
            ]);
        }

        $classroom->refresh();
        $this->assertEquals(2, $classroom->current_enrolled_count);
        // available_seats must never be negative
        $this->assertEquals(0, $classroom->available_seats);
        $this->assertFalse($classroom->canAccommodate());
    }
}
