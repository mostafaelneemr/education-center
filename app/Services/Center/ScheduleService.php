<?php

namespace App\Services\Center;

use App\Models\GroupSchedule;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Support\History;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * إدارة جداول مواعيد المجموعات الأسبوعية وكشف تعارض القاعات والمدرسين.
 */
class ScheduleService
{
    public function create(StudyGroup $group, array $data): GroupSchedule
    {
        return DB::transaction(function () use ($group, $data) {
            $day = (int) $data['day_of_week'];
            $start = $this->normalizeTime($data['start_time']);
            $end = $this->normalizeTime($data['end_time']);

            if ($start >= $end) {
                throw ValidationException::withMessages([
                    'end_time' => 'وقت نهاية الحصة يجب أن يكون بعد وقت البداية.',
                ]);
            }

            $roomId = !empty($data['room_id']) ? (int) $data['room_id'] : $group->room_id;
            $teacherId = !empty($data['teacher_id']) ? (int) $data['teacher_id'] : $group->teacher_id;

            if ($roomId && $group->branch_id && Room::where('id', $roomId)->value('branch_id') != $group->branch_id) {
                throw ValidationException::withMessages([
                    'room_id' => 'القاعة المختارة لا تتبع فرع المجموعة.',
                ]);
            }

            // فحص تعارض القاعة في نفس اليوم والوقت
            if ($roomId) {
                $roomConflict = GroupSchedule::with('group', 'room')
                    ->active()
                    ->where('day_of_week', $day)
                    ->where('room_id', $roomId)
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->first();

                if ($roomConflict) {
                    $dayName = GroupSchedule::DAYS[$day] ?? (string) $day;
                    throw ValidationException::withMessages([
                        'room_id' => sprintf(
                            'تعارض في القاعة (%s) يوم %s: محجوزة لمجموعة "%s" (%s).',
                            $roomConflict->room?->name ?? '#' . $roomId,
                            $dayName,
                            $roomConflict->group?->name_ar ?? '#' . $roomConflict->study_group_id,
                            $roomConflict->time_range
                        ),
                    ]);
                }
            }

            // فحص تعارض المدرس في نفس اليوم والوقت
            if ($teacherId) {
                $teacherConflict = GroupSchedule::with('group', 'teacher')
                    ->active()
                    ->where('day_of_week', $day)
                    ->where('teacher_id', $teacherId)
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->first();

                if ($teacherConflict) {
                    $dayName = GroupSchedule::DAYS[$day] ?? (string) $day;
                    throw ValidationException::withMessages([
                        'start_time' => sprintf(
                            'تعارض في جدول المدرس (%s) يوم %s: لديه مجموعة "%s" (%s).',
                            $teacherConflict->teacher?->name ?? '#' . $teacherId,
                            $dayName,
                            $teacherConflict->group?->name_ar ?? '#' . $teacherConflict->study_group_id,
                            $teacherConflict->time_range
                        ),
                    ]);
                }
            }

            $schedule = GroupSchedule::create([
                'study_group_id' => $group->id,
                'branch_id'      => $group->branch_id,
                'room_id'        => $roomId,
                'teacher_id'     => $teacherId,
                'day_of_week'    => $day,
                'start_time'     => $start,
                'end_time'       => $end,
                'is_active'      => true,
                'notes'          => $data['notes'] ?? null,
            ]);

            History::log($group, sprintf('تم إضافة موعد أسبوعي: %s (%s)', $schedule->day_name, $schedule->time_range), [
                'schedule_id' => $schedule->id,
            ]);

            return $schedule;
        });
    }

    public function delete(GroupSchedule $schedule): void
    {
        $group = $schedule->group;
        $label = sprintf('%s (%s)', $schedule->day_name, $schedule->time_range);
        $schedule->delete();

        if ($group) {
            History::log($group, 'تم حذف موعد أسبوعي: ' . $label);
        }
    }

    private function normalizeTime(string $time): string
    {
        $time = trim($time);
        if (strlen($time) === 5) {
            return $time . ':00';
        }

        return $time;
    }
}
