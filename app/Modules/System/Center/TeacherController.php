<?php

namespace App\Modules\System\Center;

use App\Models\StudyGroup;
use App\Models\Teacher;
use App\Models\TeacherAgreement;
use App\Modules\System\SystemController;
use App\Services\Center\TeacherAgreementService;
use App\Support\History;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherController extends SystemController
{
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = 'المدرسون';
        $this->viewData['teachers'] = Teacher::withCount(['groups' => fn ($q) => $q->where('status', 'active')])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%' . $request->q . '%')
                ->orWhere('phone', 'like', '%' . $request->q . '%')->orWhere('specialization', 'like', '%' . $request->q . '%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('name')->paginate(25)->withQueryString();

        return $this->view('center.teachers.index', $this->viewData);
    }

    public function create()
    {
        $this->viewData['pageTitle'] = 'إضافة مدرس';
        $this->viewData['agreementTypes'] = TeacherAgreement::TYPES;

        return $this->view('center.teachers.form', $this->viewData);
    }

    public function store(Request $request, TeacherAgreementService $agreements)
    {
        $teacher = Teacher::create($this->validated($request));
        History::log($teacher, 'تم إضافة المدرس');

        if ($request->filled('agreement_type')) {
            $agreements->create($teacher, $this->validatedAgreement($request, 'agreement_'));
        }

        flash_msg('success', 'تم إضافة المدرس.');

        return redirect()->route('system.center.teachers.show', $teacher->id);
    }

    public function show($id)
    {
        $teacher = Teacher::with(['agreements.group', 'groups' => fn ($q) => $q->with(['gradeLevel', 'subject', 'branch', 'room'])->withCount('activeEnrollments')])->findOrFail($id);

        $this->viewData['pageTitle'] = $teacher->name;
        $this->viewData['teacher'] = $teacher;
        $this->viewData['currentAgreement'] = $teacher->agreementFor();
        $this->viewData['agreementTypes'] = TeacherAgreement::TYPES;
        $this->viewData['teacherGroups'] = $teacher->groups->pluck('name_ar', 'id');
        $this->viewData['history'] = History::for($teacher);

        return $this->view('center.teachers.show', $this->viewData);
    }

    public function edit($id)
    {
        $this->viewData['pageTitle'] = 'تعديل بيانات المدرس';
        $this->viewData['teacher'] = Teacher::findOrFail($id);

        return $this->view('center.teachers.form', $this->viewData);
    }

    public function update(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);
        $teacher->update($this->validated($request, $teacher));
        flash_msg('success', 'تم تحديث بيانات المدرس.');

        return redirect()->route('system.center.teachers.show', $teacher->id);
    }

    public function storeAgreement(Request $request, $id, TeacherAgreementService $agreements)
    {
        $teacher = Teacher::findOrFail($id);
        $data = $this->validatedAgreement($request);
        if (!empty($data['study_group_id']) && !StudyGroup::where('id', $data['study_group_id'])->where('teacher_id', $teacher->id)->exists()) {
            return back()->withErrors(['study_group_id' => 'المجموعة لا تخص هذا المدرس.'])->withInput();
        }

        $agreements->create($teacher, $data);
        flash_msg('success', 'تم حفظ الاتفاق.');

        return redirect()->route('system.center.teachers.show', $teacher->id);
    }

    private function validated(Request $request, ?Teacher $teacher = null): array
    {
        return $request->validate([
            'name'            => 'required|string|max:150',
            'phone'           => 'required|string|max:30',
            'phone_secondary' => 'nullable|string|max:30',
            'email'           => 'nullable|email|max:150',
            'national_id'     => ['nullable', 'string', 'max:30', Rule::unique('teachers')->whereNull('deleted_at')->ignore($teacher?->id)],
            'specialization'  => 'nullable|string|max:255',
            'status'          => 'required|in:active,inactive',
            'notes'           => 'nullable|string|max:2000',
        ], ['national_id.unique' => 'رقم الهوية مسجل لمدرس آخر.'], [
            'name' => 'الاسم', 'phone' => 'الهاتف', 'email' => 'البريد', 'national_id' => 'رقم الهوية', 'specialization' => 'التخصص',
        ]);
    }

    private function validatedAgreement(Request $request, string $prefix = ''): array
    {
        $data = $request->validate([
            $prefix . 'type'           => 'required|in:' . implode(',', array_keys(TeacherAgreement::TYPES)),
            $prefix . 'rate'           => ['required', 'numeric', 'min:0', $request->input($prefix . 'type') === 'percentage' ? 'max:100' : 'max:9999999'],
            $prefix . 'min_attendance' => 'nullable|integer|min:0|max:1000',
            $prefix . 'effective_from' => 'required|date',
            $prefix . 'study_group_id' => 'nullable|exists:study_groups,id',
            $prefix . 'notes'          => 'nullable|string|max:1000',
        ], [], [
            $prefix . 'type' => 'نوع الاتفاق', $prefix . 'rate' => 'القيمة', $prefix . 'effective_from' => 'تاريخ البداية',
            $prefix . 'min_attendance' => 'الحد الأدنى للحضور',
        ]);

        $clean = [];
        foreach ($data as $k => $v) {
            $clean[substr($k, strlen($prefix))] = $v;
        }

        return $clean;
    }
}
