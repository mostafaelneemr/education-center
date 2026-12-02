<?php

namespace App\Services\Center;

use App\Models\Teacher;
use App\Models\TeacherAgreement;
use App\Support\History;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * اتفاقات محاسبة المدرس: الاتفاق الجديد يُنهي السابق في نفس النطاق
 * (الافتراضي للمدرس أو الخاص بنفس المجموعة)، ويُسجل التغيير في بروفايل المدرس.
 */
class TeacherAgreementService
{
    public function create(Teacher $teacher, array $data): TeacherAgreement
    {
        return DB::transaction(function () use ($teacher, $data) {
            $from = Carbon::parse($data['effective_from'])->startOfDay();
            $groupId = $data['study_group_id'] ?? null;

            $scope = TeacherAgreement::where('teacher_id', $teacher->id)
                ->when($groupId, fn ($q) => $q->where('study_group_id', $groupId), fn ($q) => $q->whereNull('study_group_id'))
                ->lockForUpdate();

            if ((clone $scope)->where('effective_from', '>=', $from->toDateString())->exists()) {
                throw ValidationException::withMessages([
                    'effective_from' => 'يوجد اتفاق يبدأ في نفس التاريخ أو بعده لنفس النطاق. اختر تاريخ بداية أحدث.',
                ]);
            }

            $previous = (clone $scope)->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from->toDateString()))->get();
            foreach ($previous as $old) {
                $old->update(['effective_to' => $from->copy()->subDay()->toDateString()]);
            }

            $agreement = TeacherAgreement::create([
                'teacher_id'         => $teacher->id,
                'study_group_id'     => $groupId,
                'type'               => $data['type'],
                'rate'               => $data['rate'],
                'min_attendance'     => (int) ($data['min_attendance'] ?? 0),
                'effective_from'     => $from->toDateString(),
                'notes'              => $data['notes'] ?? null,
                'created_by_user_id' => auth('user')->id(),
            ]);

            $agreement->load('group');
            $scopeText = $agreement->group ? 'لمجموعة ' . $agreement->group->name_ar : 'الاتفاق الافتراضي';
            History::log($teacher, "اتفاق جديد ({$scopeText}): {$agreement->summary} يبدأ من {$from->toDateString()}", [
                'agreement_id' => $agreement->id,
                'replaced'     => $previous->pluck('id')->all(),
            ]);

            return $agreement;
        });
    }
}
