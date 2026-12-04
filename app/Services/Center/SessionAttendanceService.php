<?php

namespace App\Services\Center;

use App\Models\Child;
use App\Models\GroupEnrollment;
use App\Models\GroupSession;
use App\Models\SessionAttendance;
use App\Models\StudyGroup;
use App\Services\ParentCommunicationService;
use App\Support\History;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * إدارة حصص المجموعات وتسجيل الحضور والغياب بالحصة (مع دعم كود الطالب وتنبيه الغياب).
 */
class SessionAttendanceService
{
    public function openSession(StudyGroup $group, array $data): GroupSession
    {
        return DB::transaction(function () use ($group, $data) {
            $date = Carbon::parse($data['session_date'] ?? now())->toDateString();
            $start = !empty($data['start_time']) ? $this->normalizeTime($data['start_time']) : null;
            $end = !empty($data['end_time']) ? $this->normalizeTime($data['end_time']) : null;

            if ($start && $end && $start >= $end) {
                throw ValidationException::withMessages(['end_time' => 'وقت النهاية يجب أن يكون بعد وقت البداية.']);
            }

            $duplicate = GroupSession::where('study_group_id', $group->id)
                ->whereDate('session_date', $date)
                ->where('status', '!=', 'cancelled')
                ->when($start, fn ($q) => $q->where('start_time', $start), fn ($q) => $q->whereNull('start_time'))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'session_date' => 'توجد حصة مفتوحة بالفعل لهذه المجموعة في نفس التاريخ والوقت.',
                ]);
            }

            $session = GroupSession::create([
                'study_group_id'     => $group->id,
                'group_schedule_id'  => $data['group_schedule_id'] ?? null,
                'branch_id'          => $group->branch_id,
                'room_id'            => !empty($data['room_id']) ? (int) $data['room_id'] : $group->room_id,
                'teacher_id'         => !empty($data['teacher_id']) ? (int) $data['teacher_id'] : $group->teacher_id,
                'session_date'       => $date,
                'start_time'         => $start,
                'end_time'           => $end,
                'status'             => 'scheduled',
                'topic'              => $data['topic'] ?? null,
                'notes'              => $data['notes'] ?? null,
                'created_by_user_id' => auth('user')->id(),
            ]);

            History::log($group, sprintf('تم فتح حصة بتاريخ %s%s', $date, $session->topic ? ' - ' . $session->topic : ''), [
                'session_id' => $session->id,
            ]);

            return $session;
        });
    }

    /**
     * حفظ كشف حضور طلاب الحصة بالكامل (مع إمكانية إرسال تنبيه غياب واعتماد الحصة)
     */
    public function saveAttendance(GroupSession $session, array $rows, bool $notifyAbsent = false, bool $completeSession = false): array
    {
        if ($session->status === 'cancelled') {
            throw ValidationException::withMessages(['session' => 'لا يمكن تعديل حضور حصة ملغاة.']);
        }

        $activeEnrollments = GroupEnrollment::where('study_group_id', $session->study_group_id)
            ->where('status', 'active')
            ->get()
            ->keyBy('child_id');

        $absentChildIds = [];
        $savedCount = 0;

        DB::transaction(function () use ($session, $rows, $activeEnrollments, $completeSession, &$absentChildIds, &$savedCount) {
            $userId = auth('user')->id();

            foreach ($rows as $childId => $row) {
                $childId = (int) $childId;
                $status = $row['status'] ?? null;
                if (!$status || !array_key_exists($status, SessionAttendance::STATUSES)) {
                    continue;
                }

                $enrollment = $activeEnrollments->get($childId);
                SessionAttendance::updateOrCreate(
                    ['group_session_id' => $session->id, 'child_id' => $childId],
                    [
                        'group_enrollment_id' => $enrollment?->id,
                        'status'              => $status,
                        'checked_in_at'       => in_array($status, ['present', 'late'], true) ? now() : null,
                        'notes'               => isset($row['notes']) ? trim((string) $row['notes']) ?: null : null,
                        'marked_by_user_id'   => $userId,
                    ]
                );
                $savedCount++;

                if ($status === 'absent') {
                    $absentChildIds[] = $childId;
                }
            }

            if ($completeSession) {
                $session->update(['status' => 'completed']);
            }
        });

        $notifiedCount = 0;
        if ($notifyAbsent && !empty($absentChildIds)) {
            $notifiedCount = $this->notifyAbsentGuardians($session, $absentChildIds);
        }

        return [
            'saved'    => $savedCount,
            'absent'   => count($absentChildIds),
            'notified' => $notifiedCount,
        ];
    }

    /**
     * تسجيل حضور سريع عبر كود الطالب (باركود / QR)
     */
    public function checkInByCode(GroupSession $session, string $code): SessionAttendance
    {
        if ($session->status === 'cancelled') {
            throw ValidationException::withMessages(['student_code' => 'الحصة ملغاة.']);
        }

        $code = trim($code);
        $student = Child::where('student_code', $code)
            ->orWhere('student_phone', $code)
            ->first();

        if (!$student) {
            throw ValidationException::withMessages(['student_code' => 'لم يتم العثور على طالب بهذا الكود أو الرقم.']);
        }

        $enrollment = GroupEnrollment::where('study_group_id', $session->study_group_id)
            ->where('child_id', $student->id)
            ->where('status', 'active')
            ->first();

        if (!$enrollment) {
            throw ValidationException::withMessages([
                'student_code' => sprintf('الطالب "%s" غير مسجل حالياً في هذه المجموعة.', $student->full_name),
            ]);
        }

        return SessionAttendance::updateOrCreate(
            ['group_session_id' => $session->id, 'child_id' => $student->id],
            [
                'group_enrollment_id' => $enrollment->id,
                'status'              => 'present',
                'checked_in_at'       => now(),
                'marked_by_user_id'   => auth('user')->id(),
            ]
        );
    }

    public function updateStatus(GroupSession $session, string $status): GroupSession
    {
        if (!array_key_exists($status, GroupSession::STATUSES)) {
            throw ValidationException::withMessages(['status' => 'حالة الحصة غير صحيحة.']);
        }

        $session->update(['status' => $status]);
        if ($session->group) {
            History::log($session->group, sprintf('تغيّرت حالة حصة %s إلى: %s', $session->session_date->format('Y-m-d'), GroupSession::STATUSES[$status]), [
                'session_id' => $session->id,
            ]);
        }

        return $session;
    }

    protected function notifyAbsentGuardians(GroupSession $session, array $absentChildIds): int
    {
        $commService = app(ParentCommunicationService::class);
        $userId = auth('user')->id();
        $groupName = $session->group?->name_ar ?? 'المجموعة';
        $dateStr = $session->session_date?->format('Y-m-d') ?? date('Y-m-d');
        $sent = 0;

        $students = Child::with('guardians')->whereIn('id', $absentChildIds)->get();
        foreach ($students as $student) {
            $guardian = $student->guardians
                ->sortByDesc(fn ($g) => (int) ($g->pivot->is_primary ?? 0))
                ->first();
            if (!$guardian) {
                continue;
            }

            $res = $commService->sendMessageToGuardian($guardian, [
                'child_id'     => $student->id,
                'channel'      => 'in_app',
                'category'     => 'attendance',
                'subject'      => sprintf('تنبيه غياب الطالب %s - %s', $student->full_name, $groupName),
                'message_body' => sprintf(
                    'نحيطكم علماً بتغيّب الطالب %s عن حصة مجموعة %s بتاريخ %s.',
                    $student->full_name,
                    $groupName,
                    $dateStr
                ),
            ], $userId);

            if (!empty($res['status'])) {
                $sent++;
            }
        }

        return $sent;
    }

    private function normalizeTime(string $time): string
    {
        $time = trim($time);
        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}
