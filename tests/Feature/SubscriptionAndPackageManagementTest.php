<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildSubscription;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\FeePlan;
use App\Models\PermissionGroup;
use App\Models\SubscriptionUsageLedger;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SubscriptionAndPackageManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;
    protected $permissionGroup;
    protected $academicYear;
    protected $classroom;
    protected $child;
    protected $enrollment;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Super Admin Group & User
        $this->permissionGroup = PermissionGroup::firstOrCreate(
            ['id' => 127],
            [
                'name'          => 'Super Admin Test',
                'is_supervisor' => 1,
                'system'        => 'master',
            ]
        );

        $routes = [
            'system.subscription-plan.index',
            'system.subscription-plan.show',
            'system.subscription-plan.create',
            'system.subscription-plan.store',
            'system.subscription-plan.edit',
            'system.subscription-plan.update',
            'system.subscription-plan.destroy',

            'system.child-subscription.index',
            'system.child-subscription.show',
            'system.child-subscription.create',
            'system.child-subscription.store',
            'system.child-subscription.edit',
            'system.child-subscription.update',
            'system.child-subscription.reports',
            'system.child-subscription.renew',
            'system.child-subscription.suspend',
            'system.child-subscription.resume',
            'system.child-subscription.cancel',
            'system.child-subscription.deduct-usage',
            'system.child-subscription.reconcile',
            'system.child-subscription.reverse-usage',
            'system.child-subscription.destroy',

            'system.attendance.check-in',
            'system.attendance.check-out',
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

        $this->adminUser = User::create([
            'name'                 => 'Subscription Tester ' . uniqid(),
            'email'                => 'sub_tester_' . uniqid() . '@example.com',
            'mobile'               => '9665' . rand(10000000, 99999999),
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $this->permissionGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        // 2. Academic Year
        $this->academicYear = AcademicYear::firstOrCreate(
            ['name_ar' => 'العام التجريبي 2026-2027'],
            [
                'name_en'    => 'Test Year 2026-2027',
                'start_date' => '2026-09-01',
                'end_date'   => '2027-06-30',
                'is_active'  => true,
                'status'     => 'active',
            ]
        );

        // 3. Age Group & Classroom
        $ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'مجموعة الاختبار'],
            [
                'name_en'   => 'Test Age Group',
                'min_age_months' => 24,
                'max_age_months' => 36,
                'is_active' => true,
            ]
        );

        $this->classroom = Classroom::create([
            'name_ar'          => 'فصل الزهور ' . uniqid(),
            'name_en'          => 'Flowers Class ' . uniqid(),
            'room_number'      => 'A-' . rand(100, 999),
            'capacity'         => 20,
            'academic_year_id' => $this->academicYear->id,
            'age_group_id'     => $ageGroup->id,
            'status'           => 'active',
        ]);

        // 4. Test Child
        $this->child = Child::create([
            'first_name_ar' => 'حمزة',
            'last_name_ar'  => 'النمري',
            'first_name_en' => 'Hamza',
            'last_name_en'  => 'Al-Nemri',
            'gender'        => 'male',
            'dob'           => Carbon::now()->subYears(3)->format('Y-m-d'),
            'status'        => 'enrolled',
        ]);

        // 5. Active Enrollment
        $this->enrollment = Enrollment::create([
            'child_id'         => $this->child->id,
            'classroom_id'     => $this->classroom->id,
            'academic_year_id' => $this->academicYear->id,
            'enrollment_date'  => Carbon::now()->subMonths(1)->format('Y-m-d'),
            'status'           => 'active',
        ]);
    }

    public function test_can_create_a_monthly_subscription_plan(): void
    {
        $planData = [
            'name_ar'         => 'اشتراك شهري منتظم ' . uniqid(),
            'name_en'         => 'Regular Monthly Plan',
            'code'            => 'PLAN-' . rand(1000, 9999),
            'plan_type'       => 'monthly',
            'base_fee'        => 1200.00,
            'currency'        => 'SAR',
            'billing_cycle'   => 'monthly',
            'validity_days'   => 30,
            'is_active'       => '1',
            'description'     => 'Full month unlimited attendance',
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.subscription-plan.store'), $planData);

        $response->assertOk();
        $response->assertJson(['status' => true]);
        $this->assertDatabaseHas('fee_plans', [
            'name_en'   => 'Regular Monthly Plan',
            'plan_type' => 'monthly',
            'base_fee'  => 1200.00,
        ]);
    }

    public function test_can_create_a_day_package_plan(): void
    {
        $planData = [
            'name_ar'         => 'باقة 10 أيام حضور ' . uniqid(),
            'name_en'         => '10 Days Attendance Pack',
            'code'            => 'DAY-10-' . rand(100, 999),
            'plan_type'       => 'day_pack',
            'base_fee'        => 500.00,
            'currency'        => 'SAR',
            'included_days'   => 10,
            'validity_days'   => 60,
            'is_active'       => '1',
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.subscription-plan.store'), $planData);

        $response->assertOk();
        $response->assertJson(['status' => true]);
        $this->assertDatabaseHas('fee_plans', [
            'plan_type'     => 'day_pack',
            'included_days' => 10,
            'validity_days' => 60,
        ]);
    }

    public function test_can_create_an_hour_package_plan(): void
    {
        $planData = [
            'name_ar'         => 'باقة 20 ساعة رعاية ' . uniqid(),
            'name_en'         => '20 Hours Care Pack',
            'code'            => 'HOUR-20-' . rand(100, 999),
            'plan_type'       => 'hour_pack',
            'base_fee'        => 400.00,
            'currency'        => 'SAR',
            'included_hours'  => 20.0,
            'validity_days'   => 45,
            'is_active'       => '1',
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.subscription-plan.store'), $planData);

        $response->assertOk();
        $response->assertJson(['status' => true]);
        $this->assertDatabaseHas('fee_plans', [
            'plan_type'      => 'hour_pack',
            'included_hours' => 20.0,
        ]);
    }

    public function test_validates_package_quantities_and_prices(): void
    {
        // Negative price or missing package quantities should fail
        $invalidData = [
            'name_ar'        => 'باقة غير صالحة',
            'plan_type'      => 'day_pack',
            'base_fee'       => -50.00, // Invalid: negative price
            'included_days'  => 0,      // Invalid: must be at least 1
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.subscription-plan.store'), $invalidData);

        $response->assertSessionHasErrors(['base_fee', 'included_days']);
    }

    public function test_blocks_deletion_of_plans_referenced_by_subscriptions(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'خطة مرتبطة باشتراك',
            'name_en'       => 'Referenced Plan',
            'code'          => 'REF-PLAN-' . rand(100, 999),
            'plan_type'     => 'monthly',
            'base_fee'      => 800.00,
            'currency'      => 'SAR',
            'is_active'     => true,
        ]);

        // Attach a subscription to this plan
        ChildSubscription::create([
            'child_id'          => $this->child->id,
            'fee_plan_id'       => $plan->id,
            'start_date'        => Carbon::now()->format('Y-m-d'),
            'status'            => 'active',
            'agreed_price'      => 800.00,
        ]);

        // Attempt deletion via destroy endpoint
        $response = $this->actingAs($this->adminUser, 'user')
            ->delete(route('system.subscription-plan.destroy', $plan->id));

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);
        $this->assertDatabaseHas('fee_plans', ['id' => $plan->id]);
    }

    public function test_can_assign_a_day_package_to_a_child_and_freeze_contractual_price(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة 15 يوم',
            'name_en'       => '15 Days Pack',
            'code'          => 'PACK-15-' . rand(100, 999),
            'plan_type'     => 'day_pack',
            'base_fee'      => 750.00,
            'currency'      => 'SAR',
            'included_days' => 15,
            'validity_days' => 30,
            'is_active'     => true,
        ]);

        $subData = [
            'child_id'    => $this->child->id,
            'fee_plan_id' => $plan->id,
            'start_date'  => Carbon::now()->format('Y-m-d'),
            'status'      => 'active',
            'notes'       => 'Contractual assignment test',
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.store'), $subData);

        $response->assertOk();
        $response->assertJson(['status' => true]);

        // Verify the subscription record has the frozen agreed price and initialized balance
        $subscription = ChildSubscription::where('child_id', $this->child->id)
            ->where('fee_plan_id', $plan->id)
            ->first();

        $this->assertNotNull($subscription);
        $this->assertEquals(750.00, (float) $subscription->agreed_price);
        $this->assertEquals(15, (int) $subscription->initial_quantity);
        $this->assertEquals(15, (int) $subscription->remaining_quantity);
        $this->assertEquals('active', $subscription->status);

        // Even if an administrator changes the plan's price afterwards:
        $plan->update(['base_fee' => 999.00]);
        $subscription->refresh();
        $this->assertEquals(750.00, (float) $subscription->agreed_price, 'Contractual agreed price must not change when plan fee is updated.');
    }

    public function test_accurately_calculates_expiration_dates_for_monthly_and_validity_plans(): void
    {
        // 1. Monthly plan expiration calculation
        $monthlyPlan = FeePlan::create([
            'name_ar'       => 'خطة شهرية',
            'plan_type'     => 'monthly',
            'base_fee'      => 1000.00,
            'is_active'     => true,
        ]);

        $expDate = ChildSubscription::calculateExpirationDate('2026-01-01', $monthlyPlan);
        $this->assertEquals('2026-01-31', $expDate);

        // Month-end calculation with non-overflow (Jan 31 -> Feb 27)
        $expDateMonthEnd = ChildSubscription::calculateExpirationDate('2026-01-31', $monthlyPlan);
        $this->assertEquals('2026-02-27', $expDateMonthEnd);

        // 2. Day-based validity pack
        $dayPack = FeePlan::create([
            'name_ar'       => 'باقة 60 يوم صلاحية',
            'plan_type'     => 'day_pack',
            'base_fee'      => 500.00,
            'included_days' => 10,
            'validity_days' => 60,
            'is_active'     => true,
        ]);

        $expDay = ChildSubscription::calculateExpirationDate('2026-03-01', $dayPack);
        $this->assertEquals('2026-04-30', $expDay);
    }

    public function test_safely_deducts_usage_and_updates_remaining_balance(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة 5 أيام',
            'plan_type'     => 'day_pack',
            'base_fee'      => 300.00,
            'included_days' => 5,
            'is_active'     => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 300.00,
            'initial_quantity'   => 5,
            'remaining_quantity' => 5,
            'status'             => 'active',
        ]);

        // Deduct 1 day
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.deduct-usage', $subscription->id), [
                'usage_quantity'   => 1,
                'unit'             => 'day',
                'transaction_date' => Carbon::now()->format('Y-m-d'),
                'description'      => 'Attended day session',
            ]);

        $response->assertOk();
        $response->assertJson(['status' => true]);
        $subscription->refresh();

        $this->assertEquals(4, (int) $subscription->remaining_quantity);
        $this->assertEquals(1, $subscription->usageLedgers()->count());

        $ledger = $subscription->usageLedgers()->first();
        $this->assertEquals(1, (float) $ledger->usage_quantity);
        $this->assertEquals('day', $ledger->unit);
        $this->assertFalse((bool) $ledger->is_reversal);
    }

    public function test_prevents_deductions_exceeding_the_remaining_balance(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة محدودة',
            'plan_type'     => 'day_pack',
            'base_fee'      => 200.00,
            'included_days' => 2,
            'is_active'     => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 200.00,
            'initial_quantity'   => 2,
            'remaining_quantity' => 1, // Only 1 day remaining
            'status'             => 'active',
        ]);

        // Attempting to deduct 3 days should fail
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.deduct-usage', $subscription->id), [
                'usage_quantity'   => 3,
                'unit'             => 'day',
                'transaction_date' => Carbon::now()->format('Y-m-d'),
            ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => false]);

        $subscription->refresh();
        $this->assertEquals(1, (int) $subscription->remaining_quantity, 'Balance must not change when deduction exceeds available balance.');
    }

    public function test_marks_subscription_as_exhausted_when_balance_reaches_zero(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة يوم واحد',
            'plan_type'     => 'day_pack',
            'base_fee'      => 100.00,
            'included_days' => 1,
            'is_active'     => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 100.00,
            'initial_quantity'   => 1,
            'remaining_quantity' => 1,
            'status'             => 'active',
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.deduct-usage', $subscription->id), [
                'usage_quantity'   => 1,
                'unit'             => 'day',
                'transaction_date' => Carbon::now()->format('Y-m-d'),
            ]);

        $response->assertOk();
        $subscription->refresh();
        $this->assertEquals(0, (int) $subscription->remaining_quantity);
        $this->assertEquals('exhausted', $subscription->status);
    }

    public function test_prevents_duplicate_deductions_for_the_same_attendance_session(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة أيام',
            'plan_type'     => 'day_pack',
            'base_fee'      => 500.00,
            'included_days' => 10,
            'is_active'     => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 500.00,
            'initial_quantity'   => 10,
            'remaining_quantity' => 10,
            'status'             => 'active',
        ]);

        $attendance = ChildAttendance::create([
            'child_id'        => $this->child->id,
            'classroom_id'    => $this->classroom->id,
            'attendance_date' => Carbon::now()->format('Y-m-d'),
            'status'          => 'present',
        ]);

        // First deduction against attendance
        $service = app(\App\Services\ChildSubscriptionService::class);
        $firstResult = $service->deductUsage($subscription->id, [
            'usage_quantity'   => 1,
            'unit'             => 'day',
            'transaction_date' => Carbon::now()->format('Y-m-d'),
            'attendance_id'    => $attendance->id,
        ]);

        $this->assertTrue($firstResult['status']);

        // Second deduction attempt with same attendance session should return false with error message
        $secondResult = $service->deductUsage($subscription->id, [
            'usage_quantity'   => 1,
            'unit'             => 'day',
            'transaction_date' => Carbon::now()->format('Y-m-d'),
            'attendance_id'    => $attendance->id,
        ]);

        $this->assertFalse($secondResult['status']);
        $this->assertStringContainsString('already been deducted', $secondResult['message']);
    }

    public function test_can_reverse_a_usage_entry_and_restore_balance(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة قابلة للإلغاء',
            'plan_type'     => 'day_pack',
            'base_fee'      => 300.00,
            'included_days' => 5,
            'is_active'     => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 300.00,
            'initial_quantity'   => 5,
            'remaining_quantity' => 5,
            'status'             => 'active',
        ]);

        $service = app(\App\Services\ChildSubscriptionService::class);
        $result = $service->deductUsage($subscription->id, [
            'usage_quantity'   => 2,
            'unit'             => 'day',
            'transaction_date' => Carbon::now()->format('Y-m-d'),
            'description'      => 'Mistaken deduction',
        ]);

        $this->assertTrue($result['status']);
        $ledger = $result['data'];

        $subscription->refresh();
        $this->assertEquals(3, (int) $subscription->remaining_quantity);

        // Reverse usage
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.reverse-usage', $subscription->id), [
                'ledger_id' => $ledger->id,
                'reason'    => 'Child was absent; deduction refunded',
            ]);

        $response->assertOk();
        $response->assertJson(['status' => true]);
        $subscription->refresh();

        $this->assertEquals(5, (int) $subscription->remaining_quantity, 'Balance must be restored after reversal.');
        $this->assertEquals(2, $subscription->usageLedgers()->count());

        $reversalLedger = $subscription->usageLedgers()->where('is_reversal', true)->first();
        $this->assertNotNull($reversalLedger);
        $this->assertEquals($ledger->id, $reversalLedger->reversal_of_id);
    }

    public function test_can_renew_a_subscription_without_overwriting_historical_records(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'اشتراك للتجديد',
            'plan_type'     => 'monthly',
            'base_fee'      => 900.00,
            'validity_days' => 30,
            'is_active'     => true,
        ]);

        $oldSubscription = ChildSubscription::create([
            'child_id'     => $this->child->id,
            'fee_plan_id'  => $plan->id,
            'start_date'   => Carbon::now()->subDays(30)->format('Y-m-d'),
            'end_date'     => Carbon::now()->format('Y-m-d'),
            'agreed_price' => 900.00,
            'status'       => 'expired',
        ]);

        $renewalStartDate = Carbon::now()->addDay()->format('Y-m-d');
        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.renew', $oldSubscription->id), [
                'start_date' => $renewalStartDate,
                'notes'      => 'Renewed for another month',
            ]);

        $response->assertOk();
        $response->assertJson(['status' => true]);

        // Old subscription record should still exist intact
        $this->assertDatabaseHas('child_subscriptions', [
            'id'     => $oldSubscription->id,
            'status' => 'expired',
        ]);

        // New renewal subscription should exist with 'active' status
        $this->assertDatabaseHas('child_subscriptions', [
            'child_id'    => $this->child->id,
            'fee_plan_id' => $plan->id,
            'start_date'  => $renewalStartDate,
            'status'      => 'active',
        ]);
    }

    public function test_can_cancel_an_active_subscription(): void
    {
        $plan = FeePlan::create([
            'name_ar'   => 'اشتراك للإلغاء',
            'plan_type' => 'monthly',
            'base_fee'  => 500.00,
            'is_active' => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'     => $this->child->id,
            'fee_plan_id'  => $plan->id,
            'start_date'   => Carbon::now()->format('Y-m-d'),
            'agreed_price' => 500.00,
            'status'       => 'active',
        ]);

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.cancel', $subscription->id), [
                'reason' => 'Family moved to another city',
            ]);

        $response->assertOk();
        $response->assertJson(['status' => true]);
        $subscription->refresh();
        $this->assertEquals('cancelled', $subscription->status);
    }

    public function test_provides_datatable_ajax_endpoints_for_plans_and_subscriptions(): void
    {
        // Plans AJAX DataTables
        $responsePlans = $this->actingAs($this->adminUser, 'user')
            ->getJson(route('system.subscription-plan.index') . '?isDataTable=true');

        $responsePlans->assertOk();
        $responsePlans->assertJsonStructure(['data', 'recordsTotal', 'recordsFiltered']);

        // Child Subscriptions AJAX DataTables
        $responseSubs = $this->actingAs($this->adminUser, 'user')
            ->getJson(route('system.child-subscription.index') . '?isDataTable=true');

        $responseSubs->assertOk();
        $responseSubs->assertJsonStructure(['data', 'recordsTotal', 'recordsFiltered']);
    }

    public function test_can_create_unlimited_attendance_package_with_grace_period(): void
    {
        $planData = [
            'name_ar'           => 'باقة غير محدودة ' . uniqid(),
            'name_en'           => 'Unlimited Access Pack',
            'code'              => 'UNLTD-' . rand(1000, 9999),
            'plan_type'         => 'unlimited',
            'base_fee'          => 2500.00,
            'currency'          => 'SAR',
            'validity_days'     => 90,
            'grace_period_days' => 7,
            'is_active'         => '1',
            'description'       => 'Unlimited attendance package with 7 days grace period',
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.subscription-plan.store'), $planData);

        $response->assertOk();
        $response->assertJson(['status' => true]);
        $this->assertDatabaseHas('fee_plans', [
            'plan_type'         => 'unlimited',
            'grace_period_days' => 7,
            'base_fee'          => 2500.00,
        ]);
    }

    public function test_can_suspend_subscription_and_resume_with_permitted_validity_extension(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'خطة قابلة للتعليق',
            'plan_type'     => 'monthly',
            'base_fee'      => 1000.00,
            'validity_days' => 30,
            'is_active'     => true,
        ]);

        $initialEndDate = Carbon::now()->addDays(20)->format('Y-m-d');
        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->subDays(10)->format('Y-m-d'),
            'end_date'           => $initialEndDate,
            'agreed_price'       => 1000.00,
            'status'             => 'active',
        ]);

        // 1. Suspend the subscription
        $suspendResponse = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.suspend', $subscription->id), [
                'reason' => 'Child travel abroad for 5 days',
            ]);

        $suspendResponse->assertOk();
        $suspendResponse->assertJson(['status' => true]);

        $subscription->refresh();
        $this->assertEquals('suspended', $subscription->status);
        $this->assertNotNull($subscription->suspended_at);
        $this->assertEquals('Child travel abroad for 5 days', $subscription->suspension_reason);

        // 2. Simulate 5 days of suspension elapsed
        $subscription->suspended_at = Carbon::now()->subDays(5);
        $subscription->save();

        // 3. Resume with extension
        $resumeResponse = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.resume', $subscription->id), [
                'extend_validity' => '1',
            ]);

        $resumeResponse->assertOk();
        $resumeResponse->assertJson(['status' => true]);

        $subscription->refresh();
        $this->assertEquals('active', $subscription->status);
        $this->assertNotNull($subscription->resumed_at);

        // Verify end_date was extended by the 5 suspended days
        $expectedEndDate = Carbon::parse($initialEndDate)->addDays(5)->format('Y-m-d');
        $this->assertEquals($expectedEndDate, $subscription->end_date->format('Y-m-d'));
    }

    public function test_financial_separation_between_subscription_status_and_payment_status(): void
    {
        $plan = FeePlan::create([
            'name_ar'   => 'اشتراك مالي منفصل',
            'plan_type' => 'monthly',
            'base_fee'  => 1500.00,
            'is_active' => true,
        ]);

        $subData = [
            'child_id'       => $this->child->id,
            'fee_plan_id'    => $plan->id,
            'start_date'     => Carbon::now()->format('Y-m-d'),
            'status'         => 'active', // Operational status is active
            'payment_status' => 'unpaid', // Financial payment status is unpaid
        ];

        $response = $this->actingAs($this->adminUser, 'user')
            ->post(route('system.child-subscription.store'), $subData);

        $response->assertOk();

        $sub = ChildSubscription::where('child_id', $this->child->id)
            ->where('fee_plan_id', $plan->id)
            ->first();

        $this->assertNotNull($sub);
        // Operational status is active, but financial status is strictly unpaid
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('unpaid', $sub->payment_status);
        $this->assertFalse($sub->isPaid());
    }

    public function test_idempotent_attendance_to_usage_integration_for_day_pack(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة أيام تفاعلية',
            'plan_type'     => 'day_pack',
            'base_fee'      => 600.00,
            'included_days' => 10,
            'is_active'     => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->subDays(2)->format('Y-m-d'),
            'end_date'           => Carbon::now()->addDays(30)->format('Y-m-d'),
            'agreed_price'       => 600.00,
            'initial_quantity'   => 10,
            'remaining_quantity' => 10,
            'status'             => 'active',
        ]);

        $attendanceService = app(\App\Services\AttendanceService::class);

        // 1. First check-in
        $checkInResult = $attendanceService->checkIn([
            'child_id'        => $this->child->id,
            'attendance_date' => Carbon::now()->format('Y-m-d'),
            'check_in_time'   => '08:30:00',
            'status'          => 'present',
        ]);

        $this->assertTrue($checkInResult['status']);
        $subscription->refresh();
        $this->assertEquals(9, (int) $subscription->remaining_quantity, 'Day package must deduct 1 day upon check-in.');

        $attendance = $checkInResult['data'];

        // 2. Idempotent check: calling syncAttendanceCheckIn again for same attendance record must not double-deduct
        $subService = app(\App\Services\ChildSubscriptionService::class);
        $secondSync = $subService->syncAttendanceCheckIn($attendance);

        $this->assertNull($secondSync, 'Second sync attempt must be skipped idempotently.');
        $subscription->refresh();
        $this->assertEquals(9, (int) $subscription->remaining_quantity, 'Balance must remain 9 after duplicate sync attempt.');
    }

    public function test_hour_based_package_consumption_and_rounding_rules_from_attendance_checkout(): void
    {
        $plan = FeePlan::create([
            'name_ar'        => 'باقة ساعات دقيقة',
            'plan_type'      => 'hour_pack',
            'base_fee'       => 800.00,
            'included_hours' => 20.0,
            'is_active'      => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->subDays(1)->format('Y-m-d'),
            'end_date'           => Carbon::now()->addDays(30)->format('Y-m-d'),
            'agreed_price'       => 800.00,
            'initial_quantity'   => 20.0,
            'remaining_quantity' => 20.0,
            'status'             => 'active',
        ]);

        // Attendance session: 09:00:00 to 10:15:00 = 75 minutes.
        // Rounding rule: min 0.5 hr, rounded up to nearest 0.5 hr -> ceil(75/30)*0.5 = 1.5 hours.
        $attendance = ChildAttendance::create([
            'child_id'        => $this->child->id,
            'classroom_id'    => $this->classroom->id,
            'attendance_date' => Carbon::now()->format('Y-m-d'),
            'status'          => 'present',
            'check_in_time'   => '09:00:00',
            'check_out_time'  => '10:15:00',
        ]);

        $subService = app(\App\Services\ChildSubscriptionService::class);
        $syncResult = $subService->syncAttendanceCheckOut($attendance);

        $this->assertNotNull($syncResult);
        $this->assertTrue($syncResult['status']);

        $subscription->refresh();
        $this->assertEquals(18.5, (float) $subscription->remaining_quantity, 'Billed hours must be 1.5, leaving 18.5 hours remaining.');

        // Verify ledger entry
        $ledger = SubscriptionUsageLedger::where('attendance_id', $attendance->id)->first();
        $this->assertNotNull($ledger);
        $this->assertEquals(1.5, (float) $ledger->usage_quantity);
        $this->assertEquals('hour', $ledger->unit);
    }

    public function test_missing_checkout_handling_does_not_silently_deduct_arbitrary_hours(): void
    {
        $plan = FeePlan::create([
            'name_ar'        => 'باقة ساعات حذرة',
            'plan_type'      => 'hour_pack',
            'base_fee'       => 500.00,
            'included_hours' => 15.0,
            'is_active'      => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 500.00,
            'initial_quantity'   => 15.0,
            'remaining_quantity' => 15.0,
            'status'             => 'active',
        ]);

        // Checked in at 08:00 but check_out_time is MISSING (null)
        $attendance = ChildAttendance::create([
            'child_id'        => $this->child->id,
            'classroom_id'    => $this->classroom->id,
            'attendance_date' => Carbon::now()->format('Y-m-d'),
            'status'          => 'present',
            'check_in_time'   => '08:00:00',
            'check_out_time'  => null,
        ]);

        $subService = app(\App\Services\ChildSubscriptionService::class);
        $syncResult = $subService->syncAttendanceCheckOut($attendance);

        $this->assertNull($syncResult, 'Must not deduct hours when check_out_time is missing.');
        $subscription->refresh();
        $this->assertEquals(15.0, (float) $subscription->remaining_quantity, 'Balance must remain unchanged when check-out time is missing.');
    }

    public function test_usage_reconciliation_and_reversal_when_attendance_is_marked_absent_or_deleted(): void
    {
        $plan = FeePlan::create([
            'name_ar'       => 'باقة قابلة للتسوية',
            'plan_type'     => 'day_pack',
            'base_fee'      => 400.00,
            'included_days' => 5,
            'is_active'     => true,
        ]);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 400.00,
            'initial_quantity'   => 5,
            'remaining_quantity' => 5,
            'status'             => 'active',
        ]);

        // 1. Child attends and is deducted
        $attendance = ChildAttendance::create([
            'child_id'        => $this->child->id,
            'classroom_id'    => $this->classroom->id,
            'attendance_date' => Carbon::now()->format('Y-m-d'),
            'status'          => 'present',
            'check_in_time'   => '08:00:00',
        ]);

        $subService = app(\App\Services\ChildSubscriptionService::class);
        $subService->syncAttendanceCheckIn($attendance);

        $subscription->refresh();
        $this->assertEquals(4, (int) $subscription->remaining_quantity);

        // 2. Correction: attendance was marked by mistake, child was actually absent
        $attendanceService = app(\App\Services\AttendanceService::class);
        $markAbsentResult = $attendanceService->markAbsentOrExcused([
            'child_id'        => $this->child->id,
            'attendance_date' => Carbon::now()->format('Y-m-d'),
            'status'          => 'absent',
            'remarks'         => 'Mistakenly checked in; child was absent',
            'force_update'    => true,
        ]);

        $this->assertTrue($markAbsentResult['status']);

        // 3. Balance must be reconciled and restored back to 5
        $subscription->refresh();
        $this->assertEquals(5, (int) $subscription->remaining_quantity, 'Balance must be restored when attendance is corrected to absent.');

        // 4. An auditable reversal ledger must exist
        $reversalLedger = SubscriptionUsageLedger::where('subscription_id', $subscription->id)
            ->where('is_reversal', true)
            ->first();

        $this->assertNotNull($reversalLedger);
        $this->assertStringContainsString('Attendance cancellation or absence', $reversalLedger->description);
    }

    public function test_expiration_command_and_exhausted_balances(): void
    {
        $plan = FeePlan::create([
            'name_ar'   => 'خطة للاختبار المنتهي',
            'plan_type' => 'monthly',
            'base_fee'  => 500.00,
            'is_active' => true,
        ]);

        // Past subscription (end_date 2 days ago)
        $pastSubscription = ChildSubscription::create([
            'child_id'     => $this->child->id,
            'fee_plan_id'  => $plan->id,
            'start_date'   => Carbon::now()->subDays(32)->format('Y-m-d'),
            'end_date'     => Carbon::now()->subDays(2)->format('Y-m-d'),
            'agreed_price' => 500.00,
            'status'       => 'active',
        ]);

        // Zero balance package
        $exhaustedSubscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'fee_plan_id'        => $plan->id,
            'start_date'         => Carbon::now()->format('Y-m-d'),
            'agreed_price'       => 500.00,
            'initial_quantity'   => 5,
            'remaining_quantity' => 0,
            'status'             => 'active',
        ]);

        // Run artisan command
        $exitCode = \Illuminate\Support\Facades\Artisan::call('subscriptions:expire');
        $this->assertEquals(0, $exitCode);

        $pastSubscription->refresh();
        $this->assertEquals('expired', $pastSubscription->status);

        $exhaustedSubscription->refresh();
        $this->assertEquals('exhausted', $exhaustedSubscription->status);
    }

    public function test_subscription_reports_endpoint_and_authorization(): void
    {
        // 1. Authorized user can access reports
        $response = $this->actingAs($this->adminUser, 'user')
            ->get(route('system.child-subscription.reports'));

        $response->assertOk();
        $response->assertViewHas('stats');
        $response->assertViewHas('expiringSubscriptions');
        $response->assertViewHas('lowBalancePackages');

        // 2. Restricted user without permissions is denied with 401
        $restrictedGroup = PermissionGroup::create([
            'name'          => 'Restricted Tester Group ' . uniqid(),
            'is_supervisor' => 0,
            'system'        => 'master',
        ]);

        $restrictedUser = User::create([
            'name'                 => 'Restricted Staff ' . uniqid(),
            'email'                => 'restricted_' . uniqid() . '@example.com',
            'mobile'               => '9665' . rand(10000000, 99999999),
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $restrictedGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        $unauthResponse = $this->actingAs($restrictedUser, 'user')
            ->get(route('system.child-subscription.reports'));

        $unauthResponse->assertStatus(401);
    }
}
