<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\FeePackageAddon;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PermissionGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * اختبارات الانحدار لمشاكل Sprint 1 الحرجة:
 * 1.1 إصلاح خطأ SQL في DataTables جدول المستخدمين (users.id بدلاً من user.id)
 * 1.2 إصلاح خطأ SQL عند إضافة/تعديل رسم غير خاضع للضريبة مع tax_rate = null
 * 1.3 إصلاح عرض JSON خام عند حفظ الفواتير والمدفوعات والرسوم والمراسلات من فورم HTML
 */
class Sprint1BlockersRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Guardian $guardian;
    protected Child $student;

    protected function setUp(): void
    {
        parent::setUp();

        $group = PermissionGroup::firstOrCreate(
            ['id' => 141],
            ['name' => 'Sprint 1 Regression Admin', 'is_supervisor' => 1, 'system' => 'master']
        );
        $this->grantAllSystemRoutes($group->id);

        $this->admin = User::create([
            'name'                 => 'Sprint1 QA Admin ' . uniqid(),
            'email'                => 'sprint1_qa_' . uniqid() . '@example.com',
            'mobile'               => '010' . rand(10000000, 99999999),
            'password'             => bcrypt('secret123'),
            'status'               => 1,
            'permission_group_id'  => $group->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        $this->guardian = Guardian::create([
            'first_name_ar' => 'محمود',
            'last_name_ar'  => 'اختبار',
            'phone_primary' => '010' . rand(10000000, 99999999),
            'status'        => 'active',
        ]);

        $this->student = Child::create([
            'student_code'  => Child::generateUniqueCode(),
            'first_name_ar' => 'أحمد',
            'last_name_ar'  => 'محمود',
            'gender'        => 'male',
            'status'        => 'registered',
        ]);

        $this->student->guardians()->attach($this->guardian->id, [
            'relationship'         => 'father',
            'is_primary'           => true,
            'is_financial_sponsor' => true,
            'can_pickup'           => true,
        ]);
    }

    public function test_users_datatable_orders_and_searches_using_users_table_columns(): void
    {
        $columns = [
            ['data' => 'id', 'name' => 'users.id', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'name', 'name' => 'users.name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => $this->admin->name, 'regex' => 'false']],
            ['data' => 'mobile', 'name' => 'users.mobile', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'permission_group', 'name' => 'permission_groups.name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'status', 'name' => 'users.status', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'created_at', 'name' => 'users.created_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '', 'regex' => 'false']],
        ];

        $response = $this->actingAs($this->admin, 'user')->getJson(route('system.user.index', [
            'isDataTable' => 1,
            'draw'        => 1,
            'start'       => 0,
            'length'      => 10,
            'columns'     => $columns,
            'order'       => [['column' => 0, 'dir' => 'desc']],
        ]));

        $response->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $names = collect($response->json('data'))->pluck('name')->implode(' ');
        $this->assertStringContainsString($this->admin->name, $names);

        // الترتيب بتاريخ الإنشاء (users.created_at بدلاً من user.date_added)
        $orderByCreated = $this->actingAs($this->admin, 'user')->getJson(route('system.user.index', [
            'isDataTable' => 1,
            'draw'        => 2,
            'start'       => 0,
            'length'      => 10,
            'columns'     => $columns,
            'order'       => [['column' => 5, 'dir' => 'desc']],
        ]));

        $orderByCreated->assertOk();
    }

    public function test_non_taxable_fee_defaults_null_tax_rate_to_zero_on_create_and_update(): void
    {
        $payload = [
            'name_ar'        => 'مذكرة أحياء - اختبار',
            'name_en'        => 'Biology Booklet Test',
            'fee_type'       => 'one_time',
            'default_amount' => 50,
            'is_taxable'     => 0,
            'tax_rate'       => null,
            'status'         => 'active',
        ];

        $createResponse = $this->actingAs($this->admin, 'user')
            ->post(route('system.fee.store'), $payload);

        $createResponse->assertRedirect(route('system.fee.index'))
            ->assertSessionHas('msg');

        $fee = FeePackageAddon::where('name_ar', 'مذكرة أحياء - اختبار')->latest('id')->firstOrFail();
        $this->assertEquals(0, (int) $fee->is_taxable);
        $this->assertEquals(0.0, (float) $fee->tax_rate);

        $updateResponse = $this->actingAs($this->admin, 'user')
            ->patch(route('system.fee.update', $fee->id), array_merge($payload, [
                'default_amount' => 60,
                'is_taxable'     => 0,
                'tax_rate'       => null,
            ]));

        $updateResponse->assertRedirect(route('system.fee.index'))
            ->assertSessionHas('msg');

        $fee->refresh();
        $this->assertEquals(60.0, (float) $fee->default_amount);
        $this->assertEquals(0.0, (float) $fee->tax_rate);
    }

    public function test_fee_invoice_payment_and_communication_redirect_for_html_and_keep_json_for_ajax(): void
    {
        // 1. Fee via JSON (backwards compatibility)
        $feeJson = $this->actingAs($this->admin, 'user')->postJson(route('system.fee.store'), [
            'name_ar'        => 'ملزمة فيزياء JSON',
            'name_en'        => 'Physics Booklet JSON',
            'fee_type'       => 'one_time',
            'default_amount' => 45,
            'is_taxable'     => 0,
            'tax_rate'       => null,
            'status'         => 'active',
        ]);
        $feeJson->assertOk()->assertJsonPath('status', true);

        // 2. Invoice via HTML form POST -> Redirect (not raw JSON)
        $invoicePayload = [
            'child_id'    => $this->student->id,
            'guardian_id' => $this->guardian->id,
            'issue_date'  => now()->toDateString(),
            'due_date'    => now()->addDays(7)->toDateString(),
            'items'       => [
                [
                    'item_type'       => 'plan_fee',
                    'description_ar'  => 'اشتراك شهري - اختبار',
                    'quantity'        => 1,
                    'unit_price'      => 200,
                    'discount_amount' => 0,
                    'tax_rate'        => 0,
                ],
            ],
        ];

        $invoiceHtml = $this->actingAs($this->admin, 'user')
            ->post(route('system.invoice.store'), $invoicePayload);

        $invoice = Invoice::where('child_id', $this->student->id)->latest('id')->firstOrFail();
        $invoiceHtml->assertRedirect(route('system.invoice.show', $invoice->id))
            ->assertSessionHas('msg');

        // Invoice via JSON
        $invoiceJson = $this->actingAs($this->admin, 'user')
            ->postJson(route('system.invoice.store'), $invoicePayload);
        $invoiceJson->assertOk()->assertJsonPath('status', true);

        // 3. Payment via HTML form POST -> Redirect (not raw JSON)
        $paymentHtml = $this->actingAs($this->admin, 'user')
            ->post(route('system.payment.store'), [
                'guardian_id'    => $this->guardian->id,
                'payment_date'   => now()->toDateString(),
                'amount'         => 100,
                'payment_method' => 'cash',
                'allocations'    => [
                    ['invoice_id' => $invoice->id, 'allocated_amount' => 100],
                ],
            ]);

        $payment = Payment::where('guardian_id', $this->guardian->id)->latest('id')->firstOrFail();
        $paymentHtml->assertRedirect(route('system.payment.show', $payment->id))
            ->assertSessionHas('msg');

        // Payment via JSON
        $paymentJson = $this->actingAs($this->admin, 'user')
            ->postJson(route('system.payment.store'), [
                'guardian_id'    => $this->guardian->id,
                'payment_date'   => now()->toDateString(),
                'amount'         => 50,
                'payment_method' => 'cash',
                'allocations'    => [
                    ['invoice_id' => $invoice->id, 'allocated_amount' => 50],
                ],
            ]);
        $paymentJson->assertOk()->assertJsonPath('status', true);

        // 4. Communication single & bulk via HTML form POST -> Redirect (not raw JSON)
        $commHtml = $this->actingAs($this->admin, 'user')
            ->post(route('system.communication.store'), [
                'guardian_id'  => $this->guardian->id,
                'child_id'     => $this->student->id,
                'channel'      => 'in_app',
                'category'     => 'general',
                'subject'      => 'اختبار تحويل الرسالة',
                'message_body' => 'التأكد من عدم عرض JSON خام.',
            ]);
        $commHtml->assertRedirect(route('system.communication.index'))
            ->assertSessionHas('msg');

        $bulkHtml = $this->actingAs($this->admin, 'user')
            ->post(route('system.communication.bulk'), [
                'guardian_ids' => [$this->guardian->id],
                'channel'      => 'in_app',
                'category'     => 'announcement',
                'subject'      => 'إعلان جماعي تجريبي',
                'message_body' => 'اختبار الإرسال الجماعي بدون JSON خام.',
            ]);
        $bulkHtml->assertRedirect(route('system.communication.index'))
            ->assertSessionHas('msg');

        // Communication via JSON
        $commJson = $this->actingAs($this->admin, 'user')
            ->postJson(route('system.communication.store'), [
                'guardian_id'  => $this->guardian->id,
                'channel'      => 'in_app',
                'category'     => 'general',
                'subject'      => 'اختبار JSON',
                'message_body' => 'تأكيد استمرار دعم AJAX.',
            ]);
        $commJson->assertOk()->assertJsonPath('status', true);
    }

    public function test_guardian_create_and_update_succeed_without_english_names(): void
    {
        $createRes = $this->actingAs($this->admin, 'user')->postJson(route('system.guardian.store'), [
            'first_name_ar'      => 'سعيد',
            'last_name_ar'       => 'أحمد',
            'first_name_en'      => '',
            'last_name_en'       => null,
            'phone_primary'      => '01055554444',
            'preferred_language' => 'ar',
            'status'             => 'active',
        ]);

        $createRes->assertOk()->assertJsonPath('status', true);

        $guardian = Guardian::where('phone_primary', '01055554444')->latest('id')->firstOrFail();
        $this->assertSame('', $guardian->first_name_en);
        $this->assertSame('', $guardian->last_name_en);

        $updateRes = $this->actingAs($this->admin, 'user')->patchJson(route('system.guardian.update', $guardian->id), [
            'first_name_ar'      => 'سعيد محدث',
            'last_name_ar'       => 'أحمد',
            'first_name_en'      => '',
            'last_name_en'       => '',
            'phone_primary'      => '01055554444',
            'preferred_language' => 'ar',
            'status'             => 'active',
            'notes'              => 'تم التعديل بدون اسم إنجليزي',
        ]);

        $updateRes->assertOk()->assertJsonPath('status', true);
        $this->assertEquals('سعيد محدث', $guardian->fresh()->first_name_ar);
    }

    public function test_payment_can_allocate_single_invoice_when_other_rows_are_zero_or_empty(): void
    {
        $inv1 = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->student->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => now()->toDateString(),
            'due_date'       => now()->addDays(7)->toDateString(),
            'total_amount'   => 100,
            'balance_due'    => 100,
            'paid_amount'    => 0,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        $inv2 = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->student->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => now()->toDateString(),
            'due_date'       => now()->addDays(14)->toDateString(),
            'total_amount'   => 150,
            'balance_due'    => 150,
            'paid_amount'    => 0,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        $res = $this->actingAs($this->admin, 'user')->post(route('system.payment.store'), [
            'guardian_id'    => $this->guardian->id,
            'payment_date'   => now()->toDateString(),
            'amount'         => 100,
            'payment_method' => 'cash',
            'allocations'    => [
                ['invoice_id' => $inv1->id, 'allocated_amount' => 100],
                ['invoice_id' => $inv2->id, 'allocated_amount' => 0],
            ],
        ]);

        $payment = Payment::where('guardian_id', $this->guardian->id)->latest('id')->firstOrFail();
        $res->assertRedirect(route('system.payment.show', $payment->id))
            ->assertSessionHas('msg');

        $this->assertEquals(Invoice::STATUS_PAID, $inv1->fresh()->status);
        $this->assertEquals(Invoice::STATUS_UNPAID, $inv2->fresh()->status);
        $this->assertEquals(150.0, (float) $inv2->fresh()->balance_due);
    }

    public function test_dashboard_renders_all_sidebar_submenus_and_avoids_broken_kt_search(): void
    {
        $res = $this->actingAs($this->admin, 'user')->get(route('system.dashboard'));
        $res->assertOk();

        $html = $res->getContent();
        $this->assertStringNotContainsString('id="kt_header_search"', $html);
        $this->assertStringContainsString('id="kt_app_sidebar_menu"', $html);

        foreach ([
            route('system.center.students.index'),
            route('system.guardian.index'),
            route('system.center.groups.index'),
            route('system.center.teachers.index'),
            route('system.center.branches.index'),
            route('system.center.rooms.index'),
            route('system.invoice.index'),
            route('system.payment.index'),
            route('system.communication.index'),
            route('system.reports.index'),
            route('system.user.index'),
            route('system.center-settings.index'),
        ] as $url) {
            $this->assertStringContainsString($url, $html);
        }
    }
}
