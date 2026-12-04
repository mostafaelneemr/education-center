<?php

namespace App\Modules\System\Center;

use App\Models\GroupSession;
use App\Models\SessionAttendance;
use App\Models\StudyGroup;
use App\Models\Teacher;
use App\Modules\System\SystemController;
use App\Services\Center\SessionAttendanceService;
use Illuminate\Http\Request;

/**
 * الحصص وتسجيل الحضور والغياب بالحصة للمجموعات
 */
class SessionController extends SystemController
{
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = 'الحصص والحضور';
        $this->viewData['groups'] = StudyGroup::where('status', 'active')->orderBy('name_ar')->pluck('name_ar', 'id');
        $this->viewData['teachers'] = Teacher::orderBy('name')->pluck('name', 'id');
        $this->viewData['statuses'] = GroupSession::STATUSES;

        $this->viewData['sessions'] = GroupSession::with(['group', 'teacher', 'room', 'branch'])
            ->withCount([
                'attendances as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late']),
                'attendances as absent_count'  => fn ($q) => $q->whereIn('status', ['absent', 'excused']),
            ])
            ->when($request->filled('study_group_id'), fn ($q) => $q->where('study_group_id', $request->study_group_id))
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->teacher_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('session_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('session_date', '<=', $request->date_to))
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return $this->view('center.sessions.index', $this->viewData);
    }

    public function store(Request $request, SessionAttendanceService $service)
    {
        $data = $request->validate([
            'study_group_id' => 'required|exists:study_groups,id',
            'session_date'   => 'required|date',
            'start_time'     => 'nullable|date_format:H:i',
            'end_time'       => 'nullable|date_format:H:i',
            'topic'          => 'nullable|string|max:255',
            'notes'          => 'nullable|string|max:2000',
        ], [], [
            'study_group_id' => 'المجموعة',
            'session_date'   => 'تاريخ الحصة',
            'topic'          => 'موضوع الحصة',
        ]);

        $group = StudyGroup::findOrFail($data['study_group_id']);
        $session = $service->openSession($group, $data);
        flash_msg('success', 'تم فتح الحصة بنجاح. يمكنك الآن تسجيل حضور الطلاب.');

        return redirect()->route('system.center.sessions.show', $session->id);
    }

    public function show($id)
    {
        $session = GroupSession::with([
            'group.gradeLevel',
            'group.subject',
            'branch',
            'room',
            'teacher',
            'attendances.student',
        ])->findOrFail($id);

        $activeEnrollments = $session->group
            ? $session->group->enrollments()->with('student.guardians')->where('status', 'active')->orderBy('id')->get()
            : collect();

        $existingMap = $session->attendances->keyBy('child_id');
        $agreement = $session->teacher
            ? $session->teacher->agreementFor($session->study_group_id, $session->session_date)
            : null;

        $this->viewData['pageTitle'] = 'حضور حصة: ' . ($session->group->name_ar ?? '#' . $session->id);
        $this->viewData['session'] = $session;
        $this->viewData['activeEnrollments'] = $activeEnrollments;
        $this->viewData['existingMap'] = $existingMap;
        $this->viewData['attendanceStatuses'] = SessionAttendance::STATUSES;
        $this->viewData['agreement'] = $agreement;

        return $this->view('center.sessions.show', $this->viewData);
    }

    public function saveAttendance(Request $request, $id, SessionAttendanceService $service)
    {
        $session = GroupSession::with('group')->findOrFail($id);
        $data = $request->validate([
            'attendance'          => 'required|array',
            'attendance.*.status' => 'required|in:present,late,absent,excused',
            'attendance.*.notes'  => 'nullable|string|max:255',
            'notify_absent'       => 'nullable|boolean',
            'complete_session'    => 'nullable|boolean',
        ]);

        $res = $service->saveAttendance(
            $session,
            $data['attendance'],
            $request->boolean('notify_absent'),
            $request->boolean('complete_session')
        );

        $msg = sprintf('تم حفظ حضور %d طالب.', $res['saved']);
        if ($request->boolean('complete_session')) {
            $msg .= ' وتم اعتماد الحصة كمكتملة.';
        }
        if ($res['notified'] > 0) {
            $msg .= sprintf(' وتم إرسال %d تنبيه غياب لأولياء الأمور.', $res['notified']);
        }
        flash_msg('success', $msg);

        return redirect()->route('system.center.sessions.show', $session->id);
    }

    public function checkIn(Request $request, $id, SessionAttendanceService $service)
    {
        $session = GroupSession::with('group')->findOrFail($id);
        $data = $request->validate([
            'student_code' => 'required|string|max:50',
        ], [], ['student_code' => 'كود الطالب']);

        $att = $service->checkInByCode($session, $data['student_code']);
        $att->load('student');
        flash_msg('success', 'تم تسجيل حضور الطالب: ' . ($att->student->full_name ?? $data['student_code']));

        return redirect()->route('system.center.sessions.show', $session->id);
    }

    public function updateStatus(Request $request, $id, SessionAttendanceService $service)
    {
        $session = GroupSession::with('group')->findOrFail($id);
        $data = $request->validate([
            'status' => 'required|in:scheduled,completed,cancelled',
        ]);

        $service->updateStatus($session, $data['status']);
        flash_msg('success', 'تم تحديث حالة الحصة.');

        return redirect()->route('system.center.sessions.show', $session->id);
    }
}
