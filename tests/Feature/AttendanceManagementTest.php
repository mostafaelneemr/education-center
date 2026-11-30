<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildAuthorizedPickup;
use App\Models\ChildPickupRecord;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\PermissionGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;
    protected $permissionGroup;
    protected $academicYear;
    protected $ageGroup;
    protected $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Super admin group with all permissions
        $this->permissionGroup = PermissionGroup::firstOrCreate(
            ['id' => 127],
            [
                'name'          => 'Super Admin Test',
                'is_supervisor' => 1,
                'system'        => 'master',
            ]
        );

        // Ensure permissions are seeded for the group
        $routes = [
            'system.attendance.index',
            'system.attendance.daily',
            'system.attendance.history',
            'system.attendance.pickup-history',
            'system.attendance.reports',
            'system.child.pickup-contacts',
            'system.attendance.check-in',
            'system.attendance.check-out',
            'system.attendance.handover',
            'system.attendance.bulk-store',
            'system.attendance.mark-absent',
            'system.attendance.store',
            'system.attendance.update',
            'system.attendance.destroy',
        ];

        foreach ($routes as $route) {
            \Illuminate\Support\Facades\DB::table('permissions')->updateOrInsert(
                [
                    'route_name'          => $route,
                    'permission_group_id' => $this->permissionGroup->id,
                ],
                [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 2. Active admin user
        $this->adminUser = User::create([
            'name'                 => 'Attendance Tester ' . uniqid(),
            'email'                => 'attendance_tester_' . uniqid() . '@example.com',
            'mobile'               => '9665' . rand(10000000, 99999999),
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $this->permissionGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        // 3. Academic Year & Age Group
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

        // 4. Default Classroom
        $this->classroom = Classroom::create([
            'name_ar'      => 'فصل الياسمين',
            'name_en'      => 'Jasmine Classroom',
            'room_number'  => 'RM-' . rand(100, 999),
            'capacity'     => 15,
            'status'       => 'active',
            'age_group_id' => $this->ageGroup->id,
        ]);
    }

    private function createChildWithEnrollment(array $childAttrs = [], array $enrAttrs = []): array
    {
        $child = Child::create(array_merge([
            'first_name_ar'  => 'عمر',
            'first_name_en'  => 'Omar',
            'last_name_ar'   => 'الغامدي',
            'last_name_en'   => 'Al-Ghamdi',
            'gender'         => 'male',
            'dob'            => '2023-11-20',
            'blood_type'     => 'A+',
            'nationality'    => 'Saudi',
            'status'         => 'enrolled',
            'admission_date' => '2026-09-01',
            'student_code'   => 'STU-' . uniqid(),
        ], $childAttrs));

        $enrollment = Enrollment::create(array_merge([
            'enrollment_code'    => Enrollment::generateUniqueCode(),
            'child_id'           => $child->id,
            'classroom_id'       => $this->classroom->id,
            'academic_year_id'   => $this->academicYear->id,
            'enrollment_date'    => '2026-09-01',
            'status'             => 'active',
            'created_by_user_id' => $this->adminUser->id,
        ], $enrAttrs));

        return [$child, $enrollment];
    }

    /**
     * Test 1: Routes are registered.
     */
    public function test_attendance_routes_are_registered(): void
    {
        $this->assertNotEmpty(route('system.attendance.daily'));
        $this->assertNotEmpty(route('system.attendance.history'));
        $this->assertNotEmpty(route('system.attendance.pickup-history'));
        $this->assertNotEmpty(route('system.attendance.reports'));
        $this->assertNotEmpty(route('system.child.pickup-contacts', 1));
        $this->assertNotEmpty(route('system.attendance.check-in'));
        $this->assertNotEmpty(route('system.attendance.check-out', 1));
        $this->assertNotEmpty(route('system.attendance.handover'));
        $this->assertNotEmpty(route('system.attendance.bulk-store'));
        $this->assertNotEmpty(route('system.attendance.mark-absent'));
        $this->assertNotEmpty(route('system.attendance.store'));
        $this->assertNotEmpty(route('system.attendance.update', 1));
        $this->assertNotEmpty(route('system.attendance.destroy', 1));
    }

    /**
     * Test 2: Can view daily attendance page with eligible roster and counters.
     */
    public function test_can_view_daily_attendance_page(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();

        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.attendance.daily', ['date' => now()->toDateString()]));

        $response->assertStatus(200);
        $response->assertSee($child->full_name);
        $response->assertSee($this->classroom->full_name);
    }

    /**
     * Test 3: Can record Present check-in for an eligible child.
     */
    public function test_can_record_present_check_in(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-in'), [
                'child_id'         => $child->id,
                'attendance_date'  => $today,
                'status'           => 'present',
                'check_in_time'    => '08:00',
                'body_temperature' => 36.6,
                'remarks'          => 'Arrived happily',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('child_attendances', [
            'child_id'        => $child->id,
            'classroom_id'    => $this->classroom->id,
            'attendance_date' => $today,
            'status'          => 'present',
            'check_in_time'   => '08:00:00',
        ]);
    }

    /**
     * Test 4: Can record Late check-in.
     */
    public function test_can_record_late_check_in(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-in'), [
                'child_id'        => $child->id,
                'attendance_date' => $today,
                'status'          => 'late',
                'check_in_time'   => '09:45',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('child_attendances', [
            'child_id' => $child->id,
            'status'   => 'late',
        ]);
    }

    /**
     * Test 5: Rejects duplicate check-in for the same child on the same date.
     */
    public function test_rejects_duplicate_check_in(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        // 1st Check-in
        ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'present',
            'check_in_time'       => '08:15:00',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        // Attempt 2nd Check-in without force flag
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-in'), [
                'child_id'        => $child->id,
                'attendance_date' => $today,
                'status'          => 'present',
                'check_in_time'   => '08:30',
            ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertStringContainsString('already checked in', $response->json('message'));
    }

    /**
     * Test 6: Can record valid check-out.
     */
    public function test_can_record_valid_check_out(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        $att = ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'present',
            'check_in_time'       => '08:00:00',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-out', $att->id), [
                'check_out_time' => '13:30',
                'remarks'        => 'Picked up by father',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $att->refresh();
        $this->assertEquals('13:30:00', $att->check_out_time);
        $this->assertStringContainsString('Picked up by father', $att->remarks);
        $this->assertTrue($att->isCheckedOut());
    }

    /**
     * Test 7: Rejects check-out earlier than check-in.
     */
    public function test_rejects_check_out_earlier_than_check_in(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        $att = ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'present',
            'check_in_time'       => '08:30:00',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-out', $att->id), [
                'check_out_time' => '07:45', // earlier than 08:30
            ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertStringContainsString('cannot be earlier than check-in time', $response->json('message'));
    }

    /**
     * Test 8: Can mark child as Absent without check-in time.
     */
    public function test_can_mark_child_as_absent(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.mark-absent'), [
                'child_id'        => $child->id,
                'attendance_date' => $today,
                'status'          => 'absent',
                'remarks'         => 'Did not arrive today',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('child_attendances', [
            'child_id'        => $child->id,
            'attendance_date' => $today,
            'status'          => 'absent',
            'check_in_time'   => null,
            'check_out_time'  => null,
        ]);
    }

    /**
     * Test 9: Can mark child as Excused with remarks.
     */
    public function test_can_mark_child_as_excused(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.mark-absent'), [
                'child_id'        => $child->id,
                'attendance_date' => $today,
                'status'          => 'excused',
                'remarks'         => 'Parent notified illness in the morning',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('child_attendances', [
            'child_id' => $child->id,
            'status'   => 'excused',
            'remarks'  => 'Parent notified illness in the morning',
        ]);
    }

    /**
     * Test 10: Can correct absent child to present with quick check-in.
     */
    public function test_can_correct_absent_to_present(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        // Initially marked absent
        $att = ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'absent',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        // Child later arrives
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-in'), [
                'child_id'        => $child->id,
                'attendance_date' => $today,
                'status'          => 'late',
                'check_in_time'   => '10:15',
                'force_update'    => 1,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $att->refresh();
        $this->assertEquals('late', $att->status);
        $this->assertEquals('10:15:00', $att->check_in_time);
    }

    /**
     * Test 11: Rejects attendance for a child without an active/eligible enrollment.
     */
    public function test_rejects_attendance_without_active_enrollment(): void
    {
        // Child without enrollment
        $child = Child::create([
            'first_name_ar'  => 'طارق',
            'first_name_en'  => 'Tariq',
            'last_name_ar'   => 'الحربي',
            'last_name_en'   => 'Al-Harbi',
            'gender'         => 'male',
            'dob'            => '2024-01-01',
            'blood_type'     => 'B+',
            'nationality'    => 'Saudi',
            'status'         => 'registered',
            'admission_date' => '2026-09-01',
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-in'), [
                'child_id'        => $child->id,
                'attendance_date' => now()->toDateString(),
                'status'          => 'present',
                'check_in_time'   => '08:00',
            ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertStringContainsString('no active or eligible enrollment', $response->json('message'));
    }

    /**
     * Test 12: Classroom filter on daily page isolates children of selected classroom.
     */
    public function test_classroom_filter_isolates_children(): void
    {
        $classroomA = $this->classroom;
        $classroomB = Classroom::create([
            'name_ar'      => 'فصل النرجس',
            'name_en'      => 'Narcissus Class',
            'capacity'     => 10,
            'status'       => 'active',
            'age_group_id' => $this->ageGroup->id,
        ]);

        [$childA, $enrA] = $this->createChildWithEnrollment(['first_name_ar' => 'آدم']);
        [$childB, $enrB] = $this->createChildWithEnrollment(
            ['first_name_ar' => 'ليان'],
            ['classroom_id' => $classroomB->id]
        );

        // الصفحة تعرض أسماء الأطفال حسب لغة الواجهة؛ هذا الاختبار يتحقق من الأسماء العربية
        $this->app->setLocale('ar');

        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.attendance.daily', [
                'date'         => now()->toDateString(),
                'classroom_id' => $classroomA->id,
            ]));

        $response->assertStatus(200);
        $response->assertSee('آدم');
        $response->assertDontSee('ليان');
    }

    /**
     * Test 13: Attendance history view and DataTables AJAX response.
     */
    public function test_attendance_history_view_and_datatables(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'present',
            'check_in_time'       => '08:00:00',
            'check_out_time'      => '13:00:00',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        $viewResponse = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.attendance.history'));
        $viewResponse->assertStatus(200);

        $ajaxResponse = $this->actingAs($this->adminUser, 'user')
            ->json('GET', route('system.attendance.history', ['isDataTable' => 'true']));
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonStructure(['data', 'recordsTotal']);
    }

    /**
     * Test 14: Can soft-delete attendance record.
     */
    public function test_can_soft_delete_attendance(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();

        $att = ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => now()->toDateString(),
            'status'              => 'absent',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->delete(route('system.attendance.destroy', $att->id));

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);
        $this->assertSoftDeleted('child_attendances', ['id' => $att->id]);
    }

    /**
     * Test 15: Bulk attendance submission with validation and database transaction.
     */
    public function test_bulk_attendance_submission_with_validation_and_transaction(): void
    {
        [$child1, $enr1] = $this->createChildWithEnrollment(['first_name_ar' => 'يوسف']);
        [$child2, $enr2] = $this->createChildWithEnrollment(['first_name_ar' => 'سارة']);
        $today = now()->toDateString();

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.bulk-store'), [
                'attendance_date' => $today,
                'records'         => [
                    [
                        'child_id'         => $child1->id,
                        'status'           => 'present',
                        'check_in_time'    => '08:00',
                        'body_temperature' => 36.6,
                        'remarks'          => 'On time',
                    ],
                    [
                        'child_id'         => $child2->id,
                        'status'           => 'late',
                        'check_in_time'    => '09:15',
                        'body_temperature' => 36.9,
                        'remarks'          => 'Traffic delay',
                    ],
                ],
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);
        $this->assertEquals(2, $response->json('data.count'));

        $this->assertDatabaseHas('child_attendances', [
            'child_id'        => $child1->id,
            'attendance_date' => $today,
            'status'          => 'present',
            'check_in_time'   => '08:00:00',
        ]);

        $this->assertDatabaseHas('child_attendances', [
            'child_id'        => $child2->id,
            'attendance_date' => $today,
            'status'          => 'late',
            'check_in_time'   => '09:15:00',
        ]);
    }

    /**
     * Test 16: Authorized child handover with registered guardian dispatches student and checks out child.
     */
    public function test_authorized_guardian_child_handover_records_pickup_and_checks_out_child(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        // 1. Create guardian & link to child
        $guardian = Guardian::create([
            'first_name_ar' => 'عبدالله',
            'first_name_en' => 'Abdullah',
            'last_name_ar'  => 'الغامدي',
            'last_name_en'  => 'Al-Ghamdi',
            'mobile'        => '9665' . rand(10000000, 99999999),
            'relationship'  => 'father',
            'status'        => 'active',
        ]);
        $child->guardians()->attach($guardian->id, ['relationship' => 'father', 'is_primary' => 1, 'can_pickup' => 1]);

        // 2. Check-in child
        $att = ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'present',
            'check_in_time'       => '08:00:00',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        // 3. Perform Handover
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.handover'), [
                'child_id'            => $child->id,
                'attendance_id'       => $att->id,
                'pickup_date'         => $today,
                'pickup_time'         => '13:00',
                'pickup_person_type'  => 'guardian',
                'guardian_id'         => $guardian->id,
                'verification_method' => 'id_card',
                'notes'               => 'Verified father civil ID',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        // Verify pickup record created
        $this->assertDatabaseHas('child_pickup_records', [
            'child_id'              => $child->id,
            'guardian_id'           => $guardian->id,
            'pickup_person_type'    => 'guardian',
            'dispatched_by_user_id' => $this->adminUser->id,
        ]);

        // Verify child attendance checkout time was updated
        $att->refresh();
        $this->assertEquals('13:00:00', $att->check_out_time);
        $this->assertEquals($this->adminUser->id, $att->check_out_by_user_id);
        $this->assertStringContainsString('Handover', $att->remarks);
    }

    /**
     * Test 17: Authorized child handover with active authorized pickup contact and PIN code.
     */
    public function test_authorized_pickup_contact_handover_with_pin_code(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        // Check-in child
        $att = ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'present',
            'check_in_time'       => '08:00:00',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        // Create authorized pickup contact
        $pickupContact = ChildAuthorizedPickup::create([
            'child_id'          => $child->id,
            'name_ar'           => 'خالد السائق',
            'name_en'           => 'Khaled Driver',
            'relationship_ar'   => 'سائق العائلة',
            'relationship_en'   => 'Family Driver',
            'phone'             => '966555112233',
            'security_pin_code' => '4321',
            'is_active'         => true,
            'valid_from'        => '2026-09-01',
            'valid_to'          => '2027-06-30',
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.handover'), [
                'child_id'             => $child->id,
                'attendance_id'        => $att->id,
                'pickup_date'          => $today,
                'pickup_time'          => '13:15',
                'pickup_person_type'   => 'authorized_pickup',
                'authorized_pickup_id' => $pickupContact->id,
                'verification_method'  => 'pin_code',
                'pin_code'             => '4321',
                'notes'                => 'Driver PIN verified',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $this->assertDatabaseHas('child_pickup_records', [
            'child_id'             => $child->id,
            'authorized_pickup_id' => $pickupContact->id,
            'verification_method'  => 'pin_code',
        ]);
    }

    /**
     * Test 18: Handover fails when guardian is not authorized or PIN is incorrect or authorization has expired.
     */
    public function test_rejection_of_unauthorized_guardian_or_invalid_pin_or_expired_contact(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        // 1. Unlinked Guardian
        $unlinkedGuardian = Guardian::create([
            'first_name_ar' => 'غريب',
            'first_name_en' => 'Stranger',
            'last_name_ar'  => 'الاسم',
            'last_name_en'  => 'Stranger',
            'mobile'        => '966599999999',
            'relationship'  => 'other',
            'status'        => 'active',
        ]);

        $respUnlinked = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.handover'), [
                'child_id'            => $child->id,
                'pickup_date'         => $today,
                'pickup_time'         => '12:00',
                'pickup_person_type'  => 'guardian',
                'guardian_id'         => $unlinkedGuardian->id,
                'verification_method' => 'id_card',
            ]);

        $respUnlinked->assertStatus(400);
        $respUnlinked->assertJson(['status' => false]);
        $this->assertStringContainsString('not registered as an authorized guardian', $respUnlinked->json('message'));

        // 2. Wrong PIN code
        $contactWithPin = ChildAuthorizedPickup::create([
            'child_id'          => $child->id,
            'name_ar'           => 'سامي',
            'name_en'           => 'Sami',
            'relationship_ar'   => 'عم',
            'relationship_en'   => 'Uncle',
            'phone'             => '966551234567',
            'security_pin_code' => '9999',
            'is_active'         => true,
        ]);

        $respWrongPin = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.handover'), [
                'child_id'             => $child->id,
                'pickup_date'          => $today,
                'pickup_time'          => '12:00',
                'pickup_person_type'   => 'authorized_pickup',
                'authorized_pickup_id' => $contactWithPin->id,
                'verification_method'  => 'pin_code',
                'pin_code'             => '0000', // incorrect
            ]);

        $respWrongPin->assertStatus(400);
        $respWrongPin->assertJson(['status' => false]);
        $this->assertStringContainsString('Invalid security PIN code', $respWrongPin->json('message'));

        // 3. Expired authorization
        $expiredContact = ChildAuthorizedPickup::create([
            'child_id'          => $child->id,
            'name_ar'           => 'منتهى الصلاحية',
            'name_en'           => 'Expired Contact',
            'relationship_ar'   => 'سائق مؤقت',
            'relationship_en'   => 'Temp Driver',
            'phone'             => '966551234568',
            'is_active'         => true,
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-05-01', // expired relative to today
        ]);

        $respExpired = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.handover'), [
                'child_id'             => $child->id,
                'pickup_date'          => $today,
                'pickup_time'          => '12:00',
                'pickup_person_type'   => 'authorized_pickup',
                'authorized_pickup_id' => $expiredContact->id,
                'verification_method'  => 'id_card',
            ]);

        $respExpired->assertStatus(400);
        $respExpired->assertJson(['status' => false]);
        $this->assertStringContainsString('expired', $respExpired->json('message'));
    }

    /**
     * Test 19: Child pickup contacts endpoint returns structured JSON for guardians and authorized pickups.
     */
    public function test_child_pickup_contacts_endpoint(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();

        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.child.pickup-contacts', $child->id));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'data' => [
                'child_id',
                'child_name',
                'guardians',
                'authorized_pickups',
                'emergency_contacts',
            ],
        ]);
    }

    /**
     * Test 20: Attendance reports view returns classroom breakdown and active visits.
     */
    public function test_attendance_reports_and_active_visits_summary(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        // Check-in child without checkout -> active visit
        ChildAttendance::create([
            'child_id'            => $child->id,
            'classroom_id'        => $this->classroom->id,
            'enrollment_id'       => $enrollment->id,
            'attendance_date'     => $today,
            'status'              => 'present',
            'check_in_time'       => '08:30:00',
            'check_in_by_user_id' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.attendance.reports'));

        $response->assertStatus(200);
        $response->assertSee('Active Center Visits');
        $response->assertSee($child->full_name);
        $response->assertSee($this->classroom->full_name);
    }

    /**
     * Test 21: Pickup & handover history view and DataTables AJAX response.
     */
    public function test_pickup_history_route_and_datatables(): void
    {
        [$child, $enrollment] = $this->createChildWithEnrollment();
        $today = now()->toDateString();

        ChildPickupRecord::create([
            'child_id'              => $child->id,
            'pickup_date'           => $today,
            'pickup_time'           => '13:00:00',
            'pickup_person_type'    => 'other',
            'person_name'           => 'Uncle Faisal',
            'dispatched_by_user_id' => $this->adminUser->id,
            'verification_method'   => 'id_card',
        ]);

        $viewResp = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.attendance.pickup-history'));
        $viewResp->assertStatus(200);

        $ajaxResp = $this->actingAs($this->adminUser, 'user')
            ->json('GET', route('system.attendance.pickup-history', ['isDataTable' => 'true']));
        $ajaxResp->assertStatus(200);
        $ajaxResp->assertJsonStructure(['data', 'recordsTotal']);
    }

    /**
     * Test 22: Unauthorized user without permissions receives 401 when accessing attendance routes.
     */
    public function test_unauthorized_user_without_permissions_is_denied(): void
    {
        $restrictedGroup = PermissionGroup::create([
            'name'          => 'Restricted Staff',
            'is_supervisor' => 0,
            'system'        => 'master',
        ]);

        $restrictedUser = User::create([
            'name'                 => 'Restricted Tester',
            'email'                => 'restricted_' . uniqid() . '@example.com',
            'mobile'               => '9665' . rand(10000000, 99999999),
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $restrictedGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        $response = $this->actingAs($restrictedUser, 'user')
            ->get(route('system.attendance.daily'));

        $response->assertStatus(401);
    }

    /**
     * Test 23: Rejects malformed requests (e.g. invalid date formats, out of bounds temperatures, missing students).
     */
    public function test_rejects_malformed_requests(): void
    {
        // 1. Invalid temperature
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-in'), [
                'child_id'         => 1,
                'attendance_date'  => now()->toDateString(),
                'status'           => 'present',
                'check_in_time'    => '08:00',
                'body_temperature' => 99.9, // out of range 34-43
            ]);

        $response->assertSessionHasErrors(['body_temperature']);

        // 2. Non-existent child
        $responseMissing = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.attendance.check-in'), [
                'child_id'        => 999999,
                'attendance_date' => now()->toDateString(),
                'status'          => 'present',
                'check_in_time'   => '08:00',
            ]);

        $responseMissing->assertSessionHasErrors(['child_id']);
    }
}
