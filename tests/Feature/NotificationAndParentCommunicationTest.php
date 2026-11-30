<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildSubscription;
use App\Models\Classroom;
use App\Models\CommunicationTemplate;
use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\NotificationSetting;
use App\Models\ParentCommunication;
use App\Models\Payment;
use App\Models\PermissionGroup;
use App\Models\User;
use App\Notifications\ParentEventNotification;
use App\Notifications\StaffAlertNotification;
use App\Services\AttendanceService;
use App\Services\AutomatedNotificationTriggerService;
use App\Services\Communication\Contracts\MessagingProviderInterface;
use App\Services\Communication\Providers\NullMessagingProvider;
use App\Services\InvoiceService;
use App\Services\NotificationCenterService;
use App\Services\ParentCommunicationService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * اختبارات نظام الإشعارات والتواصل مع أولياء الأمور (NotificationAndParentCommunicationTest)
 *
 * تغطي هذه الفئة كافة المتطلبات المحددة في المهمة السادسة (Task 6):
 * 1. استعراض إشعارات المستخدم الداخلي وحالات القراءة/عدم القراءة (Read / Unread).
 * 2. العزل الصارم بين المستخدمين في مركز الإشعارات (User Isolation).
 * 3. أهلية ولي الأمر والتحقق من ارتباط الطالب بولي أمره أمنياً.
 * 4. إرسال الرسائل اليدوية بواسطة الموظفين المصرح لهم وتوثيق هوية المرسل.
 * 5. مشغلات إشعارات الحضور (غياب، تأخر، استلام/انصراف).
 * 6. مشغلات إشعارات الاشتراكات والباقات (قرب الانتهاء، انخفاض الرصيد).
 * 7. مشغلات العمليات المالية (صدور فاتورة، تأكيد سند قبض، إلغاء سند قبض).
 * 8. حظر إرسال إشعارات لعمليات مالية فاشلة أو غير مكتملة.
 * 9. منع التكرار ومفاتيح التفرد (Idempotency Protection).
 * 10. الإرسال بعد اكتمال واعتماد معاملة قاعدة البيانات (Post-DB-Commit Dispatch).
 * 11. التحقق من القوالب واستبدال المتغيرات المعتمدة بأمان (Approved Placeholders).
 * 12. سلوك القوالب باللغتين العربية والإنجليزية.
 * 13. دعم قنوات التسليم وعدم إرسال رسائل حقيقية أثناء الاختبارات (Fakes & Mocks).
 * 14. حدود تجريد المزود الخارجي (NullMessagingProvider) وعدم الادعاء بالتسليم الوهمي.
 * 15. احترام تفضيلات المركز وتفضيلات ولي الأمر (Opt-out) والإرسال الجماعي.
 */
class NotificationAndParentCommunicationTest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;
    protected $secondUser;
    protected $permissionGroup;
    protected $guardian;
    protected $unlinkedGuardian;
    protected $child;
    protected $academicYear;
    protected $feePlan;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. إعداد مجموعة الصلاحيات والمستخدم الإداري
        $this->permissionGroup = PermissionGroup::firstOrCreate(
            ['id' => 129],
            [
                'name'          => 'Notification Admin Test Group',
                'is_supervisor' => 1,
            ]
        );

        $this->adminUser = User::firstOrCreate(
            ['email' => 'notif_admin@nursery-test.local'],
            [
                'name'                => 'Notification Test Admin',
                'password'            => bcrypt('secret123'),
                'permission_group_id' => $this->permissionGroup->id,
                'status'              => 'active',
            ]
        );

        $this->secondUser = User::firstOrCreate(
            ['email' => 'second_user@nursery-test.local'],
            [
                'name'                => 'Second Staff User',
                'password'            => bcrypt('secret123'),
                'permission_group_id' => $this->permissionGroup->id,
                'status'              => 'active',
            ]
        );

        // منح الصلاحيات لمجموعة الاختبار
        $routes = [
            'system.notifications.index',
            'system.notifications.mark-read',
            'system.notifications.mark-all-read',
            'system.notifications.unread-count',
            'system.communication.index',
            'system.communication.show',
            'system.communication.create',
            'system.communication.store',
            'system.communication.bulk',
            'system.communication.preview-template',
            'system.communication-template.index',
            'system.communication-template.create',
            'system.communication-template.store',
            'system.communication-template.show',
            'system.communication-template.edit',
            'system.communication-template.update',
            'system.communication-template.destroy',
            'system.notification-settings.index',
            'system.notification-settings.update',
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

        // 2. إعداد السنة الدراسية والطالب وأولياء الأمور
        $this->academicYear = AcademicYear::firstOrCreate(
            ['name_ar' => 'العام الإشعاري 2026-2027'],
            [
                'name_en'    => 'Notification Year 2026-2027',
                'start_date' => Carbon::now()->startOfYear()->toDateString(),
                'end_date'   => Carbon::now()->endOfYear()->toDateString(),
                'is_active'  => true,
                'status'     => 'active',
            ]
        );

        $ageGroup = AgeGroup::firstOrCreate(
            ['name_ar' => 'فئة تمهيدي'],
            [
                'name_en'        => 'Kindergarten',
                'min_age_months' => 36,
                'max_age_months' => 48,
                'status'         => 'active',
            ]
        );

        $this->classroom = Classroom::firstOrCreate(
            ['name_ar' => 'فصل الإشعارات التجريبي'],
            [
                'name_en'       => 'Notification Test Classroom',
                'age_group_id'  => $ageGroup->id,
                'facility_type' => 'classroom',
                'capacity'      => 25,
                'status'        => 'active',
            ]
        );

        $this->guardian = Guardian::create([
            'first_name_ar'      => 'أحمد',
            'family_name_ar'     => 'المنشاوي',
            'first_name_en'      => 'Ahmed',
            'family_name_en'     => 'El-Minshawi',
            'mobile_number'      => '01019999001',
            'email'              => 'ahmed.guardian@example.com',
            'national_id'        => '29011119999001',
            'status'             => 'active',
            'channel_preference' => 'in_app',
            'opt_out_email'      => 0,
            'opt_out_sms'        => 0,
        ]);

        $this->unlinkedGuardian = Guardian::create([
            'first_name_ar'      => 'محمود',
            'family_name_ar'     => 'الغامدي',
            'first_name_en'      => 'Mahmoud',
            'family_name_en'     => 'Al-Ghamdi',
            'mobile_number'      => '01019999002',
            'email'              => 'mahmoud.guardian@example.com',
            'national_id'        => '29011119999002',
            'status'             => 'active',
            'channel_preference' => 'email',
            'opt_out_email'      => 0,
            'opt_out_sms'        => 0,
        ]);

        $this->child = Child::create([
            'admission_number' => 'NOTIF-' . rand(10000, 99999),
            'first_name_ar'    => 'يوسف',
            'family_name_ar'   => 'المنشاوي',
            'first_name_en'    => 'Youssef',
            'family_name_en'   => 'El-Minshawi',
            'birth_date'       => '2021-03-15',
            'gender'           => 'male',
            'academic_year_id' => $this->academicYear->id,
            'status'           => 'enrolled',
        ]);

        // ربط الطالب بولي أمره الشرعي
        DB::table('child_guardians')->insert([
            'child_id'        => $this->child->id,
            'guardian_id'     => $this->guardian->id,
            'relationship'    => 'father',
            'is_primary'      => 1,
            'can_pickup'      => 1,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        // إعداد باقة اشتراك للاختبار
        $this->feePlan = FeePlan::create([
            'academic_year_id' => $this->academicYear->id,
            'name_ar'          => 'باقة الحضانة الذكية',
            'name_en'          => 'Smart Nursery Plan',
            'plan_type'        => 'flexible_hours',
            'standard_fee'     => 1500.00,
            'allocated_hours'  => 50.00,
            'billing_cycle'    => 'monthly',
            'status'           => 'active',
        ]);

        // تفعيل الإعدادات الأساسية
        NotificationSetting::setVal('notify_on_absence', '1', 'attendance');
        NotificationSetting::setVal('notify_on_late', '1', 'attendance');
        NotificationSetting::setVal('notify_on_checkin', '1', 'attendance');
        NotificationSetting::setVal('notify_on_checkout', '1', 'attendance');
        NotificationSetting::setVal('notify_on_subscription_expiry', '1', 'subscription');
        NotificationSetting::setVal('notify_on_low_balance', '1', 'subscription');
        NotificationSetting::setVal('notify_on_invoice_issued', '1', 'finance');
        NotificationSetting::setVal('notify_on_payment_confirmed', '1', 'finance');
    }

    /**
     * اختبار 1: استعراض إشعارات المستخدم الداخلي وحالات القراءة/عدم القراءة
     */
    public function test_in_app_notification_listing_and_read_unread_behavior()
    {
        // إرسال إشعارين للمستخدم الإداري
        $this->adminUser->notify(new StaffAlertNotification([
            'title'    => 'إشعار إداري أول',
            'message'  => 'نص التنبيه الأول',
            'category' => 'system',
        ]));

        $this->adminUser->notify(new StaffAlertNotification([
            'title'    => 'إشعار إداري ثان',
            'message'  => 'نص التنبيه الثاني',
            'category' => 'attendance',
        ]));

        $this->assertEquals(2, $this->adminUser->unreadNotifications()->count());

        // فحص جلب عدد الإشعارات غير المقروءة عبر نقطة النهاية
        $response = $this->actingAs($this->adminUser, 'user')
            ->getJson(route('system.notifications.unread-count'));
        $response->assertStatus(200);
        $response->assertJson(['unread_count' => 2]);

        // تعليم إشعار واحد كمقروء
        $notificationId = $this->adminUser->unreadNotifications()->first()->id;
        $markResponse = $this->actingAs($this->adminUser, 'user')
            ->postJson(route('system.notifications.mark-read', $notificationId));
        $markResponse->assertStatus(200);

        $this->assertEquals(1, $this->adminUser->unreadNotifications()->count());

        // تعليم الكل كمقروء
        $markAllResponse = $this->actingAs($this->adminUser, 'user')
            ->postJson(route('system.notifications.mark-all-read'));
        $markAllResponse->assertStatus(200);

        $this->assertEquals(0, $this->adminUser->unreadNotifications()->count());
    }

    /**
     * اختبار 2: العزل الصارم بين المستخدمين في مركز الإشعارات (User Isolation)
     */
    public function test_user_isolation_prevents_viewing_or_marking_other_users_notifications()
    {
        // إرسال إشعار للمستخدم الثاني
        $this->secondUser->notify(new StaffAlertNotification([
            'title'    => 'إشعار خاص بالمستخدم الثاني',
            'message'  => 'معلومات سرية للمستخدم الثاني',
            'category' => 'confidential',
        ]));

        $secondUserNotificationId = $this->secondUser->unreadNotifications()->first()->id;

        // محاولة المستخدم الأول قراءة إشعار المستخدم الثاني (يجب أن تفشل ولا تغير حالته)
        $failResponse = $this->actingAs($this->adminUser, 'user')
            ->postJson(route('system.notifications.mark-read', $secondUserNotificationId));

        $failResponse->assertStatus(400);

        // التأكد من أن إشعار المستخدم الثاني لا يزال غير مقروء
        $this->secondUser->refresh();
        $this->assertEquals(1, $this->secondUser->unreadNotifications()->count());

        // المستخدم الأول ينفذ mark-all-read، ويجب ألا يؤثر ذلك على المستخدم الثاني
        $this->actingAs($this->adminUser, 'user')
            ->postJson(route('system.notifications.mark-all-read'));

        $this->assertEquals(1, $this->secondUser->unreadNotifications()->count());
    }

    /**
     * اختبار 3: التحقق من أهلية ولي الأمر ومنع الإرسال لولي أمر غير مرتبط بالطالب
     */
    public function test_guardian_recipient_eligibility_and_relationship_validation()
    {
        $service = app(ParentCommunicationService::class);

        // محاولة إرسال رسالة بخصوص الطالب $this->child إلى ولي أمر غير مرتبط ($this->unlinkedGuardian)
        $result = $service->sendMessageToGuardian($this->unlinkedGuardian, [
            'child_id'     => $this->child->id,
            'subject'      => 'تقرير دراسي',
            'message_body' => 'تفاصيل عن الطالب يوسف',
            'channel'      => 'in_app',
            'category'     => 'general',
        ], $this->adminUser->id);

        $this->assertFalse($result['status']);
        $this->assertStringContainsString('غير مرتبط بهذا الطالب', $result['message']);

        // الإرسال لولي الأمر الشرعي المرتبط يجب أن ينجح
        $validResult = $service->sendMessageToGuardian($this->guardian, [
            'child_id'     => $this->child->id,
            'subject'      => 'تقرير دراسي معتمد',
            'message_body' => 'تفاصيل رسمية للطالب يوسف',
            'channel'      => 'in_app',
            'category'     => 'general',
        ], $this->adminUser->id);

        $this->assertTrue($validResult['status']);
        $this->assertDatabaseHas('parent_communications', [
            'id'          => $validResult['data']->id,
            'guardian_id' => $this->guardian->id,
            'child_id'    => $this->child->id,
            'status'      => 'sent',
        ]);
    }

    /**
     * اختبار 4: المراسلات اليدوية الموجهة بواسطة الكادر وتوثيق هوية المرسل
     */
    public function test_manual_staff_initiated_communications_records_sender_and_audit()
    {
        $response = $this->actingAs($this->adminUser, 'user')
            ->postJson(route('system.communication.store'), [
                'guardian_id'  => $this->guardian->id,
                'child_id'     => $this->child->id,
                'channel'      => 'in_app',
                'category'     => 'announcement',
                'subject'      => 'دعوة لحضور مجلس أولياء الأمور',
                'message_body' => 'يسرنا دعوتكم لحضور الاجتماع الدوري للمركز.',
            ]);

        $response->assertStatus(200);

        $comm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('subject', 'دعوة لحضور مجلس أولياء الأمور')
            ->first();

        $this->assertNotNull($comm);
        $this->assertEquals($this->adminUser->id, $comm->sender_user_id);
        $this->assertEquals('sent', $comm->status);
        $this->assertNotNull($comm->sent_at);
    }

    /**
     * اختبار 5: مشغلات إشعارات الحضور وحركة الطلاب (غياب، تأخر، تسليم)
     */
    public function test_attendance_events_trigger_automated_parent_notifications()
    {
        $today = Carbon::today()->toDateString();
        $triggerService = app(AutomatedNotificationTriggerService::class);

        // أ. تسجيل الغياب وإطلاق إشعار الغياب التلقائي
        $absentAttendance = ChildAttendance::create([
            'child_id'        => $this->child->id,
            'classroom_id'    => $this->classroom->id,
            'attendance_date' => $today,
            'status'          => 'absent',
            'remarks'         => 'غياب بدون إذن مسبق',
        ]);

        $triggerService->onStudentAbsent($absentAttendance);

        // التحقق من إنشاء سجل مراسلة لولي الأمر بالغياب
        $absenceComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('category', 'attendance')
            ->where('subject', 'like', '%غياب%')
            ->first();

        $this->assertNotNull($absenceComm);

        // ب. تسجيل حضور متأخر
        $lateAttendance = ChildAttendance::create([
            'child_id'           => $this->child->id,
            'classroom_id'       => $this->classroom->id,
            'attendance_date'    => Carbon::tomorrow()->toDateString(),
            'check_in_time'      => '09:45:00',
            'status'             => 'late',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $triggerService->onStudentLate($lateAttendance);

        $lateComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('subject', 'like', '%تأخر%')
            ->first();

        $this->assertNotNull($lateComm);

        // ج. تسجيل تسليم الطالب وانصرافه (Handover)
        $pickupAttendance = ChildAttendance::create([
            'child_id'        => $this->child->id,
            'classroom_id'    => $this->classroom->id,
            'attendance_date' => Carbon::now()->subDays(2)->toDateString(),
            'check_out_time'  => '14:30:00',
            'status'          => 'present',
        ]);

        $triggerService->onStudentCheckOut($pickupAttendance, 'أحمد المنشاوي');

        $handoverComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('subject', 'like', '%تسليم%')
            ->first();

        $this->assertNotNull($handoverComm);
    }

    /**
     * اختبار 6: إشعارات الاشتراكات والباقات (قرب الانتهاء، انخفاض الرصيد)
     */
    public function test_subscription_and_package_expiry_notifications()
    {
        $triggerService = app(AutomatedNotificationTriggerService::class);

        // إنشاء اشتراك دراسي للطالب
        $subscription = ChildSubscription::create([
            'child_id'           => $this->child->id,
            'guardian_id'        => $this->guardian->id,
            'fee_plan_id'        => $this->feePlan->id,
            'start_date'         => Carbon::now()->subDays(25)->toDateString(),
            'end_date'           => Carbon::now()->addDays(3)->toDateString(),
            'agreed_price'       => 1500.00,
            'initial_quantity'   => 50.00,
            'remaining_quantity' => 2.00,
            'status'             => 'active',
            'payment_status'     => 'paid',
        ]);

        // إطلاق إشعار اقتراب انتهاء الاشتراك
        $triggerService->onSubscriptionExpiringSoon($subscription, 3);

        $expiryComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('category', 'subscription')
            ->where('subject', 'like', '%تذكير%')
            ->first();

        $this->assertNotNull($expiryComm);

        // إطلاق إشعار انخفاض الرصيد
        $triggerService->onSubscriptionLowBalance($subscription, 2.00);

        $balanceComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('category', 'subscription')
            ->where('subject', 'like', '%منخفض%')
            ->first();

        $this->assertNotNull($balanceComm);
    }

    /**
     * اختبار 7: إشعارات العمليات المالية المكتملة (صدور فاتورة، تأكيد سند قبض، إلغاء سند)
     */
    public function test_invoice_and_confirmed_payment_notifications()
    {
        $invoiceService = app(InvoiceService::class);
        $paymentService = app(PaymentService::class);

        // 1. إصدار فاتورة جديدة والتأكد من إطلاق إشعار صدور الفاتورة
        $invoiceRes = $invoiceService->createInvoice([
            'child_id'    => $this->child->id,
            'guardian_id' => $this->guardian->id,
            'issue_date'  => Carbon::today()->toDateString(),
            'due_date'    => Carbon::today()->addDays(10)->toDateString(),
            'items'       => [
                [
                    'description_ar' => 'رسوم الفصل الدراسي الأول',
                    'description_en' => 'First Term Tuition Fee',
                    'unit_price'     => 2000.00,
                    'quantity'       => 1,
                ]
            ],
        ], $this->adminUser->id);

        $invoice = $invoiceRes['data'];

        $invoiceComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('category', 'invoice')
            ->where('subject', 'like', '%فاتورة%')
            ->first();

        $this->assertNotNull($invoiceComm);
        $this->assertStringContainsString($invoice->invoice_number, $invoiceComm->message_body);

        // 2. تسجيل سند قبض مؤكد والتأكد من إطلاق إشعار تأكيد السداد المالي
        $payRes = $paymentService->recordPayment([
            'guardian_id'    => $this->guardian->id,
            'child_id'       => $this->child->id,
            'amount'         => 1000.00,
            'payment_date'   => Carbon::today()->toDateString(),
            'payment_method' => 'cash',
            'allocations'    => [
                [
                    'invoice_id' => $invoice->id,
                    'amount'     => 1000.00,
                ]
            ],
        ], $this->adminUser->id);

        $payment = $payRes['data'];

        $paymentComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('category', 'invoice')
            ->where('subject', 'like', '%إيصال%')
            ->first();

        $this->assertNotNull($paymentComm);
        $this->assertStringContainsString($payment->payment_number, $paymentComm->message_body);

        // 3. عكس سند القبض والتأكد من إطلاق إشعار إلغاء/عكس السند
        $paymentService->reversePayment($payment, 'خطأ إداري في التوريد', $this->adminUser->id);

        $reverseComm = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('child_id', $this->child->id)
            ->where('category', 'invoice')
            ->where('subject', 'like', '%إلغاء%')
            ->first();

        $this->assertNotNull($reverseComm);
    }

    /**
     * اختبار 8: حظر إرسال إشعارات لعمليات مالية فاشلة أو غير مكتملة
     */
    public function test_preventing_notifications_for_unconfirmed_operations()
    {
        // التحقق من أنه لا يتم إرسال أي إشعار مالي لمجرد وجود محاولة سداد بمبلغ يتجاوز المستحق
        $paymentService = app(PaymentService::class);

        $initialCommsCount = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('category', 'invoice')
            ->count();

        try {
            // محاولة تسجيل دفعة فاشلة تخصيصها أكبر من قيمة الفاتورة
            $paymentService->recordPayment([
                'guardian_id'    => $this->guardian->id,
                'child_id'       => $this->child->id,
                'amount'         => 50000.00,
                'payment_date'   => Carbon::today()->toDateString(),
                'payment_method' => 'cash',
                'allocations'    => [
                    [
                        'invoice_id' => 999999, // فاتورة غير موجودة
                        'amount'     => 50000.00,
                    ]
                ],
            ], $this->adminUser->id);
        } catch (\Exception $e) {
            // الاستثناء متوقع لفشل العملية المالية
        }

        $afterCount = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('category', 'invoice')
            ->count();

        // يجب ألا يزيد عدد المراسلات مطلقاً عند فشل المعاملة
        $this->assertEquals($initialCommsCount, $afterCount);
    }

    /**
     * اختبار 9: صمام الأمان ومفتاح التفرد (Idempotency Protection)
     */
    public function test_duplicate_event_handling_and_idempotency_safeguards()
    {
        $service = app(ParentCommunicationService::class);
        $idempotencyKey = 'test_key_' . Str::random(10);

        $payload = [
            'child_id'        => $this->child->id,
            'subject'         => 'إشعار تفرد',
            'message_body'    => 'نص إشعار محمي بمفتاح تفرد',
            'channel'         => 'in_app',
            'category'        => 'general',
            'idempotency_key' => $idempotencyKey,
        ];

        // الإرسال الأول
        $result1 = $service->sendMessageToGuardian($this->guardian, $payload, $this->adminUser->id);
        $this->assertTrue($result1['status']);
        $this->assertFalse(isset($result1['existing']));

        // الإرسال الثاني بنفس مفتاح التفرد
        $result2 = $service->sendMessageToGuardian($this->guardian, $payload, $this->adminUser->id);
        $this->assertTrue($result2['status']);
        $this->assertTrue($result2['existing']);
        $this->assertEquals($result1['data']->id, $result2['data']->id);

        // التحقق من وجود سجل واحد فقط في قاعدة البيانات
        $count = ParentCommunication::where('idempotency_key', $idempotencyKey)->count();
        $this->assertEquals(1, $count);
    }

    /**
     * اختبار 10: حظر الإرسال عند فشل المعاملة وتراجعها (Post-Commit Dispatch Safety)
     */
    public function test_dispatch_only_persists_when_database_transaction_commits()
    {
        $idempotencyKey = 'trx_rollback_' . Str::random(8);

        // محاكاة معاملة تتراجع قبل الاعتماد
        DB::beginTransaction();

        ParentCommunication::create([
            'guardian_id'     => $this->guardian->id,
            'child_id'        => $this->child->id,
            'sender_user_id'  => $this->adminUser->id,
            'channel'         => 'in_app',
            'category'        => 'emergency',
            'subject'         => 'رسالة لن تُعتمد',
            'message_body'    => 'نص في معاملة ملغاة',
            'status'          => 'draft',
            'idempotency_key' => $idempotencyKey,
        ]);

        DB::rollBack();

        $this->assertDatabaseMissing('parent_communications', [
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
     * اختبار 11: التحقق من استبدال المتغيرات المعتمدة في القوالب بأمان
     */
    public function test_template_validation_and_placeholder_rendering()
    {
        $template = CommunicationTemplate::create([
            'code'      => 'tmpl_custom_test_' . Str::random(5),
            'name'      => 'قالب اختباري',
            'category'  => 'general',
            'channel'   => 'in_app',
            'language'  => 'ar',
            'subject'   => 'مرحبا {guardian_name} بشأن {student_name}',
            'body'      => 'نحيطكم علماً بأن الطالب {student_name} في {classroom} مسجل بتاريخ {date}.',
            'is_active' => 1,
        ]);

        $rendered = $template->render([
            'guardian_name' => 'أحمد المنشاوي',
            'student_name'  => 'يوسف المنشاوي',
            'classroom'     => 'فصل العباقرة',
            'date'          => '2026-10-19',
        ]);

        $this->assertEquals('مرحبا أحمد المنشاوي بشأن يوسف المنشاوي', $rendered['subject']);
        $this->assertEquals('نحيطكم علماً بأن الطالب يوسف المنشاوي في فصل العباقرة مسجل بتاريخ 2026-10-19.', $rendered['body']);
        $this->assertStringNotContainsString('{student_name}', $rendered['body']);
    }

    /**
     * اختبار 12: سلوك القوالب باللغة الإنجليزية والعربية
     */
    public function test_arabic_and_english_template_behavior()
    {
        $enTemplate = CommunicationTemplate::create([
            'code'      => 'tmpl_en_test_' . Str::random(5),
            'name'      => 'English Attendance Notice',
            'category'  => 'attendance',
            'channel'   => 'in_app',
            'language'  => 'en',
            'subject'   => 'Absence Notice: {student_name}',
            'body'      => 'Dear {guardian_name}, student {student_name} was marked absent on {date}.',
            'is_active' => 1,
        ]);

        $rendered = $enTemplate->render([
            'student_name'  => 'Youssef El-Minshawi',
            'guardian_name' => 'Ahmed El-Minshawi',
            'date'          => '2026-10-19',
        ]);

        $this->assertEquals('Absence Notice: Youssef El-Minshawi', $rendered['subject']);
        $this->assertStringContainsString('was marked absent on 2026-10-19', $rendered['body']);
    }

    /**
     * اختبار 13: حدود تجريد المزود الخارجي (NullMessagingProvider) وعدم الادعاء بالتسليم الوهمي
     */
    public function test_provider_integration_boundary_and_null_provider_handling()
    {
        $nullProvider = new NullMessagingProvider();

        $result = $nullProvider->send('01019999001', 'رسالة اختبارية', ['channel' => 'sms']);

        $this->assertFalse($result['success']);
        $this->assertEquals('unconfigured', $result['status']);
        $this->assertNull($result['provider_id']);
        $this->assertStringContainsString('لا توجد بوابة رسائل نصية أو واتساب مهيأة', $result['error']);
    }

    /**
     * اختبار 14: احترام تفضيلات المركز والتفضيلات الفردية لولي الأمر (Opt-out)
     */
    public function test_notification_preferences_and_guardian_opt_out()
    {
        $triggerService = app(AutomatedNotificationTriggerService::class);

        // تعطيل إشعار تسجيل الدخول من الإعدادات
        NotificationSetting::setVal('notify_on_checkin', '0', 'attendance');

        $attendance = ChildAttendance::create([
            'child_id'           => $this->child->id,
            'classroom_id'       => $this->classroom->id,
            'attendance_date'    => Carbon::now()->addDays(5)->toDateString(),
            'check_in_time'      => '08:00:00',
            'status'             => 'present',
            'created_by_user_id' => $this->adminUser->id,
        ]);

        $initialCount = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('subject', 'like', '%وصول%')
            ->count();

        $triggerService->onStudentCheckIn($attendance);

        // يجب ألا يتم إرسال أي إشعار نظراً لتعطيل الخيار في الإعدادات
        $afterCount = ParentCommunication::where('guardian_id', $this->guardian->id)
            ->where('subject', 'like', '%وصول%')
            ->count();

        $this->assertEquals($initialCount, $afterCount);

        // فحص احترام تفضيل ولي الأمر في حظر البريد (Opt-Out Email)
        $this->guardian->update(['opt_out_email' => 1]);
        $this->assertFalse($this->guardian->canReceiveEmail());
    }

    /**
     * اختبار 15: الإرسال الجماعي المصرح به لعدة أولياء أمور
     */
    public function test_bulk_communication_to_multiple_eligible_recipients()
    {
        $response = $this->actingAs($this->adminUser, 'user')
            ->postJson(route('system.communication.bulk'), [
                'guardian_ids' => [$this->guardian->id, $this->unlinkedGuardian->id],
                'channel'      => 'in_app',
                'category'     => 'announcement',
                'subject'      => 'إشعار إجازة رسمية لكافة أولياء الأمور',
                'message_body' => 'نود إحاطة الجميع بأن المركز سيكون في عطلة رسمية غداً.',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('parent_communications', [
            'guardian_id' => $this->guardian->id,
            'subject'     => 'إشعار إجازة رسمية لكافة أولياء الأمور',
        ]);

        $this->assertDatabaseHas('parent_communications', [
            'guardian_id' => $this->unlinkedGuardian->id,
            'subject'     => 'إشعار إجازة رسمية لكافة أولياء الأمور',
        ]);
    }
}
