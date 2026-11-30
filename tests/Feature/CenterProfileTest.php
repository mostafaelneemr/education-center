<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\NotificationSetting;
use App\Models\PermissionGroup;
use App\Models\User;
use App\Services\InvoiceService;
use App\Support\CenterProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * دولة المنشأة (مصر / السعودية): الإعدادات وأثرها على الضريبة والعملة والحقول
 */
class CenterProfileTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        CenterProfile::flush();
        NotificationSetting::where('category', 'center')->delete();

        $group = PermissionGroup::firstOrCreate(['id' => 131], ['name' => 'Center Settings Test', 'is_supervisor' => 1, 'system' => 'master']);
        $this->grantAllSystemRoutes($group->id);

        $this->admin = User::create([
            'name' => 'Center Admin', 'email' => 'center_' . uniqid() . '@example.com', 'password' => bcrypt('secret123'),
            'status' => 1, 'permission_group_id' => $group->id, 'default_language' => 'ar', 'force_reset_password' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        CenterProfile::flush();
        parent::tearDown();
    }

    private function subscriptionInvoiceTotal(): array
    {
        $year = AcademicYear::firstOrCreate(['name_ar' => 'عام اختبار الدولة'], ['name_en' => 'Country Test Year', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'is_active' => true, 'status' => 'active']);
        $guardian = Guardian::create(['first_name_ar' => 'ولي', 'last_name_ar' => 'اختبار', 'national_id_or_iqama' => 'CT' . uniqid(), 'phone_primary' => '0500000099', 'status' => 'active']);
        $child = Child::create(['first_name_ar' => 'طفل', 'last_name_ar' => 'اختبار', 'gender' => 'male', 'dob' => '2022-01-01', 'status' => 'enrolled']);
        $plan = FeePlan::create(['name_ar' => 'باقة اختبار', 'name_en' => 'Test Plan', 'code' => 'CT-' . uniqid(), 'billing_cycle' => 'monthly', 'plan_type' => 'full_time', 'base_fee' => 1000, 'is_active' => true]);
        $sub = ChildSubscription::create(['child_id' => $child->id, 'guardian_id' => $guardian->id, 'fee_plan_id' => $plan->id, 'academic_year_id' => $year->id, 'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d', strtotime('+30 days')), 'agreed_price' => 1000, 'status' => 'active', 'payment_status' => 'unpaid']);

        $invoice = app(InvoiceService::class)->createFromSubscription($sub)['data'];

        return [(float) $invoice->tax_amount, (float) $invoice->total_amount];
    }

    public function test_egypt_is_default_and_subscription_invoices_have_no_vat(): void
    {
        config(['center.default_country' => 'eg']);

        $this->assertSame('eg', CenterProfile::country());
        $this->assertSame('EGP', CenterProfile::currency());
        $this->assertSame([0.0, 1000.0], $this->subscriptionInvoiceTotal());
    }

    public function test_saudi_profile_adds_15_percent_vat_to_subscription_invoices(): void
    {
        CenterProfile::save(CenterProfile::KEY_COUNTRY, 'sa');

        $this->assertSame('SAR', CenterProfile::currency());
        $this->assertSame([150.0, 1150.0], $this->subscriptionInvoiceTotal());
    }

    public function test_settings_page_switches_country_and_custom_vat_rate(): void
    {
        $this->actingAs($this->admin, 'user')->get(route('system.center-settings.index'))->assertOk();

        $this->actingAs($this->admin, 'user')->post(route('system.center-settings.update'), [
            'country' => 'sa', 'center_name' => 'مركز الاختبار', 'vat_number' => '310000000000003', 'vat_rate' => '5', 'vat_rate_touched' => '1',
        ])->assertRedirect(route('system.center-settings.index'));

        CenterProfile::flush();
        $this->assertSame('sa', CenterProfile::country());
        $this->assertSame('310000000000003', CenterProfile::vatNumber());
        $this->assertSame(5.0, CenterProfile::vatRate());
        $this->assertSame([50.0, 1050.0], $this->subscriptionInvoiceTotal());

        // التحويل لمصر بدون تعديل النسبة يعيدها لصفر
        $this->actingAs($this->admin, 'user')->post(route('system.center-settings.update'), ['country' => 'eg', 'vat_rate' => '5']);
        CenterProfile::flush();
        $this->assertSame('eg', CenterProfile::country());
        $this->assertSame(0.0, CenterProfile::vatRate());
    }

    public function test_settings_reject_invalid_country_and_vat_number(): void
    {
        $this->actingAs($this->admin, 'user')
            ->post(route('system.center-settings.update'), ['country' => 'xx', 'vat_number' => 'abc'])
            ->assertSessionHasErrors(['country', 'vat_number']);
    }
}
