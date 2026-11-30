<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\FeePackageAddon;
use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PermissionGroup;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * اختبارات الموديل المالي والفواتير والمدفوعات والتوثيق (FinancialManagementTest)
 *
 * تغطي هذه الفئة كافة متطلبات المهمة الخامسة (Task 5):
 * 1. إعدادات الرسوم والتحقق من صحتها.
 * 2. إصدار الفواتير وترقيمها التسلسلي الفريد وحمايته من التزامن.
 * 3. الحسابات النقدية والضريبية والخصومات على الخادم.
 * 4. السداد الجزئي والكامل وسندات القبض.
 * 5. تخصيص الدفعة على أكثر من فاتورة.
 * 6. منع السداد الزائد (Over-allocation) وتكرار الأرقام المرجعية.
 * 7. تجميد السعر التعاقدي للاشتراكات ومنع الفواتير المكررة (Idempotency).
 * 8. مزامنة الحالة المالية للاشتراكات مع الفواتير.
 * 9. عكس واسترداد سندات القبض وإعادة الأرصدة (Reversals & Refunds).
 * 10. إلغاء الفواتير غير المسددة وحماية الفواتير المسددة.
 * 11. الصلاحيات والموجهات وطباعة الإيصالات والفواتير.
 */
class FinancialManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;
    protected $permissionGroup;
    protected $guardian;
    protected $child;
    protected $academicYear;
    protected $feePlan;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. إنشاء مجموعة الصلاحيات والمستخدم الإداري
        $this->permissionGroup = PermissionGroup::firstOrCreate(
            ['id' => 128],
            [
                'name'          => 'Finance Admin Test',
                'is_supervisor' => 1,
                'system'        => 'master',
            ]
        );

        $routes = [
            'system.invoice.index',
            'system.invoice.show',
            'system.invoice.create',
            'system.invoice.store',
            'system.invoice.print',
            'system.invoice.cancel',
            'system.invoice.create-from-subscription',
            'system.payment.index',
            'system.payment.show',
            'system.payment.create',
            'system.payment.store',
            'system.payment.receipt',
            'system.payment.reverse',
            'system.payment.pending-invoices',
            'system.fee.index',
            'system.fee.create',
            'system.fee.store',
            'system.fee.edit',
            'system.fee.update',
            'system.fee.destroy',
            'system.finance.reports',
            'system.child-subscription.index',
            'system.child-subscription.show',
        ];

        foreach ($routes as $route) {
            DB::table('permissions')->updateOrInsert(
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
            'name'                 => 'Finance Tester ' . uniqid(),
            'email'                => 'fin_tester_' . uniqid() . '@example.com',
            'mobile'               => '9665' . rand(10000000, 99999999),
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $this->permissionGroup->id,
            'default_language'     => 'ar',
            'force_reset_password' => 0,
        ]);

        // 2. العام الدراسي التجريبي
        $this->academicYear = AcademicYear::firstOrCreate(
            ['name_ar' => 'العام المالي التجريبي 2026-2027'],
            [
                'name_en'    => 'Financial Year 2026-2027',
                'start_date' => '2026-09-01',
                'end_date'   => '2027-06-30',
                'is_active'  => true,
                'status'     => 'active',
            ]
        );

        // 3. ولي الأمر
        $this->guardian = Guardian::create([
            'first_name_ar'        => 'أحمد',
            'last_name_ar'         => 'المنصور',
            'first_name_en'        => 'Ahmed',
            'last_name_en'         => 'Al-Mansour',
            'national_id_or_iqama' => '10' . rand(10000000, 99999999),
            'phone_primary'        => '05' . rand(10000000, 99999999),
            'status'               => 'active',
        ]);

        // 4. الطفل / الطالب
        $this->child = Child::create([
            'first_name_ar' => 'يوسف',
            'last_name_ar'  => 'المنصور',
            'first_name_en' => 'Youssef',
            'last_name_en'  => 'Al-Mansour',
            'gender'        => 'male',
            'date_of_birth' => '2023-01-15',
            'status'        => 'enrolled',
        ]);

        // ربط الطالب بولي أمره كمسؤول مالي
        $this->child->guardians()->attach($this->guardian->id, [
            'relationship'         => 'father',
            'is_primary'           => true,
            'is_financial_sponsor' => true,
            'can_pickup'           => true,
        ]);

        // 5. خطة الرسوم الدراسية
        $this->feePlan = FeePlan::create([
            'name_ar'          => 'باقة الروضة الأساسية',
            'name_en'          => 'Basic KG Plan',
            'code'             => 'PLAN-FIN-' . uniqid(),
            'billing_cycle'    => 'monthly',
            'plan_type'        => 'full_time',
            'base_fee'         => 3000.00,
            'registration_fee' => 500.00,
            'currency'         => 'EGP',
            'is_active'        => true,
        ]);
    }

    /**
     * 1. اختبار إنشاء وتعريف بطاقات الرسوم والتحقق من صحة مدخلاتها
     */
    public function test_fee_definition_crud_and_validation()
    {
        $this->actingAs($this->adminUser, 'user');

        // اختبار التحقق: حقول مطلوبة
        $response = $this->postJson(route('system.fee.store'), []);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name_ar', 'name_en', 'fee_type', 'default_amount', 'status']);

        // إنشاء رسم جديد بنجاح
        $feeData = [
            'name_ar'        => 'رسوم اشتراك باص النقل',
            'name_en'        => 'Transportation Bus Fee',
            'fee_type'       => FeePackageAddon::TYPE_RECURRING_MONTHLY,
            'default_amount' => 800.00,
            'is_taxable'     => 1,
            'tax_rate'       => 14.00,
            'status'         => FeePackageAddon::STATUS_ACTIVE,
        ];

        $storeResponse = $this->postJson(route('system.fee.store'), $feeData);
        $storeResponse->assertStatus(200);

        $this->assertDatabaseHas('fee_package_addons', [
            'name_ar'        => 'رسوم اشتراك باص النقل',
            'default_amount' => 800.00,
            'status'         => 'active',
        ]);

        $fee = FeePackageAddon::where('name_ar', 'رسوم اشتراك باص النقل')->first();
        $this->assertNotEmpty($fee->code, 'يجب توليد كود فريد تلقائياً للرسم');

        // تحديث الرسم
        $updateResponse = $this->patchJson(route('system.fee.update', $fee->id), array_merge($feeData, [
            'default_amount' => 950.00,
        ]));
        $updateResponse->assertStatus(200);
        $this->assertEquals(950.00, (float)$fee->fresh()->default_amount);
    }

    /**
     * 2. اختبار ترقيم الفواتير الفريد والمتسلسل بصيغة INV-YYYY-XXXX وحمايته من التزامن
     */
    public function test_unique_invoice_number_generation()
    {
        $year = (int) date('Y');
        $num1 = Invoice::generateUniqueInvoiceNumber($year);
        $this->assertMatchesRegularExpression('/^INV-' . $year . '-\d{4}$/', $num1);

        // إنشاء فاتورة بالرقم الأول
        Invoice::create([
            'invoice_number' => $num1,
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 1000.00,
            'balance_due'    => 1000.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        $num2 = Invoice::generateUniqueInvoiceNumber($year);
        $this->assertNotEquals($num1, $num2, 'يجب أن يكون رقم الفاتورة التالي مختلفاً وتصاعدياً');

        $seq1 = (int) substr($num1, -4);
        $seq2 = (int) substr($num2, -4);
        $this->assertEquals($seq1 + 1, $seq2, 'الرقم التالي يجب أن يزيد بمقدار 1');
    }

    /**
     * 3. اختبار احتساب إجماليات الفاتورة والخصومات والضرائب على الخادم حصراً
     */
    public function test_server_side_monetary_calculations_and_discounts()
    {
        $this->actingAs($this->adminUser, 'user');

        // بند 1: 2 * 500 = 1000، خصم 100، الصافي 900، ضريبة 14% = 126، الإجمالي = 1026
        // بند 2: 1 * 400 = 400، خصم 0، ضريبة 0، الإجمالي = 400
        // إجمالي الفاتورة المتوقع = 1026 + 400 = 1426.00
        $invoiceData = [
            'child_id'    => $this->child->id,
            'guardian_id' => $this->guardian->id,
            'issue_date'  => date('Y-m-d'),
            'due_date'    => date('Y-m-d', strtotime('+10 days')),
            'items'       => [
                [
                    'item_type'       => 'plan_fee',
                    'description_ar'  => 'رسوم تعليمية شهرية',
                    'quantity'        => 2.0,
                    'unit_price'      => 500.00,
                    'discount_amount' => 100.00,
                    'tax_rate'        => 14.00,
                ],
                [
                    'item_type'       => 'material_fee',
                    'description_ar'  => 'كتب وأدوات دراسية',
                    'quantity'        => 1.0,
                    'unit_price'      => 400.00,
                    'discount_amount' => 0.00,
                    'tax_rate'        => 0.00,
                ],
            ],
        ];

        $response = $this->postJson(route('system.invoice.store'), $invoiceData);
        $response->assertStatus(200);

        $invoice = Invoice::latest('id')->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(1400.00, (float) $invoice->subtotal, 'المجموع الفرعي = 1000 + 400');
        $this->assertEquals(100.00, (float) $invoice->discount_amount, 'الخصم = 100');
        $this->assertEquals(126.00, (float) $invoice->tax_amount, 'الضريبة = 126');
        $this->assertEquals(1426.00, (float) $invoice->total_amount, 'الإجمالي = 1426');
        $this->assertEquals(1426.00, (float) $invoice->balance_due, 'الرصيد المستحق في البداية يساوي الإجمالي');
        $this->assertEquals(Invoice::STATUS_UNPAID, $invoice->status);
    }

    /**
     * 4. اختبار دورة السداد الكامل والجزئي وتغير حالات الفاتورة والرصيد المتبقي
     */
    public function test_partial_and_full_payment_transitions()
    {
        $this->actingAs($this->adminUser, 'user');
        $paymentService = app(PaymentService::class);

        // إنشاء فاتورة بمبلغ 1000
        $invoice = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+5 days')),
            'total_amount'   => 1000.00,
            'balance_due'    => 1000.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        // دفعة جزئية أولى بمبلغ 400
        $payment1Result = $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 400.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_CASH,
            'allocations'    => [
                [
                    'invoice_id'       => $invoice->id,
                    'allocated_amount' => 400.00,
                ],
            ],
        ], $this->adminUser->id);

        $this->assertTrue($payment1Result['status']);
        $invoice->refresh();

        $this->assertEquals(400.00, (float) $invoice->paid_amount);
        $this->assertEquals(600.00, (float) $invoice->balance_due);
        $this->assertEquals(Invoice::STATUS_PARTIALLY_PAID, $invoice->status, 'يجب أن تتحول حالة الفاتورة إلى مسددة جزئياً');

        // دفعة ثانية متبقية بمبلغ 600
        $payment2Result = $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 600.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_POS_CARD,
            'allocations'    => [
                [
                    'invoice_id'       => $invoice->id,
                    'allocated_amount' => 600.00,
                ],
            ],
        ], $this->adminUser->id);

        $this->assertTrue($payment2Result['status']);
        $invoice->refresh();

        $this->assertEquals(1000.00, (float) $invoice->paid_amount);
        $this->assertEquals(0.00, (float) $invoice->balance_due);
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->status, 'يجب أن تتحول حالة الفاتورة إلى مسددة بالكامل');
    }

    /**
     * 5. اختبار تخصيص سند قبض واحد لتغطية أكثر من فاتورة مستحقة
     */
    public function test_payment_allocation_across_multiple_invoices()
    {
        $paymentService = app(PaymentService::class);

        // إنشاء فاتورتين لنفس ولي الأمر
        $invA = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 500.00,
            'balance_due'    => 500.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        $invB = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 300.00,
            'balance_due'    => 300.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        // سند قبض واحد بمبلغ 800 يغطي 500 للفاتورة A و300 للفاتورة B
        $result = $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 800.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'reference_number' => 'TRANS-MULTI-' . uniqid(),
            'allocations'    => [
                ['invoice_id' => $invA->id, 'allocated_amount' => 500.00],
                ['invoice_id' => $invB->id, 'allocated_amount' => 300.00],
            ],
        ], $this->adminUser->id);

        $this->assertTrue($result['status']);
        $this->assertEquals(Invoice::STATUS_PAID, $invA->fresh()->status);
        $this->assertEquals(Invoice::STATUS_PAID, $invB->fresh()->status);
        $this->assertEquals(0.00, (float) $invA->fresh()->balance_due);
        $this->assertEquals(0.00, (float) $invB->fresh()->balance_due);
    }

    /**
     * 6. اختبار منع تجاوز المبالغ المخصصة لقيمة السند الإجمالي ومنع السداد المزدوج
     */
    public function test_prevention_of_over_allocation_and_duplicate_reference()
    {
        $paymentService = app(PaymentService::class);

        $inv = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 1000.00,
            'balance_due'    => 1000.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        // اختبار 1: مبالغ التخصيص (600) تتجاوز قيمة السند (500)
        $failResult = $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 500.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_CASH,
            'allocations'    => [
                ['invoice_id' => $inv->id, 'allocated_amount' => 600.00],
            ],
        ], $this->adminUser->id);

        $this->assertFalse($failResult['status'], 'يجب رفض السند عند تجاوز مجموع التخصيصات لقيمة السند');

        // اختبار 2: منع تكرار الرقم المرجعي للحوالة البنكية
        $refNumber = 'BANK-REF-DUPLICATE-' . uniqid();
        $pay1 = $paymentService->recordPayment([
            'guardian_id'      => $this->guardian->id,
            'amount'           => 100.00,
            'payment_date'     => date('Y-m-d'),
            'payment_method'   => Payment::METHOD_BANK_TRANSFER,
            'reference_number' => $refNumber,
        ], $this->adminUser->id);
        $this->assertTrue($pay1['status']);

        // محاولة تسجيل سند آخر بنفس الرقم المرجعي
        $pay2 = $paymentService->recordPayment([
            'guardian_id'      => $this->guardian->id,
            'amount'           => 100.00,
            'payment_date'     => date('Y-m-d'),
            'payment_method'   => Payment::METHOD_BANK_TRANSFER,
            'reference_number' => $refNumber,
        ], $this->adminUser->id);
        $this->assertFalse($pay2['status'], 'يجب منع تكرار الرقم المرجعي للحوالة البنكية');
    }

    /**
     * 7. اختبار تجميد السعر التعاقدي للاشتراك ومنع تكرار إصدار الفواتير (Idempotency)
     */
    public function test_subscription_contractual_price_snapshot_and_idempotency()
    {
        $invoiceService = app(InvoiceService::class);

        // إنشاء اشتراك بسعر تعاقدي متفق عليه (2500) أقل من سعر الباقة الحالي (3000)
        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'guardian_id'        => $this->guardian->id,
            'fee_plan_id'        => $this->feePlan->id,
            'academic_year_id'   => $this->academicYear->id,
            'start_date'         => date('Y-m-d'),
            'end_date'           => date('Y-m-d', strtotime('+30 days')),
            'agreed_price'       => 2500.00, // سعر تعاقدي مجمد
            'custom_monthly_fee' => 2500.00,
            'status'             => 'active',
            'payment_status'     => 'unpaid',
        ]);

        // تغيير سعر الباقة في الكتالوج لاحقاً إلى 4000
        $this->feePlan->update(['base_fee' => 4000.00]);

        // إصدار الفاتورة من الاشتراك
        $result = $invoiceService->createFromSubscription($subscription);
        $this->assertTrue($result['status']);
        $invoice = $result['data'];

        // التحقق من أن الفاتورة صدرت بالسعر التعاقدي 2500 وليس سعر الكتالوج الجديد 4000
        $this->assertEquals(2500.00, (float) $invoice->total_amount, 'يجب تجميد السعر التعاقدي للاشتراك');
        $this->assertEquals($subscription->id, $invoice->subscription_id);

        // محاولة إعادة إصدار الفاتورة لنفس الاشتراك (اختبار منع التكرار Idempotency)
        $repeatResult = $invoiceService->createFromSubscription($subscription);
        $this->assertTrue($repeatResult['status']);
        $this->assertTrue($repeatResult['existing'] ?? false, 'يجب عدم إنشاء فاتورة جديدة مكررة وإرجاع الفاتورة القائمة');
        $this->assertEquals($invoice->id, $repeatResult['data']->id);
    }

    /**
     * 8. اختبار مزامنة الحالة المالية للاشتراك مع سداد الفاتورة
     */
    public function test_subscription_payment_status_synchronization()
    {
        $invoiceService = app(InvoiceService::class);
        $paymentService = app(PaymentService::class);

        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'guardian_id'        => $this->guardian->id,
            'fee_plan_id'        => $this->feePlan->id,
            'academic_year_id'   => $this->academicYear->id,
            'start_date'         => date('Y-m-d'),
            'end_date'           => date('Y-m-d', strtotime('+30 days')),
            'agreed_price'       => 1500.00,
            'status'             => 'active',
            'payment_status'     => 'unpaid',
        ]);

        $invResult = $invoiceService->createFromSubscription($subscription);
        $invoice = $invResult['data'];

        // سداد جزئي
        $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 500.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_CASH,
            'allocations'    => [
                ['invoice_id' => $invoice->id, 'allocated_amount' => 500.00],
            ],
        ], $this->adminUser->id);

        $this->assertEquals('partially_paid', $subscription->fresh()->payment_status);

        // سداد باقي الفاتورة بالكامل
        $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 1000.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_CASH,
            'allocations'    => [
                ['invoice_id' => $invoice->id, 'allocated_amount' => 1000.00],
            ],
        ], $this->adminUser->id);

        $this->assertEquals('paid', $subscription->fresh()->payment_status, 'يجب تحديث حالة سداد الاشتراك إلى مدفوع بالكامل');
    }

    /**
     * 9. اختبار عكس واسترداد سند القبض وإعادة الأرصدة إلى الفاتورة والاشتراك
     */
    public function test_payment_reversal_and_balance_restoration()
    {
        $paymentService = app(PaymentService::class);

        $invoice = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 800.00,
            'balance_due'    => 800.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        // سداد الفاتورة بالكامل
        $payResult = $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 800.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_CASH,
            'allocations'    => [
                ['invoice_id' => $invoice->id, 'allocated_amount' => 800.00],
            ],
        ], $this->adminUser->id);

        $payment = $payResult['data'];
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->fresh()->status);

        // تنفيذ عملية العكس والاسترداد
        $revResult = $paymentService->reversePayment($payment, 'خطأ في التحصيل بطلب من ولي الأمر', $this->adminUser->id);
        $this->assertTrue($revResult['status']);

        // التحقق من حالة السند
        $this->assertEquals(Payment::STATUS_REFUNDED, $payment->fresh()->status);

        // التحقق من استعادة رصيد وحالة الفاتورة
        $invoice->refresh();
        $this->assertEquals(0.00, (float) $invoice->paid_amount);
        $this->assertEquals(800.00, (float) $invoice->balance_due);
        $this->assertEquals(Invoice::STATUS_UNPAID, $invoice->status, 'يجب إعادة حالة الفاتورة إلى غير مسددة');

        // محاولة عكس نفس السند مرة ثانية
        $revAgain = $paymentService->reversePayment($payment, 'محاولة مكررة', $this->adminUser->id);
        $this->assertFalse($revAgain['status'], 'يجب منع تطبيق العكس مرتين لنفس السند');
    }

    /**
     * 10. اختبار قواعد إلغاء الفاتورة: السماح للفواتير غير المسددة ورفض الفواتير المسددة
     */
    public function test_invoice_cancellation_rules()
    {
        $invoiceService = app(InvoiceService::class);

        // فاتورة غير مسددة
        $invUnpaid = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 500.00,
            'balance_due'    => 500.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        $cancelResult = $invoiceService->cancelInvoice($invUnpaid, 'تم إلغاء طلب التسجيل');
        $this->assertTrue($cancelResult['status']);
        $this->assertEquals(Invoice::STATUS_CANCELLED, $invUnpaid->fresh()->status);
        $this->assertFalse($invUnpaid->fresh()->canAcceptPayment(), 'لا يمكن سداد فاتورة ملغاة');

        // فاتورة مسددة جزئياً
        $invPaid = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 500.00,
            'balance_due'    => 200.00,
            'paid_amount'    => 300.00,
            'status'         => Invoice::STATUS_PARTIALLY_PAID,
        ]);

        $cancelPaidResult = $invoiceService->cancelInvoice($invPaid, 'محاولة إلغاء غير مصرح بها');
        $this->assertFalse($cancelPaidResult['status'], 'يجب منع إلغاء فاتورة مسددة جزئياً أو كلياً');
    }

    /**
     * 11. اختبار حماية الصلاحيات والوصول للمسارات المالية
     */
    public function test_authorization_and_permission_enforcement()
    {
        // 1. مستخدم غير مسجل الدخول
        $guestResponse = $this->get(route('system.invoice.index'));
        $guestResponse->assertRedirect('/system/login');

        // 2. مستخدم مسجل الدخول ولكن بدون صلاحيات مالية
        $unauthorizedGroup = PermissionGroup::create([
            'name'          => 'No Finance Group',
            'is_supervisor' => 0,
            'system'        => 'normal',
        ]);

        $unauthorizedUser = User::create([
            'name'                 => 'Unauthorized ' . uniqid(),
            'email'                => 'unauth_' . uniqid() . '@example.com',
            'mobile'               => '9665' . rand(10000000, 99999999),
            'password'             => bcrypt('password123'),
            'status'               => 1,
            'permission_group_id'  => $unauthorizedGroup->id,
            'force_reset_password' => 0,
        ]);

        $this->actingAs($unauthorizedUser, 'user');
        $forbiddenResponse = $this->get(route('system.invoice.index'));
        $forbiddenResponse->assertStatus(401);
    }

    /**
     * 12. اختبار استجابة شاشات الطباعة الرسمية للفواتير وسندات القبض
     */
    public function test_printable_invoice_and_receipt_endpoints()
    {
        $this->actingAs($this->adminUser, 'user');

        $invoice = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 500.00,
            'balance_due'    => 500.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        InvoiceItem::create([
            'invoice_id'     => $invoice->id,
            'item_type'      => 'plan_fee',
            'description_ar' => 'بند تجريبي للطباعة',
            'quantity'       => 1.0,
            'unit_price'     => 500.00,
            'total_amount'   => 500.00,
        ]);

        $payment = Payment::create([
            'payment_number'     => Payment::generateUniquePaymentNumber(),
            'guardian_id'        => $this->guardian->id,
            'payment_date'       => date('Y-m-d'),
            'amount'             => 500.00,
            'payment_method'     => Payment::METHOD_CASH,
            'status'             => Payment::STATUS_COMPLETED,
            'received_by_user_id'=> $this->adminUser->id,
        ]);

        // طباعة الفاتورة
        $invPrintRes = $this->get(route('system.invoice.print', $invoice->id));
        $invPrintRes->assertStatus(200)
                    ->assertSee($invoice->invoice_number);

        // طباعة إيصال السند
        $payReceiptRes = $this->get(route('system.payment.receipt', $payment->id));
        $payReceiptRes->assertStatus(200)
                     ->assertSee($payment->payment_number);

        // لوحة التقارير المالية
        $reportsRes = $this->get(route('system.finance.reports'));
        $reportsRes->assertStatus(200)
                   ->assertSee('التقارير والمؤشرات المالية');
    }

    /**
     * 13. منع تخصيص سند ولي أمر لفاتورة تخص ولي أمر آخر
     */
    public function test_payment_cannot_be_allocated_to_another_guardians_invoice()
    {
        $otherGuardian = Guardian::create([
            'first_name_ar'        => 'خالد',
            'last_name_ar'         => 'العتيبي',
            'national_id_or_iqama' => '10' . rand(10000000, 99999999),
            'phone_primary'        => '05' . rand(10000000, 99999999),
            'status'               => 'active',
        ]);

        $foreignInvoice = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $otherGuardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 500.00,
            'balance_due'    => 500.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        $paymentsBefore = Payment::count();

        $result = app(PaymentService::class)->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 500.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_CASH,
            'allocations'    => [
                ['invoice_id' => $foreignInvoice->id, 'allocated_amount' => 500.00],
            ],
        ], $this->adminUser->id);

        $this->assertFalse($result['status']);
        $this->assertEquals($paymentsBefore, Payment::count(), 'يجب التراجع عن إنشاء السند بالكامل');

        $foreignInvoice->refresh();
        $this->assertEquals(0.00, (float) $foreignInvoice->paid_amount);
        $this->assertEquals(Invoice::STATUS_UNPAID, $foreignInvoice->status);
    }

    /**
     * 14. منع عكس السند مرتين حتى لو كانت النسخة المحمّلة في الذاكرة قديمة (طلبان متزامنان)
     */
    public function test_payment_reversal_uses_fresh_locked_state()
    {
        $paymentService = app(PaymentService::class);

        $invoice = Invoice::create([
            'invoice_number' => Invoice::generateUniqueInvoiceNumber(),
            'child_id'       => $this->child->id,
            'guardian_id'    => $this->guardian->id,
            'issue_date'     => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+7 days')),
            'total_amount'   => 1000.00,
            'balance_due'    => 1000.00,
            'paid_amount'    => 0.00,
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        $payResult = $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'amount'         => 600.00,
            'payment_date'   => date('Y-m-d'),
            'payment_method' => Payment::METHOD_CASH,
            'allocations'    => [
                ['invoice_id' => $invoice->id, 'allocated_amount' => 600.00],
            ],
        ], $this->adminUser->id);
        $this->assertTrue($payResult['status']);

        // نسختان منفصلتان من نفس السند كما يحدث مع طلبين متزامنين
        $requestA = Payment::find($payResult['data']->id);
        $requestB = Payment::find($payResult['data']->id);

        $this->assertTrue($paymentService->reversePayment($requestA, 'طلب أول', $this->adminUser->id)['status']);
        $this->assertFalse($paymentService->reversePayment($requestB, 'طلب ثانٍ', $this->adminUser->id)['status']);

        $invoice->refresh();
        $this->assertEquals(0.00, (float) $invoice->paid_amount, 'يجب ألا يُخصم مبلغ السند من الفاتورة مرتين');
        $this->assertEquals(1000.00, (float) $invoice->balance_due);
    }
}
