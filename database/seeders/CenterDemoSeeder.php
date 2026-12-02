<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Child;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Center\GroupEnrollmentService;
use App\Services\Center\TeacherAgreementService;
use App\Support\CenterProfile;
use App\Support\History;
use Illuminate\Database\Seeder;

/**
 * بيانات تجريبية للسنتر التعليمي: فرعان وقاعات، مدرسون باتفاقات مختلفة،
 * مجموعات للإعدادي والثانوي بأسعار شهر / نصف شهر / حصة، وطلاب مسجلون فيها.
 * كل الأسماء والأرقام وهمية.
 */
class CenterDemoSeeder extends Seeder
{
    public function run(): void
    {
        $saudi = CenterProfile::isSaudi();
        $phone = fn (int $i) => $saudi ? sprintf('05%08d', 10000 + $i) : sprintf('010%08d', 10000 + $i);
        $k = $saudi ? 0.25 : 1; // الأسعار بالريال أقل رقماً

        // الفروع والقاعات
        $main = Branch::orderBy('id')->first() ?? Branch::create(['name' => 'الفرع الرئيسي', 'is_active' => true]);
        $main->update(['address' => $saudi ? 'حي الياسمين، الرياض' : 'مدينة نصر، القاهرة', 'phone' => $phone(1)]);
        $second = Branch::firstOrCreate(['name' => $saudi ? 'فرع النرجس' : 'فرع مصر الجديدة'], ['is_active' => true, 'phone' => $phone(2)]);

        $rooms = [];
        foreach ([[$main, 'قاعة 1', 30], [$main, 'قاعة 2', 25], [$main, 'قاعة 3', 20], [$main, 'قاعة 4', 15], [$second, 'قاعة أ', 25], [$second, 'قاعة ب', 20]] as [$b, $n, $cap]) {
            $rooms[] = Room::firstOrCreate(['branch_id' => $b->id, 'name' => $n], ['capacity' => $cap, 'is_active' => true]);
        }

        // المدرسون واتفاقاتهم (كل الأنواع)
        $agreements = app(TeacherAgreementService::class);
        $from = now()->startOfMonth()->subMonths(2)->toDateString();
        $teacherData = [
            ['أ. أحمد عبد الحميد', 'فيزياء ثانوي', 'per_session', 300 * $k, 0],
            ['أ. محمود سامي', 'كيمياء ثانوي', 'percentage', 60, 0],
            ['أ. هالة فاروق', 'رياضيات إعدادي وثانوي', 'monthly', 6000 * $k, 0],
            ['أ. كريم نبيل', 'لغة إنجليزية', 'per_student', 20 * $k, 5],
            ['أ. منى عادل', 'لغة عربية', 'per_session', 250 * $k, 3],
        ];
        $teachers = [];
        foreach ($teacherData as $i => [$name, $spec, $type, $rate, $min]) {
            $t = Teacher::firstOrCreate(['name' => $name], ['phone' => $phone(100 + $i), 'specialization' => $spec, 'status' => 'active']);
            if (!$t->agreements()->exists()) {
                History::log($t, 'تم إضافة المدرس');
                $agreements->create($t, ['type' => $type, 'rate' => $rate, 'min_attendance' => $min, 'effective_from' => $from]);
            }
            $teachers[] = $t;
        }

        // المجموعات
        $year = AcademicYear::current() ?? AcademicYear::orderByDesc('id')->first();
        $grade = fn (string $code) => GradeLevel::where('code', $code)->value('id');
        $subject = fn (string $code) => Subject::where('code', $code)->value('id');
        $groupsData = [
            ['فيزياء 3 ثانوي - السبت', 'gr_sec_3', 'subj_physics', 0, 0, 25, 450, 250, 130],
            ['فيزياء 3 ثانوي - الأحد', 'gr_sec_3', 'subj_physics', 0, 4, 20, 450, 250, 130],
            ['كيمياء 3 ثانوي', 'gr_sec_3', 'subj_chemistry', 1, 1, 25, 400, 220, null],
            ['رياضيات 2 ثانوي', 'gr_sec_2', 'subj_math', 2, 2, 20, 350, 200, 100],
            ['رياضيات 3 إعدادي', 'gr_prep_3', 'subj_math', 2, 3, 15, 300, null, 90],
            ['إنجليزي 3 إعدادي', 'gr_prep_3', 'subj_english', 3, 5, 20, 280, 150, 80],
            ['عربي 3 ثانوي', 'gr_sec_3', 'subj_arabic', 4, 2, 20, 350, null, 100],
        ];
        $groups = [];
        foreach ($groupsData as [$name, $g, $s, $ti, $ri, $cap, $m, $h, $p]) {
            $groups[] = StudyGroup::firstOrCreate(['name_ar' => $name], [
                'code' => StudyGroup::generateUniqueCode(), 'name_en' => $name, 'branch_id' => $rooms[$ri]->branch_id,
                'academic_year_id' => $year?->id, 'grade_level_id' => $grade($g), 'subject_id' => $subject($s),
                'teacher_id' => $teachers[$ti]->id, 'room_id' => $rooms[$ri]->id, 'max_capacity' => $cap, 'sessions_per_month' => 4,
                'monthly_price' => $m * $k, 'half_month_price' => $h !== null ? $h * $k : null, 'session_price' => $p !== null ? $p * $k : null,
                'status' => 'active',
            ]);
        }

        // الطلاب: ثانوية عامة (3 ثانوي) يأخذون عدة مواد، والباقي مادة أو مادتين
        $first = ['يوسف', 'مريم', 'عمر', 'سلمى', 'آدم', 'نور', 'زياد', 'جنى', 'مازن', 'فرح', 'كريم', 'ملك', 'سيف', 'روان', 'علي', 'هنا', 'حمزة', 'ليلى', 'مالك', 'رنا', 'ياسين', 'تسنيم', 'أنس', 'دينا'];
        $last = ['السيد', 'عبد الله', 'إبراهيم', 'حسن', 'منصور', 'فؤاد', 'سالم', 'رضا'];
        $enroll = app(GroupEnrollmentService::class);
        $billing = ['monthly', 'monthly', 'monthly', 'half_month', 'per_session'];

        foreach ($first as $i => $fn) {
            $gradeCode = $i < 14 ? 'gr_sec_3' : ($i < 19 ? 'gr_prep_3' : 'gr_sec_2');
            $ln = $last[$i % count($last)];
            $student = Child::firstOrCreate(['first_name_ar' => $fn, 'last_name_ar' => $ln], [
                'student_code' => Child::generateUniqueCode(), 'gender' => in_array($fn, ['مريم', 'سلمى', 'نور', 'جنى', 'فرح', 'ملك', 'روان', 'هنا', 'ليلى', 'رنا', 'تسنيم', 'دينا']) ? 'female' : 'male',
                'status' => 'registered', 'admission_date' => now()->subMonths(2)->toDateString(), 'grade_level_id' => $grade($gradeCode),
                'student_phone' => $phone(300 + $i), 'school_name' => 'مدرسة ' . ($i % 2 ? 'النصر' : 'المستقبل'), 'branch_id' => $main->id,
                'nationality' => CenterProfile::get('nationality'),
            ]);
            if ($student->wasRecentlyCreated) {
                History::log($student, 'تم تسجيل الطالب في السنتر');
                $guardian = Guardian::firstOrCreate(['phone_primary' => $phone(500 + intdiv($i, 2))], ['first_name_ar' => 'ولي أمر', 'last_name_ar' => $ln, 'status' => 'active']);
                $student->guardians()->syncWithoutDetaching([$guardian->id => ['relationship' => 'father', 'is_primary' => true, 'is_financial_sponsor' => true, 'can_pickup' => true]]);
            }

            foreach ($groups as $gi => $group) {
                if ($group->grade_level_id !== $student->grade_level_id || $group->activeEnrollments()->where('child_id', $student->id)->exists()) {
                    continue;
                }
                if ($group->subject_id === $subject('subj_physics') && ($i % 2) !== ($gi % 2)) {
                    continue; // كل طالب في مجموعة فيزياء واحدة
                }
                $type = $billing[($i + $gi) % count($billing)];
                if ($group->priceFor($type) === null) {
                    $type = 'monthly';
                }
                if ($group->available_seats > 0) {
                    $enroll->enroll($student, $group, $type, now()->subMonths(1)->startOfMonth());
                }
            }
        }
    }
}
