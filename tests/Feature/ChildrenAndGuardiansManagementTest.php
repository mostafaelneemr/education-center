<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\ChildGuardian;
use App\Models\ChildHealthRecord;
use App\Models\Classroom;
use App\Models\CurriculumTrack;
use App\Models\EducationalStage;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\PermissionGroup;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ChildrenAndGuardiansManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;
    protected $permissionGroup;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure permission group exists
        $this->permissionGroup = PermissionGroup::firstOrCreate(
            ['id' => 127],
            [
                'name'          => 'Super Admin Test',
                'is_supervisor' => 1,
                'system'        => 'master',
            ]
        );
        $this->grantAllSystemRoutes($this->permissionGroup->id);

        // Create an active test user with permission group
        $this->adminUser = User::create([
            'name'                 => 'Admin Tester',
            'email'                => 'admin_tester_' . uniqid() . '@example.com',
            'mobile'               => '966500000000',
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $this->permissionGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);
    }

    /**
     * Test 1: Route registration and route naming verification.
     */
    public function test_child_and_guardian_routes_are_registered(): void
    {
        $this->assertNotEmpty(route('system.child.index'));
        $this->assertNotEmpty(route('system.child.create'));
        $this->assertNotEmpty(route('system.child.store'));
        $this->assertNotEmpty(route('system.child.show', 1));
        $this->assertNotEmpty(route('system.child.edit', 1));
        $this->assertNotEmpty(route('system.child.update', 1));
        $this->assertNotEmpty(route('system.child.destroy', 1));
        $this->assertNotEmpty(route('system.child.assign-guardian', 1));
        $this->assertNotEmpty(route('system.child.remove-guardian', [1, 1]));

        $this->assertNotEmpty(route('system.guardian.index'));
        $this->assertNotEmpty(route('system.guardian.create'));
        $this->assertNotEmpty(route('system.guardian.store'));
        $this->assertNotEmpty(route('system.guardian.show', 1));
        $this->assertNotEmpty(route('system.guardian.edit', 1));
        $this->assertNotEmpty(route('system.guardian.update', 1));
        $this->assertNotEmpty(route('system.guardian.destroy', 1));
        $this->assertNotEmpty(route('system.guardian.assign-child', 1));
        $this->assertNotEmpty(route('system.guardian.remove-child', [1, 1]));
    }

    /**
     * Test 2: Child CRUD Operations.
     */
    public function test_child_crud_lifecycle(): void
    {
        $child = Child::create([
            'first_name_ar'               => 'أحمد',
            'first_name_en'               => 'Ahmed',
            'second_name_ar'              => 'محمد',
            'second_name_en'              => 'Mohammed',
            'last_name_ar'                => 'الغامدي',
            'last_name_en'                => 'Al-Ghamdi',
            'gender'                      => 'male',
            'dob'                         => '2022-05-15',
            'blood_type'                  => 'O+',
            'national_id_or_birth_cert_no'=> 'BC-' . uniqid(),
            'nationality'                 => 'Saudi',
            'status'                      => 'registered',
            'admission_date'              => '2026-09-01',
            'notes'                       => 'Test child notes',
            'created_by_user_id'          => $this->adminUser->id,
        ]);

        $this->assertDatabaseHas('children', ['id' => $child->id, 'first_name_ar' => 'أحمد']);
        $this->assertEquals('أحمد محمد الغامدي', $child->full_name_ar);
        $this->assertEquals('Ahmed Mohammed Al-Ghamdi', $child->full_name_en);
        $this->assertNotEmpty($child->age_formatted);

        // Update Child
        $child->update([
            'status'     => 'enrolled',
            'blood_type' => 'AB+',
        ]);
        $this->assertDatabaseHas('children', ['id' => $child->id, 'status' => 'enrolled', 'blood_type' => 'AB+']);

        // Soft Delete Child
        $childId = $child->id;
        $child->delete();
        $this->assertSoftDeleted('children', ['id' => $childId]);
    }

    /**
     * Test 3: Guardian CRUD Operations.
     */
    public function test_guardian_crud_lifecycle(): void
    {
        $guardian = Guardian::create([
            'first_name_ar'       => 'سعود',
            'first_name_en'       => 'Saud',
            'last_name_ar'        => 'العتيبي',
            'last_name_en'        => 'Al-Otaibi',
            'phone_primary'       => '0551234567',
            'phone_secondary'     => '0559876543',
            'email'               => 'saud_' . uniqid() . '@example.com',
            'national_id_or_iqama'=> 'IQ-' . uniqid(),
            'occupation_ar'       => 'مهندس',
            'workplace_ar'        => 'شركة الكهرباء',
            'preferred_language'  => 'ar',
            'status'              => 'active',
            'notes'               => 'Guardian notes',
        ]);

        $this->assertDatabaseHas('guardians', ['id' => $guardian->id, 'first_name_ar' => 'سعود']);
        $this->assertEquals('سعود العتيبي', $guardian->full_name_ar);
        $this->assertEquals('Saud Al-Otaibi', $guardian->full_name_en);

        // Update Guardian
        $guardian->update(['status' => 'inactive', 'occupation_en' => 'Senior Engineer']);
        $this->assertDatabaseHas('guardians', ['id' => $guardian->id, 'status' => 'inactive', 'occupation_en' => 'Senior Engineer']);

        // Soft Delete Guardian
        $guardianId = $guardian->id;
        $guardian->delete();
        $this->assertSoftDeleted('guardians', ['id' => $guardianId]);
    }

    /**
     * Test 4: Child-Guardian Many-to-Many Relationship & Primary Constraints.
     */
    public function test_child_guardian_relationship_management(): void
    {
        $child = Child::create([
            'first_name_ar'  => 'سارة',
            'first_name_en'  => 'Sarah',
            'last_name_ar'   => 'الخالدي',
            'last_name_en'   => 'Al-Khaldi',
            'gender'         => 'female',
            'dob'            => '2023-01-10',
            'blood_type'     => 'A+',
            'status'         => 'registered',
            'admission_date' => '2026-09-01',
        ]);

        $father = Guardian::create([
            'first_name_ar' => 'خالد',
            'first_name_en' => 'Khalid',
            'last_name_ar'  => 'الخالدي',
            'last_name_en'  => 'Al-Khaldi',
            'phone_primary' => '0501112233',
            'status'        => 'active',
        ]);

        $mother = Guardian::create([
            'first_name_ar' => 'نورة',
            'first_name_en' => 'Noura',
            'last_name_ar'  => 'الخالدي',
            'last_name_en'  => 'Al-Khaldi',
            'phone_primary' => '0504445566',
            'status'        => 'active',
        ]);

        // Assign father as primary
        $service = app(\App\Services\ChildService::class);
        $service->assignGuardian($child->id, [
            'guardian_id'          => $father->id,
            'relationship'         => 'father',
            'is_primary'           => 1,
            'is_financial_sponsor' => 1,
            'can_pickup'           => 1,
            'can_access_portal'    => 1,
        ]);

        $this->assertDatabaseHas('child_guardians', [
            'child_id'    => $child->id,
            'guardian_id' => $father->id,
            'is_primary'  => 1,
        ]);

        // Assign mother as primary -> father should no longer be primary
        $service->assignGuardian($child->id, [
            'guardian_id'          => $mother->id,
            'relationship'         => 'mother',
            'is_primary'           => 1,
            'is_financial_sponsor' => 0,
            'can_pickup'           => 1,
            'can_access_portal'    => 1,
        ]);

        $this->assertDatabaseHas('child_guardians', [
            'child_id'    => $child->id,
            'guardian_id' => $mother->id,
            'is_primary'  => 1,
        ]);

        $this->assertDatabaseHas('child_guardians', [
            'child_id'    => $child->id,
            'guardian_id' => $father->id,
            'is_primary'  => 0,
        ]);

        // Verify relationships on Eloquent models
        $this->assertEquals(2, $child->guardians()->count());
        $this->assertEquals(1, $father->children()->count());
        $this->assertEquals(1, $mother->children()->count());

        // Remove father association safely
        $service->removeGuardian($child->id, $father->id);
        $this->assertEquals(1, $child->guardians()->count());
        $this->assertDatabaseMissing('child_guardians', [
            'child_id'    => $child->id,
            'guardian_id' => $father->id,
        ]);
    }

    /**
     * Test 5: Child Health Record Integration & Privacy.
     */
    public function test_child_health_record_association(): void
    {
        $child = Child::create([
            'first_name_ar'  => 'عمر',
            'first_name_en'  => 'Omar',
            'last_name_ar'   => 'الشهري',
            'last_name_en'   => 'Al-Shehri',
            'gender'         => 'male',
            'dob'            => '2021-11-20',
            'blood_type'     => 'B+',
            'status'         => 'registered',
            'admission_date' => '2026-09-01',
        ]);

        $healthRecord = ChildHealthRecord::create([
            'child_id'                  => $child->id,
            'has_allergies'             => 1,
            'allergies'                 => 'حساسية من الفول السوداني (Peanut allergy)',
            'chronic_diseases'          => 'ربو خفيف (Mild asthma)',
            'dietary_requirements'      => 'وجبات خالية من المكسرات',
            'pediatrician_name'         => 'د. طارق المنصور',
            'pediatrician_phone'        => '0557788990',
            'preferred_hospital'        => 'مستشفى الملك فيصل التخصصي',
            'special_care_instructions' => 'الاحتفاظ بجهاز الاستنشاق (Inhaler) متاحا دائما',
        ]);

        $this->assertDatabaseHas('child_health_records', [
            'child_id'      => $child->id,
            'has_allergies' => 1,
        ]);

        $this->assertTrue($child->healthRecord->has_allergies);
        $this->assertEquals('د. طارق المنصور', $child->healthRecord->pediatrician_name);
    }

    /**
     * Test 6: HTTP Controller Endpoints with Authentication.
     */
    public function test_authenticated_http_controller_endpoints(): void
    {
        $this->actingAs($this->adminUser, 'user');

        // Test Children Index
        $response = $this->get(route('system.child.index'));
        $response->assertStatus(200);

        // Test Child Create Page
        $createResponse = $this->get(route('system.child.create'));
        $createResponse->assertStatus(200);

        // Test Guardians Index
        $gResponse = $this->get(route('system.guardian.index'));
        $gResponse->assertStatus(200);

        // Test Guardian Create Page
        $gCreateResponse = $this->get(route('system.guardian.create'));
        $gCreateResponse->assertStatus(200);

        // Test DataTables AJAX response format for Children
        $dtResponse = $this->getJson(route('system.child.index') . '?isDataTable=true');
        $dtResponse->assertStatus(200);
        $dtResponse->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        // Test DataTables AJAX response format for Guardians
        $gDtResponse = $this->getJson(route('system.guardian.index') . '?isDataTable=true');
        $gDtResponse->assertStatus(200);
        $gDtResponse->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
    }

    /**
     * Test 7: Form Validation Rules (Child and Guardian).
     */
    public function test_form_validation_rejects_missing_required_fields(): void
    {
        $this->actingAs($this->adminUser, 'user');

        // Missing required fields on Child store
        $response = $this->postJson(route('system.child.store'), []);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['first_name_ar', 'first_name_en', 'last_name_ar', 'last_name_en', 'gender', 'dob', 'admission_date']);

        // Future date of birth should fail
        $futureResponse = $this->postJson(route('system.child.store'), [
            'first_name_ar'  => 'فهد',
            'first_name_en'  => 'Fahad',
            'last_name_ar'   => 'الدوسري',
            'last_name_en'   => 'Al-Dossary',
            'gender'         => 'male',
            'dob'            => date('Y-m-d', strtotime('+1 year')),
            'admission_date' => date('Y-m-d'),
            'status'         => 'registered',
        ]);
        $futureResponse->assertStatus(422);
        $futureResponse->assertJsonValidationErrors(['dob']);

        // Missing required fields on Guardian store
        $gResponse = $this->postJson(route('system.guardian.store'), []);
        $gResponse->assertStatus(422);
        $gResponse->assertJsonValidationErrors(['first_name_ar', 'first_name_en', 'last_name_ar', 'last_name_en', 'phone_primary']);
    }

    /**
     * Test 8: HTTP Relationship Assignment and Removal Endpoints.
     */
    public function test_http_assignment_and_removal_endpoints(): void
    {
        $this->actingAs($this->adminUser, 'user');

        $child = Child::create([
            'first_name_ar'  => 'ياسر',
            'first_name_en'  => 'Yasser',
            'last_name_ar'   => 'الحربي',
            'last_name_en'   => 'Al-Harbi',
            'gender'         => 'male',
            'dob'            => '2022-03-10',
            'blood_type'     => 'O+',
            'status'         => 'registered',
            'admission_date' => '2026-09-01',
        ]);

        $guardian = Guardian::create([
            'first_name_ar' => 'منصور',
            'first_name_en' => 'Mansour',
            'last_name_ar'  => 'الحربي',
            'last_name_en'  => 'Al-Harbi',
            'phone_primary' => '0566677889',
            'status'        => 'active',
        ]);

        // Assign guardian via HTTP POST
        $assignResponse = $this->postJson(route('system.child.assign-guardian', $child->id), [
            'child_id'             => $child->id,
            'guardian_id'          => $guardian->id,
            'relationship'         => 'father',
            'is_primary'           => 1,
            'is_financial_sponsor' => 1,
            'can_pickup'           => 1,
            'can_access_portal'    => 1,
        ]);
        $assignResponse->assertStatus(200);
        $assignResponse->assertJson(['status' => true]);

        $this->assertDatabaseHas('child_guardians', [
            'child_id'    => $child->id,
            'guardian_id' => $guardian->id,
            'relationship'=> 'father',
            'is_primary'  => 1,
        ]);

        // Remove guardian via HTTP DELETE
        $removeResponse = $this->deleteJson(route('system.child.remove-guardian', [
            'child'    => $child->id,
            'guardian' => $guardian->id,
        ]));
        $removeResponse->assertStatus(200);
        $removeResponse->assertJson(['status' => true]);

        $this->assertDatabaseMissing('child_guardians', [
            'child_id'    => $child->id,
            'guardian_id' => $guardian->id,
        ]);
    }

    /**
     * Test 9: Autocomplete Search Endpoints and Photo Upload Validation.
     */
    public function test_search_endpoints_and_file_upload(): void
    {
        $this->actingAs($this->adminUser, 'user');

        $guardian = Guardian::create([
            'first_name_ar' => 'عبدالله',
            'first_name_en' => 'Abdullah',
            'last_name_ar'  => 'القحطاني',
            'last_name_en'  => 'Al-Qahtani',
            'phone_primary' => '0599887766',
            'status'        => 'active',
        ]);

        $child = Child::create([
            'first_name_ar'  => 'ريما',
            'first_name_en'  => 'Reema',
            'last_name_ar'   => 'القحطاني',
            'last_name_en'   => 'Al-Qahtani',
            'gender'         => 'female',
            'dob'            => '2023-04-12',
            'blood_type'     => 'A-',
            'status'         => 'registered',
            'admission_date' => '2026-09-01',
        ]);

        // Search guardians endpoint
        $searchG = $this->getJson(route('system.child.search-guardians') . '?q=عبدالله');
        $searchG->assertStatus(200);
        $searchG->assertJsonFragment(['id' => $guardian->id]);

        // Search children endpoint
        $searchC = $this->getJson(route('system.guardian.search-children') . '?q=ريما');
        $searchC->assertStatus(200);
        $searchC->assertJsonFragment(['id' => $child->id]);

        // Invalid file upload type should be rejected
        $fakeTxt = \Illuminate\Http\UploadedFile::fake()->create('document.pdf', 100);
        $fileFailResponse = $this->postJson(route('system.child.store'), [
            'first_name_ar'  => 'وليد',
            'first_name_en'  => 'Waleed',
            'last_name_ar'   => 'السالم',
            'last_name_en'   => 'Al-Salem',
            'gender'         => 'male',
            'dob'            => '2022-01-01',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'O+',
            'photo'          => $fakeTxt,
        ]);
        $fileFailResponse->assertStatus(422);
        $fileFailResponse->assertJsonValidationErrors(['photo']);

        // Valid image upload should succeed
        \Illuminate\Support\Facades\Storage::fake('public');
        $fakeImg = \Illuminate\Http\UploadedFile::fake()->image('child_avatar.png', 200, 200);
        $fileSuccessResponse = $this->post(route('system.child.store'), [
            'first_name_ar'  => 'وليد',
            'first_name_en'  => 'Waleed',
            'last_name_ar'   => 'السالم',
            'last_name_en'   => 'Al-Salem',
            'gender'         => 'male',
            'dob'            => '2022-01-01',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'O+',
            'photo'          => $fakeImg,
        ]);
        $fileSuccessResponse->assertStatus(200);
        $this->assertDatabaseHas('children', ['first_name_ar' => 'وليد']);
    }

    /**
     * Test 10: Auto-generation of unique student code and persistence of custom code.
     */
    public function test_student_code_auto_generation_and_custom_code(): void
    {
        $this->actingAs($this->adminUser, 'user');

        // 1. Auto-generate code when omitted
        $respAuto = $this->post(route('system.child.store'), [
            'first_name_ar'  => 'مازن',
            'first_name_en'  => 'Mazen',
            'last_name_ar'   => 'النوبي',
            'last_name_en'   => 'Al-Noubi',
            'gender'         => 'male',
            'dob'            => '2020-03-10',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'B+',
        ]);
        $respAuto->assertStatus(200);

        $studentAuto = Child::where('first_name_ar', 'مازن')->first();
        $this->assertNotNull($studentAuto);
        $this->assertNotEmpty($studentAuto->student_code);
        $this->assertStringStartsWith('STU-' . date('Y') . '-', $studentAuto->student_code);

        // 2. Custom student code persists
        $customCode = 'STU-CUSTOM-' . uniqid();
        $respCustom = $this->post(route('system.child.store'), [
            'first_name_ar'  => 'ياسين',
            'first_name_en'  => 'Yassin',
            'last_name_ar'   => 'البدري',
            'last_name_en'   => 'Al-Badri',
            'gender'         => 'male',
            'dob'            => '2019-07-22',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'A+',
            'student_code'   => $customCode,
            'school_name'    => 'مدرسة النصر الرسمية للغات',
            'embassy_seating_number' => 'EGY-SEAT-7788',
        ]);
        $respCustom->assertStatus(200);

        $studentCustom = Child::where('student_code', $customCode)->first();
        $this->assertNotNull($studentCustom);
        $this->assertEquals('مدرسة النصر الرسمية للغات', $studentCustom->school_name);
        $this->assertEquals('EGY-SEAT-7788', $studentCustom->embassy_seating_number);
    }

    /**
     * Test 11: Duplicate student code is rejected by validation.
     */
    public function test_duplicate_student_code_is_rejected(): void
    {
        $this->actingAs($this->adminUser, 'user');

        $existingCode = 'STU-DUP-12345';
        Child::create([
            'first_name_ar'  => 'زياد',
            'first_name_en'  => 'Ziad',
            'last_name_ar'   => 'الصاوي',
            'last_name_en'   => 'Al-Sawi',
            'gender'         => 'male',
            'dob'            => '2018-02-14',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'O-',
            'student_code'   => $existingCode,
        ]);

        $resp = $this->postJson(route('system.child.store'), [
            'first_name_ar'  => 'كريم',
            'first_name_en'  => 'Karim',
            'last_name_ar'   => 'منير',
            'last_name_en'   => 'Mounir',
            'gender'         => 'male',
            'dob'            => '2018-06-18',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'A-',
            'student_code'   => $existingCode,
        ]);

        $resp->assertStatus(422);
        $resp->assertJsonValidationErrors(['student_code']);
    }

    /**
     * Test 12: Student search and filtering by academic entities (Grade Level, Academic Year, Classroom).
     */
    public function test_student_search_and_filtering_by_academic_entities(): void
    {
        $this->actingAs($this->adminUser, 'user');

        $year = AcademicYear::firstOrCreate(
            ['name_ar' => 'العام الأكاديمي للفلترة 2026-2027'],
            [
                'name_en'    => 'Filter Year 2026-2027',
                'start_date' => '2026-09-01',
                'end_date'   => '2027-06-30',
                'is_active'  => true,
                'status'     => 'active',
            ]
        );

        $ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'فئة عمرية ابتدائية'],
            ['name_en' => 'Primary Age Group', 'min_age_months' => 72, 'max_age_months' => 144, 'status' => 'active']
        );

        $classroom = Classroom::create([
            'age_group_id'  => $ageGroup->id,
            'name_ar'       => 'قاعة الإبداع',
            'name_en'       => 'Creativity Hall',
            'room_number'   => 'CR-99',
            'capacity'      => 30,
            'facility_type' => 'classroom',
            'status'        => 'active',
        ]);

        $stage = EducationalStage::firstOrCreate(
            ['code' => 'stage_primary'],
            ['name_ar' => 'المرحلة الابتدائية', 'name_en' => 'Primary Stage', 'order_index' => 2, 'is_active' => true]
        );

        $grade = GradeLevel::firstOrCreate(
            ['code' => 'gr_primary_3'],
            ['educational_stage_id' => $stage->id, 'name_ar' => 'الصف الثالث الابتدائي', 'name_en' => 'Grade 3 Primary', 'year_number' => 3, 'is_active' => true]
        );

        $track = CurriculumTrack::firstOrCreate(
            ['code' => 'egyptian_languages'],
            ['name_ar' => 'مسار اللغات التجريبي', 'name_en' => 'Languages Track', 'country_code' => 'EGY', 'is_active' => true]
        );

        // Student with active enrollment in this grade and classroom
        $studentTarget = Student::create([
            'first_name_ar'  => 'فريدة',
            'first_name_en'  => 'Farida',
            'last_name_ar'   => 'الشاذلي',
            'last_name_en'   => 'Al-Shazly',
            'gender'         => 'female',
            'dob'            => '2017-09-05',
            'admission_date' => '2026-09-01',
            'status'         => 'enrolled',
            'blood_type'     => 'O+',
            'student_code'   => 'STU-FARIDA-001',
        ]);

        Enrollment::create([
            'enrollment_code'     => Enrollment::generateUniqueCode(),
            'child_id'            => $studentTarget->id,
            'classroom_id'        => $classroom->id,
            'academic_year_id'    => $year->id,
            'grade_level_id'      => $grade->id,
            'curriculum_track_id' => $track->id,
            'enrollment_date'     => '2026-09-01',
            'status'              => 'active',
        ]);

        // Another student without this enrollment
        $studentOther = Student::create([
            'first_name_ar'  => 'مروان',
            'first_name_en'  => 'Marwan',
            'last_name_ar'   => 'العدوي',
            'last_name_en'   => 'Al-Adawi',
            'gender'         => 'male',
            'dob'            => '2017-11-12',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'A+',
            'student_code'   => 'STU-MARWAN-002',
        ]);

        // 1. Search by student code
        $respCode = $this->getJson(route('system.child.index') . '?isDataTable=true&student_code=STU-FARIDA');
        $respCode->assertStatus(200);
        $this->assertStringContainsString('STU-FARIDA-001', $respCode->getContent());
        $this->assertStringNotContainsString('STU-MARWAN-002', $respCode->getContent());

        // 2. Filter by grade level
        $respGrade = $this->getJson(route('system.child.index') . '?isDataTable=true&grade_level_id=' . $grade->id);
        $respGrade->assertStatus(200);
        $this->assertStringContainsString('STU-FARIDA-001', $respGrade->getContent());
        $this->assertStringNotContainsString('STU-MARWAN-002', $respGrade->getContent());

        // 3. Filter by classroom
        $respRoom = $this->getJson(route('system.child.index') . '?isDataTable=true&classroom_id=' . $classroom->id);
        $respRoom->assertStatus(200);
        $this->assertStringContainsString('STU-FARIDA-001', $respRoom->getContent());
        $this->assertStringNotContainsString('STU-MARWAN-002', $respRoom->getContent());
    }

    /**
     * Test 13: Prevent duplicate active enrollments in the same academic year.
     */
    public function test_prevent_duplicate_active_enrollments_in_same_academic_year(): void
    {
        $this->actingAs($this->adminUser, 'user');

        $year = AcademicYear::firstOrCreate(
            ['name_ar' => 'عام دراسي موحد 2026-2027'],
            ['name_en' => 'Unified Year 2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_active' => true, 'status' => 'active']
        );

        $ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'فئة تجريبية'],
            ['name_en' => 'Test Age Group', 'min_age_months' => 12, 'max_age_months' => 72, 'status' => 'active']
        );

        $room1 = Classroom::create([
            'age_group_id' => $ageGroup->id,
            'name_ar'      => 'فصل 1',
            'name_en'      => 'Room 1',
            'capacity'     => 20,
            'status'       => 'active',
        ]);

        $room2 = Classroom::create([
            'age_group_id' => $ageGroup->id,
            'name_ar'      => 'فصل 2',
            'name_en'      => 'Room 2',
            'capacity'     => 20,
            'status'       => 'active',
        ]);

        $student = Child::create([
            'first_name_ar'  => 'يوسف',
            'first_name_en'  => 'Youssef',
            'last_name_ar'   => 'صلاح',
            'last_name_en'   => 'Salah',
            'gender'         => 'male',
            'dob'            => '2021-04-10',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'B+',
        ]);

        // First active enrollment succeeds
        $resp1 = $this->post(route('system.enrollment.store'), [
            'child_id'         => $student->id,
            'classroom_id'     => $room1->id,
            'academic_year_id' => $year->id,
            'enrollment_date'  => '2026-09-01',
            'status'           => 'active',
        ]);
        $resp1->assertStatus(200);

        // Second active enrollment in same year should fail
        $resp2 = $this->post(route('system.enrollment.store'), [
            'child_id'         => $student->id,
            'classroom_id'     => $room2->id,
            'academic_year_id' => $year->id,
            'enrollment_date'  => '2026-09-01',
            'status'           => 'active',
        ]);
        $resp2->assertStatus(400); // Controller returns fail(message) with 400
        $json = $resp2->json();
        $this->assertFalse($json['status']);
        $this->assertStringContainsString('active enrollment', $json['message']);
    }

    /**
     * Test 14: Enrollment fails safely when no active academic year exists.
     */
    public function test_enrollment_fails_safely_when_no_active_academic_year_exists(): void
    {
        $this->actingAs($this->adminUser, 'user');

        // Deactivate all academic years in transaction
        AcademicYear::query()->update(['is_active' => false]);

        $ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'فئة تجريبية ثانية'],
            ['name_en' => 'Test Age Group 2', 'min_age_months' => 12, 'max_age_months' => 72, 'status' => 'active']
        );

        $room = Classroom::create([
            'age_group_id' => $ageGroup->id,
            'name_ar'      => 'قاعة النيل',
            'name_en'      => 'Nile Hall',
            'capacity'     => 20,
            'status'       => 'active',
        ]);

        $student = Child::create([
            'first_name_ar'  => 'ملك',
            'first_name_en'  => 'Malak',
            'last_name_ar'   => 'حامد',
            'last_name_en'   => 'Hamed',
            'gender'         => 'female',
            'dob'            => '2020-08-15',
            'admission_date' => '2026-09-01',
            'status'         => 'registered',
            'blood_type'     => 'AB-',
        ]);

        $resp = $this->post(route('system.enrollment.store'), [
            'child_id'        => $student->id,
            'classroom_id'    => $room->id,
            'enrollment_date' => '2026-09-01',
            'status'          => 'active',
        ]);

        $resp->assertStatus(400);
        $json = $resp->json();
        $this->assertFalse($json['status']);
        $this->assertStringContainsString('No active academic year', $json['message']);
    }

    /**
     * Test 15: Classroom transfer preserves grade level and curriculum track while updating history.
     */
    public function test_classroom_transfer_preserves_grade_and_curriculum_track(): void
    {
        $this->actingAs($this->adminUser, 'user');

        $year = AcademicYear::current() ?? AcademicYear::firstOrCreate(
            ['name_ar' => 'عام النقل 2026-2027'],
            ['name_en' => 'Transfer Year 2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_active' => true, 'status' => 'active']
        );

        $ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'فئة النقل'],
            ['name_en' => 'Transfer Age Group', 'min_age_months' => 24, 'max_age_months' => 48, 'status' => 'active']
        );

        $roomFrom = Classroom::create([
            'age_group_id' => $ageGroup->id,
            'name_ar'      => 'فصل أ',
            'name_en'      => 'Room A',
            'capacity'     => 15,
            'status'       => 'active',
        ]);

        $roomTo = Classroom::create([
            'age_group_id' => $ageGroup->id,
            'name_ar'      => 'فصل ب',
            'name_en'      => 'Room B',
            'capacity'     => 15,
            'status'       => 'active',
        ]);

        $stage = EducationalStage::firstOrCreate(
            ['code' => 'stage_nursery'],
            ['name_ar' => 'رياض الأطفال', 'name_en' => 'Nursery', 'order_index' => 1, 'is_active' => true]
        );

        $grade = GradeLevel::firstOrCreate(
            ['code' => 'gr_kg1'],
            ['educational_stage_id' => $stage->id, 'name_ar' => 'المستوى الأول رياض أطفال', 'name_en' => 'KG1', 'year_number' => 1, 'is_active' => true]
        );

        $track = CurriculumTrack::firstOrCreate(
            ['code' => 'egyptian_national'],
            ['name_ar' => 'المسار الوطني المصري', 'name_en' => 'Egyptian Track', 'country_code' => 'EGY', 'is_active' => true]
        );

        $student = Student::create([
            'first_name_ar'  => 'حمزة',
            'first_name_en'  => 'Hamza',
            'last_name_ar'   => 'عثمان',
            'last_name_en'   => 'Osman',
            'gender'         => 'male',
            'dob'            => '2022-09-10',
            'admission_date' => '2026-09-01',
            'status'         => 'enrolled',
            'blood_type'     => 'O+',
            'student_code'   => 'STU-HAMZA-TRANSFER',
        ]);

        $initialEnrollment = Enrollment::create([
            'enrollment_code'     => Enrollment::generateUniqueCode(),
            'child_id'            => $student->id,
            'classroom_id'        => $roomFrom->id,
            'academic_year_id'    => $year->id,
            'grade_level_id'      => $grade->id,
            'curriculum_track_id' => $track->id,
            'enrollment_date'     => '2026-09-01',
            'status'              => 'active',
        ]);

        // Perform transfer
        $respTransfer = $this->post(route('system.enrollment.transfer', $initialEnrollment->id), [
            'new_classroom_id' => $roomTo->id,
            'transfer_date'    => '2026-10-01',
            'notes'            => 'Student requested to move to Room B',
        ]);

        $respTransfer->assertStatus(200);
        $json = $respTransfer->json();
        $this->assertTrue($json['status']);

        // Check old enrollment
        $initialEnrollment->refresh();
        $this->assertEquals('transferred', $initialEnrollment->status);
        $this->assertEquals('2026-10-01', $initialEnrollment->end_date->format('Y-m-d'));

        // Check new enrollment
        $newEnrollment = Enrollment::where('child_id', $student->id)
            ->where('classroom_id', $roomTo->id)
            ->where('status', 'active')
            ->first();

        $this->assertNotNull($newEnrollment);
        $this->assertEquals($grade->id, $newEnrollment->grade_level_id);
        $this->assertEquals($track->id, $newEnrollment->curriculum_track_id);
        $this->assertEquals('2026-10-01', $newEnrollment->enrollment_date->format('Y-m-d'));

        // Verify Student currentGradeLevel dynamic accessor still resolves correctly
        $student->refresh();
        $this->assertEquals($grade->id, $student->currentGradeLevel->id);
    }
}

