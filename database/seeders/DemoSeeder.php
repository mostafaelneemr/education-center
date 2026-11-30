<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildSubscription;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\CenterProfile;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات تجريبية لنسخة الديمو التي يجربها العملاء المحتملون.
 *
 * php artisan db:seed --class=DemoSeeder
 *
 * يُنشئ: مستخدم ديمو، عام دراسي، 3 فصول، 3 باقات، أولياء أمور وأطفال،
 * تسجيلات واشتراكات للشهر الحالي، فواتير (مسددة / مسددة جزئياً / غير مسددة)
 * وسجل حضور لآخر أسبوعين حتى اليوم. كل الأسماء والأرقام وهمية.
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        mt_srand(2026); // نفس البيانات في كل إعادة تعيين
        $this->saudi = CenterProfile::isSaudi();
        $this->saveCenterInfo();

        DB::transaction(function () {
            $admin = $this->createDemoUser();
            $year  = $this->createAcademicYear();
            $classrooms = $this->createClassrooms($year);
            $plans = $this->createFeePlans();
            $this->createFamilies($year, $classrooms, $plans, $admin);
        });
    }

    /** هل بيانات الديمو سعودية؟ (حسب دولة المنشأة في الإعدادات أو CENTER_COUNTRY) */
    protected bool $saudi = false;

    protected function saveCenterInfo(): void
    {
        if (CenterProfile::centerName()) {
            return;
        }
        CenterProfile::save(CenterProfile::KEY_NAME, $this->saudi ? 'مركز براعم المستقبل لضيافة الأطفال' : 'حضانة براعم المستقبل');
        CenterProfile::save(CenterProfile::KEY_ADDRESS, $this->saudi ? 'حي الياسمين، الرياض' : 'مدينة نصر، القاهرة');
        CenterProfile::save(CenterProfile::KEY_PHONE, $this->saudi ? '0110000000' : '0220000000');
    }

    protected function createDemoUser(): User
    {
        return User::updateOrCreate(
            ['email' => config('demo.email')],
            [
                'name'                 => 'مدير الديمو',
                'password'             => Hash::make(config('demo.password')),
                'status'               => 1,
                'permission_group_id'  => SuperAdminPermissionSeeder::SUPER_ADMIN_GROUP_ID,
                'default_language'     => 'ar',
                'force_reset_password' => 0,
            ]
        );
    }

    protected function createAcademicYear(): AcademicYear
    {
        $start = Carbon::today()->month >= 9
            ? Carbon::create(Carbon::today()->year, 9, 1)
            : Carbon::create(Carbon::today()->year - 1, 9, 1);
        $end = $start->copy()->addYear()->month(6)->day(30);

        AcademicYear::query()->update(['is_active' => false]);

        return AcademicYear::updateOrCreate(
            ['name_ar' => "العام الدراسي {$start->year}-{$end->year}"],
            [
                'name_en'    => "Academic Year {$start->year}-{$end->year}",
                'start_date' => $start->toDateString(),
                'end_date'   => $end->toDateString(),
                'is_active'  => true,
                'status'     => 'active',
            ]
        );
    }

    protected function createClassrooms(AcademicYear $year): array
    {
        $definitions = [
            ['الفراشات', 'Butterflies', 12, 24, 10],
            ['العصافير', 'Birds',       24, 36, 15],
            ['النجوم',   'Stars',       36, 60, 20],
        ];

        $classrooms = [];
        foreach ($definitions as $i => [$ar, $en, $min, $max, $capacity]) {
            $ageGroup = AgeGroup::updateOrCreate(
                ['name_ar' => "مجموعة {$ar}"],
                ['name_en' => "{$en} Group", 'min_age_months' => $min, 'max_age_months' => $max, 'status' => 'active']
            );

            $classrooms[] = Classroom::updateOrCreate(
                ['name_ar' => "فصل {$ar}"],
                [
                    'name_en'          => "{$en} Class",
                    'room_number'      => 'R-' . (101 + $i),
                    'capacity'         => $capacity,
                    'age_group_id'     => $ageGroup->id,
                    'status'           => 'active',
                ]
            );
        }

        return $classrooms;
    }

    protected function createFeePlans(): array
    {
        $currency = config('demo.currency') ?: CenterProfile::currency();
        $fees = $this->saudi ? [2500, 1600, 1000] : [3000, 1800, 1200];
        $definitions = [
            ['DEMO-FULL', 'دوام كامل',  'Full Day',  'full_time', $fees[0]],
            ['DEMO-HALF', 'نصف دوام',   'Half Day',  'half_day',  $fees[1]],
            ['DEMO-AFTR', 'بعد المدرسة', 'After School', 'after_school', $fees[2]],
        ];

        $plans = [];
        foreach ($definitions as [$code, $ar, $en, $type, $fee]) {
            $plans[] = FeePlan::updateOrCreate(
                ['code' => $code],
                [
                    'name_ar'          => $ar,
                    'name_en'          => $en,
                    'billing_cycle'    => 'monthly',
                    'plan_type'        => $type,
                    'base_fee'         => $fee,
                    'registration_fee' => 500,
                    'currency'         => $currency,
                    'is_active'        => true,
                ]
            );
        }

        return $plans;
    }

    protected function createFamilies(AcademicYear $year, array $classrooms, array $plans, User $admin): void
    {
        $families = $this->saudi ? [
            ['عبدالله', 'العتيبي',  [['سلمان', 'male', 4], ['نورة', 'female', 2]]],
            ['فهد', 'القحطاني',     [['ريم', 'female', 3]]],
            ['سعد', 'الشهري',       [['عبدالرحمن', 'male', 5], ['لمى', 'female', 1]]],
            ['خالد', 'الدوسري',     [['فيصل', 'male', 3]]],
            ['تركي', 'الغامدي',     [['جود', 'female', 4]]],
            ['ناصر', 'الحربي',      [['مشاري', 'male', 2], ['العنود', 'female', 4]]],
            ['ماجد', 'الزهراني',    [['يزيد', 'male', 1]]],
            ['سلطان', 'المطيري',    [['شهد', 'female', 3]]],
        ] : [
            ['أحمد', 'السيد',    [['يوسف', 'male', 4], ['مريم', 'female', 2]]],
            ['محمد', 'عبدالله',  [['ليلى', 'female', 3]]],
            ['خالد', 'إبراهيم',  [['عمر', 'male', 5], ['سارة', 'female', 1]]],
            ['محمود', 'حسن',     [['آدم', 'male', 3]]],
            ['طارق', 'منصور',    [['جنى', 'female', 4]]],
            ['ياسر', 'فؤاد',     [['حمزة', 'male', 2], ['فرح', 'female', 4]]],
            ['كريم', 'سالم',     [['زياد', 'male', 1]]],
            ['هشام', 'رضا',      [['نور', 'female', 3]]],
        ];

        $invoiceService = app(InvoiceService::class);
        $paymentService = app(PaymentService::class);
        $monthStart = Carbon::today()->startOfMonth();

        foreach ($families as $f => [$fatherName, $familyName, $kids]) {
            $guardian = Guardian::updateOrCreate(
                ['national_id_or_iqama' => $this->saudi ? sprintf('10000000%02d', $f + 1) : sprintf('2900101000%04d', $f + 1)],
                [
                    'first_name_ar' => $fatherName,
                    'last_name_ar'  => $familyName,
                    'phone_primary' => $this->saudi ? sprintf('05000000%02d', $f + 1) : sprintf('0100000%04d', $f + 1), // أرقام وهمية
                    'status'        => 'active',
                ]
            );

            foreach ($kids as $k => [$kidName, $gender, $ageYears]) {
                $classroom = $classrooms[$ageYears <= 1 ? 0 : ($ageYears <= 3 ? 1 : 2)];
                $plan = $plans[($f + $k) % count($plans)];

                $child = Child::updateOrCreate(
                    ['student_code' => sprintf('DEMO-%03d', $f * 10 + $k + 1)],
                    [
                        'first_name_ar'  => $kidName,
                        'last_name_ar'   => $familyName,
                        'gender'         => $gender,
                        'dob'            => Carbon::today()->subYears($ageYears)->subMonths(mt_rand(1, 10))->toDateString(),
                        'status'         => 'enrolled',
                        'nationality'    => CenterProfile::get('nationality'),
                        'admission_date' => $year->start_date,
                    ]
                );

                $child->guardians()->syncWithoutDetaching([
                    $guardian->id => [
                        'relationship'         => 'father',
                        'is_primary'           => true,
                        'is_financial_sponsor' => true,
                        'can_pickup'           => true,
                    ],
                ]);

                $enrollment = Enrollment::firstOrCreate(
                    ['child_id' => $child->id, 'academic_year_id' => $year->id],
                    [
                        'classroom_id'    => $classroom->id,
                        'enrollment_date' => $year->start_date,
                        'status'          => 'active',
                    ]
                );

                $subscription = ChildSubscription::firstOrCreate(
                    ['child_id' => $child->id, 'start_date' => $monthStart->toDateString()],
                    [
                        'guardian_id'        => $guardian->id,
                        'fee_plan_id'        => $plan->id,
                        'enrollment_id'      => $enrollment->id,
                        'academic_year_id'   => $year->id,
                        'end_date'           => $monthStart->copy()->endOfMonth()->toDateString(),
                        'agreed_price'       => $plan->base_fee,
                        'status'             => 'active',
                        'payment_status'     => 'unpaid',
                        'created_by_user_id' => $admin->id,
                    ]
                );

                $invoice = $invoiceService->createFromSubscription($subscription, [], $admin->id)['data'] ?? null;

                // تنويع حالات السداد: مسددة / جزئية / غير مسددة
                if ($invoice && (float) $invoice->paid_amount == 0) {
                    $scenario = ($f + $k) % 3;
                    $amount = $scenario === 0 ? (float) $invoice->balance_due
                        : ($scenario === 1 ? round((float) $invoice->balance_due / 2, 2) : 0);

                    if ($amount > 0) {
                        $paymentService->recordPayment([
                            'guardian_id'    => $guardian->id,
                            'amount'         => $amount,
                            'payment_date'   => $monthStart->copy()->addDays(mt_rand(0, 4))->toDateString(),
                            'payment_method' => $scenario === 0 ? Payment::METHOD_CASH : 'bank_transfer',
                            'allocations'    => [
                                ['invoice_id' => $invoice->id, 'allocated_amount' => $amount],
                            ],
                        ], $admin->id);
                    }
                }

                $this->createAttendance($child, $enrollment, $classroom, $admin);
            }
        }
    }

    protected function createAttendance(Child $child, Enrollment $enrollment, Classroom $classroom, User $admin): void
    {
        $day = Carbon::today()->subDays(14);

        while ($day->lte(Carbon::today())) {
            if (!CenterProfile::isWeekend($day)) {
                $roll = mt_rand(1, 100);
                $status = $roll <= 80 ? 'present' : ($roll <= 90 ? 'late' : 'absent');

                ChildAttendance::firstOrCreate(
                    ['child_id' => $child->id, 'attendance_date' => $day->toDateString()],
                    [
                        'classroom_id'         => $classroom->id,
                        'enrollment_id'        => $enrollment->id,
                        'status'               => $status,
                        'check_in_time'        => $status === 'absent' ? null : ($status === 'late' ? '09:' . mt_rand(10, 45) . ':00' : '07:' . mt_rand(30, 59) . ':00'),
                        'check_out_time'       => $status === 'absent' ? null : '1' . mt_rand(3, 5) . ':' . mt_rand(10, 59) . ':00',
                        'check_in_by_user_id'  => $status === 'absent' ? null : $admin->id,
                        'check_out_by_user_id' => $status === 'absent' ? null : $admin->id,
                    ]
                );
            }
            $day->addDay();
        }
    }
}
