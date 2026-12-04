<?php

namespace App\Modules\System\Center;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Child;
use App\Models\GradeLevel;
use App\Models\GroupEnrollment;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\Teacher;
use App\Modules\System\SystemController;
use App\Services\Center\GroupEnrollmentService;
use App\Support\History;
use Illuminate\Http\Request;

/**
 * المجموعات: صف + مادة + مدرس + فرع + قاعة + سعة + أسعار (شهر / نصف شهر / حصة)
 */
class GroupController extends SystemController
{
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = 'المجموعات';
        $this->lookups();
        $this->viewData['groups'] = StudyGroup::with(['gradeLevel', 'subject', 'teacher', 'branch', 'room'])
            ->withCount('activeEnrollments')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . trim($request->q) . '%';
                $q->where(fn ($w) => $w->where('name_ar', 'like', $term)
                    ->orWhere('name_en', 'like', $term)
                    ->orWhere('code', 'like', $term));
            })
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->filled('grade_level_id'), fn ($q) => $q->where('grade_level_id', $request->grade_level_id))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->teacher_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status), fn ($q) => $q->where('status', 'active'))
            ->orderBy('grade_level_id')->orderBy('subject_id')->paginate(30)->withQueryString();

        return $this->view('center.groups.index', $this->viewData);
    }

    public function create()
    {
        $this->viewData['pageTitle'] = 'إضافة مجموعة';
        $this->lookups(true);

        return $this->view('center.groups.form', $this->viewData);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['code'] = StudyGroup::generateUniqueCode();
        $data['academic_year_id'] = $data['academic_year_id'] ?? optional(AcademicYear::current())->id ?? AcademicYear::orderByDesc('id')->value('id');
        if (!$data['academic_year_id']) {
            return back()->withErrors(['academic_year_id' => 'لا يوجد عام دراسي. أضف عاماً دراسياً أولاً.'])->withInput();
        }

        $group = StudyGroup::create($data);
        History::log($group, 'تم إنشاء المجموعة');
        if ($group->teacher) {
            History::log($group->teacher, 'أُسندت إليه مجموعة ' . $group->name_ar, ['group_id' => $group->id]);
        }
        flash_msg('success', 'تم إنشاء المجموعة.');

        return redirect()->route('system.center.groups.show', $group->id);
    }

    public function show($id)
    {
        $group = StudyGroup::with(['gradeLevel', 'subject', 'teacher', 'branch', 'room', 'academicYear', 'schedules.room', 'schedules.teacher'])->findOrFail($id);

        $this->viewData['pageTitle'] = $group->name_ar;
        $this->viewData['group'] = $group;
        $this->viewData['schedules'] = $group->schedules;
        $this->viewData['recentSessions'] = $group->sessions()->withCount([
            'attendances as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late']),
            'attendances as absent_count'  => fn ($q) => $q->whereIn('status', ['absent', 'excused']),
        ])->limit(5)->get();
        $this->viewData['days'] = \App\Models\GroupSchedule::DAYS;
        $this->viewData['branchRooms'] = Room::active()->when($group->branch_id, fn ($q) => $q->where('branch_id', $group->branch_id))->orderBy('name')->pluck('name', 'id');
        $this->viewData['active'] = $group->enrollments()->with('student')->where('status', 'active')->orderBy('id')->get();
        $this->viewData['past'] = $group->enrollments()->with('student')->where('status', '!=', 'active')->orderByDesc('end_date')->limit(50)->get();
        $this->viewData['billingTypes'] = GroupEnrollment::BILLING_TYPES;
        $this->viewData['agreement'] = $group->teacher ? $group->teacher->agreementFor($group->id) : null;
        $this->viewData['otherGroups'] = StudyGroup::where('status', 'active')->where('id', '!=', $group->id)
            ->where('grade_level_id', $group->grade_level_id)->orderBy('name_ar')->pluck('name_ar', 'id');
        $this->viewData['candidates'] = Child::query()
            ->when($group->grade_level_id, fn ($q) => $q->where('grade_level_id', $group->grade_level_id))
            ->whereNotIn('id', $this->viewData['active']->pluck('child_id'))
            ->orderBy('first_name_ar')->limit(500)->get()
            ->mapWithKeys(fn ($c) => [$c->id => $c->full_name . ($c->student_phone ? ' - ' . $c->student_phone : '')]);
        $this->viewData['history'] = History::for($group);

        return $this->view('center.groups.show', $this->viewData);
    }

    public function edit($id)
    {
        $this->viewData['pageTitle'] = 'تعديل المجموعة';
        $this->viewData['group'] = StudyGroup::findOrFail($id);
        $this->lookups(true);

        return $this->view('center.groups.form', $this->viewData);
    }

    public function update(Request $request, $id)
    {
        $group = StudyGroup::findOrFail($id);
        $oldTeacher = $group->teacher_id;
        $data = $this->validated($request, $group);
        if ($data['max_capacity'] < $group->activeEnrollments()->count()) {
            return back()->withErrors(['max_capacity' => 'السعة أقل من عدد الطلاب المسجلين حالياً (' . $group->activeEnrollments()->count() . ').'])->withInput();
        }
        $group->update($data);

        if ($oldTeacher !== $group->teacher_id) {
            $group->load('teacher');
            History::log($group, 'تغيّر مدرس المجموعة إلى ' . ($group->teacher->name ?? '—'));
            if ($group->teacher) {
                History::log($group->teacher, 'أُسندت إليه مجموعة ' . $group->name_ar, ['group_id' => $group->id]);
            }
            if ($oldTeacher && ($old = Teacher::find($oldTeacher))) {
                History::log($old, 'لم يعد مدرساً لمجموعة ' . $group->name_ar, ['group_id' => $group->id]);
            }
        }

        flash_msg('success', 'تم تحديث المجموعة.');

        return redirect()->route('system.center.groups.show', $group->id);
    }

    public function enroll(Request $request, $id, GroupEnrollmentService $service)
    {
        $group = StudyGroup::findOrFail($id);
        $data = $request->validate([
            'child_id'     => 'required|exists:children,id',
            'billing_type' => 'required|in:' . implode(',', array_keys(GroupEnrollment::BILLING_TYPES)),
            'start_date'   => 'nullable|date',
        ], [], ['child_id' => 'الطالب', 'billing_type' => 'طريقة الدفع']);

        $service->enroll(Child::findOrFail($data['child_id']), $group, $data['billing_type'], $data['start_date'] ?? null);
        flash_msg('success', 'تم تسجيل الطالب في المجموعة.');

        return redirect()->to($request->input('back', route('system.center.groups.show', $group->id)));
    }

    public function withdraw(Request $request, $enrollmentId, GroupEnrollmentService $service)
    {
        $enrollment = GroupEnrollment::with('group', 'student')->findOrFail($enrollmentId);
        $data = $request->validate(['reason' => 'nullable|string|max:255', 'end_date' => 'nullable|date']);
        $service->withdraw($enrollment, $data['reason'] ?? null, $data['end_date'] ?? null);
        flash_msg('success', 'تم تسجيل انسحاب الطالب.');

        return back();
    }

    public function transfer(Request $request, $enrollmentId, GroupEnrollmentService $service)
    {
        $enrollment = GroupEnrollment::with('group', 'student')->findOrFail($enrollmentId);
        $data = $request->validate([
            'target_group_id' => 'required|exists:study_groups,id',
            'billing_type'    => 'nullable|in:' . implode(',', array_keys(GroupEnrollment::BILLING_TYPES)),
        ], [], ['target_group_id' => 'المجموعة الجديدة']);
        $service->transfer($enrollment, StudyGroup::findOrFail($data['target_group_id']), $data['billing_type'] ?? null);
        flash_msg('success', 'تم نقل الطالب.');

        return back();
    }

    private function lookups(bool $activeOnly = false): void
    {
        $this->viewData['branches'] = Branch::when($activeOnly, fn ($q) => $q->active())->orderBy('id')->pluck('name', 'id');
        $this->viewData['grades'] = GradeLevel::forCenter()->orderBy('id')->pluck('name_ar', 'id');
        $this->viewData['subjects'] = Subject::orderBy('id')->pluck('name_ar', 'id');
        $this->viewData['teachers'] = Teacher::when($activeOnly, fn ($q) => $q->active())->orderBy('name')->pluck('name', 'id');
        $roomsCollection = Room::with('branch')->when($activeOnly, fn ($q) => $q->active())->orderBy('branch_id')->orderBy('name')->get();
        $this->viewData['roomsList'] = $roomsCollection;
        $this->viewData['rooms'] = $roomsCollection
            ->mapWithKeys(fn ($r) => [$r->id => $r->name . ' - ' . $r->branch->name . ' (' . $r->capacity . ')']);
        $this->viewData['statuses'] = StudyGroup::STATUSES;
    }

    private function validated(Request $request, ?StudyGroup $group = null): array
    {
        $data = $request->validate([
            'name_ar'            => 'required|string|max:150',
            'branch_id'          => 'required|exists:branches,id',
            'grade_level_id'     => 'required|exists:grade_levels,id',
            'subject_id'         => 'required|exists:subjects,id',
            'teacher_id'         => 'nullable|exists:teachers,id',
            'room_id'            => 'nullable|exists:rooms,id',
            'max_capacity'       => 'required|integer|min:1|max:1000',
            'sessions_per_month' => 'required|integer|min:1|max:31',
            'monthly_price'      => 'nullable|numeric|min:0',
            'half_month_price'   => 'nullable|numeric|min:0',
            'session_price'      => 'nullable|numeric|min:0',
            'status'             => 'required|in:' . implode(',', array_keys(StudyGroup::STATUSES)),
            'notes'              => 'nullable|string|max:2000',
        ], [], [
            'name_ar' => 'اسم المجموعة', 'branch_id' => 'الفرع', 'grade_level_id' => 'الصف', 'subject_id' => 'المادة',
            'teacher_id' => 'المدرس', 'room_id' => 'القاعة', 'max_capacity' => 'السعة', 'sessions_per_month' => 'عدد الحصص في الشهر',
            'monthly_price' => 'سعر الشهر', 'half_month_price' => 'سعر نصف الشهر', 'session_price' => 'سعر الحصة',
        ]);

        if (empty($data['monthly_price']) && empty($data['half_month_price']) && empty($data['session_price'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['monthly_price' => 'حدد سعراً واحداً على الأقل (شهر أو نصف شهر أو حصة).']);
        }
        if (!empty($data['room_id']) && Room::where('id', $data['room_id'])->value('branch_id') != $data['branch_id']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['room_id' => 'القاعة لا تتبع الفرع المختار.']);
        }
        $data['name_en'] = $group?->name_en ?? $data['name_ar'];

        return $data;
    }
}
