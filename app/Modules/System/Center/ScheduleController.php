<?php

namespace App\Modules\System\Center;

use App\Models\Branch;
use App\Models\GroupSchedule;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\Teacher;
use App\Modules\System\SystemController;
use App\Services\Center\ScheduleService;
use Illuminate\Http\Request;

/**
 * جدول مواعيد المجموعات الأسبوعي وكشف تعارض القاعات والمدرسين
 */
class ScheduleController extends SystemController
{
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = 'جدول المواعيد الأسبوعي';
        $this->viewData['branches'] = Branch::orderBy('id')->pluck('name', 'id');
        $this->viewData['rooms'] = Room::with('branch')->orderBy('branch_id')->orderBy('name')->get()
            ->mapWithKeys(fn ($r) => [$r->id => $r->name . ' - ' . ($r->branch->name ?? '')]);
        $this->viewData['teachers'] = Teacher::orderBy('name')->pluck('name', 'id');
        $this->viewData['groups'] = StudyGroup::where('status', 'active')->orderBy('name_ar')->pluck('name_ar', 'id');
        $this->viewData['days'] = GroupSchedule::DAYS;

        $schedules = GroupSchedule::with(['group.gradeLevel', 'group.subject', 'branch', 'room', 'teacher'])
            ->active()
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->filled('room_id'), fn ($q) => $q->where('room_id', $request->room_id))
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->teacher_id))
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $this->viewData['schedulesByDay'] = $schedules;

        return $this->view('center.schedules.index', $this->viewData);
    }

    public function store(Request $request, ScheduleService $service)
    {
        $data = $request->validate([
            'study_group_id' => 'required|exists:study_groups,id',
            'day_of_week'    => 'required|integer|in:0,1,2,3,4,5,6',
            'start_time'     => 'required|date_format:H:i',
            'end_time'       => 'required|date_format:H:i|after:start_time',
            'room_id'        => 'nullable|exists:rooms,id',
            'teacher_id'     => 'nullable|exists:teachers,id',
            'notes'          => 'nullable|string|max:255',
        ], [
            'end_time.after' => 'وقت نهاية الحصة يجب أن يكون بعد وقت البداية.',
        ], [
            'study_group_id' => 'المجموعة',
            'day_of_week'    => 'اليوم',
            'start_time'     => 'وقت البداية',
            'end_time'       => 'وقت النهاية',
            'room_id'        => 'القاعة',
        ]);

        $group = StudyGroup::findOrFail($data['study_group_id']);
        $service->create($group, $data);
        flash_msg('success', 'تم إضافة الموعد إلى الجدول بنجاح.');

        return redirect()->to($request->input('back', route('system.center.schedules.index')));
    }

    public function destroy($id, ScheduleService $service)
    {
        $schedule = GroupSchedule::with('group')->findOrFail($id);
        $service->delete($schedule);
        flash_msg('success', 'تم حذف الموعد من الجدول.');

        return back();
    }
}
