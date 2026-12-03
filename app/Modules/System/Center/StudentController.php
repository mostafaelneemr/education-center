<?php

namespace App\Modules\System\Center;

use App\Models\Branch;
use App\Models\Child;
use App\Models\GradeLevel;
use App\Models\GroupEnrollment;
use App\Models\Guardian;
use App\Models\StudyGroup;
use App\Modules\System\SystemController;
use App\Support\History;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * طلاب السنتر (يُخزنون في جدول children المشترك مع نظام الحضانة)
 */
class StudentController extends SystemController
{
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = 'الطلاب';
        $this->viewData['grades'] = GradeLevel::forCenter()->orderBy('id')->pluck('name_ar', 'id');
        $this->viewData['branches'] = Branch::orderBy('id')->pluck('name', 'id');
        $this->viewData['students'] = Child::with(['gradeLevel', 'branch'])
            ->withCount(['groupEnrollments as active_groups_count' => fn ($q) => $q->where('status', 'active')])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('first_name_ar', 'like', $term)->orWhere('last_name_ar', 'like', $term)
                    ->orWhere('student_code', 'like', $term)->orWhere('student_phone', 'like', $term)
                    ->orWhereHas('guardians', fn ($g) => $g->where('phone_primary', 'like', $term)));
            })
            ->when($request->filled('grade_level_id'), fn ($q) => $q->where('grade_level_id', $request->grade_level_id))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->orderByDesc('id')->paginate(30)->withQueryString();

        return $this->view('center.students.index', $this->viewData);
    }

    public function create()
    {
        $this->viewData['pageTitle'] = 'إضافة طالب';
        $this->formLookups();

        return $this->view('center.students.form', $this->viewData);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $guardianData = $request->validate([
            'guardian_name'  => 'nullable|string|max:100',
            'guardian_phone' => 'nullable|required_with:guardian_name|string|max:30',
            'guardian_relationship' => 'nullable|in:father,mother,brother,sister,grandparent,uncle,aunt,other',
        ], [], ['guardian_name' => 'اسم ولي الأمر', 'guardian_phone' => 'هاتف ولي الأمر']);

        $student = DB::transaction(function () use ($data, $guardianData) {
            $student = Child::create($data + [
                'student_code'   => Child::generateUniqueCode(),
                'status'         => 'registered',
                'admission_date' => now()->toDateString(),
                'nationality'    => \App\Support\CenterProfile::get('nationality'),
            ]);

            if (!empty($guardianData['guardian_phone'])) {
                $rawName = trim((string) ($guardianData['guardian_name'] ?? ''));
                if ($rawName === '') {
                    $gFirst = 'ولي أمر';
                    $gLast = $data['last_name_ar'];
                } elseif (preg_match('/\s+/u', $rawName)) {
                    $parts = preg_split('/\s+/u', $rawName, 2);
                    $gFirst = $parts[0];
                    $gLast = $parts[1];
                } else {
                    $gFirst = $rawName;
                    $gLast = $data['last_name_ar'];
                }

                $guardian = Guardian::firstOrCreate(
                    ['phone_primary' => $guardianData['guardian_phone']],
                    ['first_name_ar' => $gFirst, 'last_name_ar' => $gLast, 'status' => 'active']
                );
                $student->guardians()->syncWithoutDetaching([$guardian->id => [
                    'relationship' => $guardianData['guardian_relationship'] ?? 'father',
                    'is_primary' => true, 'is_financial_sponsor' => true, 'can_pickup' => true,
                ]]);
            }

            History::log($student, 'تم تسجيل الطالب في السنتر');

            return $student;
        });

        flash_msg('success', 'تم إضافة الطالب.');

        return redirect()->route('system.center.students.show', $student->id);
    }

    public function show($id)
    {
        $student = Child::with(['gradeLevel', 'branch', 'guardians', 'groupEnrollments.group.teacher', 'groupEnrollments.group.subject'])->findOrFail($id);

        $this->viewData['pageTitle'] = $student->full_name;
        $this->viewData['student'] = $student;
        $this->viewData['billingTypes'] = GroupEnrollment::BILLING_TYPES;
        $this->viewData['statuses'] = GroupEnrollment::STATUSES;
        $activeIds = $student->groupEnrollments->where('status', 'active')->pluck('study_group_id');
        $this->viewData['availableGroups'] = StudyGroup::with(['subject', 'teacher'])->where('status', 'active')
            ->when($student->grade_level_id, fn ($q) => $q->where('grade_level_id', $student->grade_level_id))
            ->whereNotIn('id', $activeIds)->orderBy('subject_id')->get()
            ->mapWithKeys(fn ($g) => [$g->id => $g->name_ar . ($g->teacher ? ' - ' . $g->teacher->name : '') . ' (' . $g->available_seats . ' مقعد)']);
        $this->viewData['history'] = History::for($student);

        return $this->view('center.students.show', $this->viewData);
    }

    public function edit($id)
    {
        $this->viewData['pageTitle'] = 'تعديل بيانات الطالب';
        $this->viewData['student'] = Child::findOrFail($id);
        $this->formLookups();

        return $this->view('center.students.form', $this->viewData);
    }

    public function update(Request $request, $id)
    {
        $student = Child::findOrFail($id);
        $student->update($this->validated($request));
        flash_msg('success', 'تم تحديث بيانات الطالب.');

        return redirect()->route('system.center.students.show', $student->id);
    }

    private function formLookups(): void
    {
        $this->viewData['grades'] = GradeLevel::forCenter()->orderBy('id')->pluck('name_ar', 'id');
        $this->viewData['branches'] = Branch::active()->orderBy('id')->pluck('name', 'id');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'first_name_ar'  => 'required|string|max:50',
            'last_name_ar'   => 'required|string|max:50',
            'gender'         => 'required|in:male,female',
            'grade_level_id' => 'required|exists:grade_levels,id',
            'branch_id'      => 'nullable|exists:branches,id',
            'student_phone'  => 'nullable|string|max:30',
            'school_name'    => 'nullable|string|max:150',
            'dob'            => 'nullable|date|before_or_equal:today',
            'notes'          => 'nullable|string|max:2000',
        ], [], [
            'first_name_ar' => 'الاسم', 'last_name_ar' => 'اسم العائلة', 'gender' => 'النوع', 'grade_level_id' => 'الصف',
            'student_phone' => 'هاتف الطالب', 'school_name' => 'المدرسة', 'dob' => 'تاريخ الميلاد',
        ]);
    }
}
