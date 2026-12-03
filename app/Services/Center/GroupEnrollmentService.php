<?php

namespace App\Services\Center;

use App\Models\Child;
use App\Models\GroupEnrollment;
use App\Models\StudyGroup;
use App\Support\History;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * تسجيل الطلاب في المجموعات ونقلهم وانسحابهم، مع حماية السعة ومنع التكرار،
 * وتسجيل كل حدث في بروفايل الطالب وسجل المجموعة.
 */
class GroupEnrollmentService
{
    public function enroll(Child $student, StudyGroup $group, string $billingType, $startDate = null, ?string $notes = null): GroupEnrollment
    {
        return DB::transaction(function () use ($student, $group, $billingType, $startDate, $notes) {
            $group = StudyGroup::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $this->assertCanJoin($student, $group, $billingType);

            $enrollment = GroupEnrollment::create([
                'study_group_id'     => $group->id,
                'child_id'           => $student->id,
                'billing_type'       => $billingType,
                'start_date'         => Carbon::parse($startDate ?: now())->toDateString(),
                'status'             => 'active',
                'notes'              => $notes,
                'created_by_user_id' => auth('user')->id(),
            ]);

            $price = $group->priceFor($billingType);
            $text = sprintf('سُجّل في مجموعة %s (%s: %s %s)', $group->name_ar, GroupEnrollment::BILLING_TYPES[$billingType],
                rtrim(rtrim(number_format($price, 2), '0'), '.'), __(center_currency()));
            History::log($student, $text, ['enrollment_id' => $enrollment->id, 'group_id' => $group->id]);
            History::log($group, 'انضم الطالب ' . $student->full_name, ['enrollment_id' => $enrollment->id, 'child_id' => $student->id]);

            return $enrollment;
        });
    }

    public function withdraw(GroupEnrollment $enrollment, ?string $reason = null, $endDate = null): GroupEnrollment
    {
        if ($enrollment->status !== 'active') {
            throw ValidationException::withMessages(['enrollment' => 'هذا التسجيل منتهي بالفعل.']);
        }

        $enrollment->update([
            'status'     => 'withdrawn',
            'end_date'   => Carbon::parse($endDate ?: now())->toDateString(),
            'end_reason' => $reason,
        ]);

        $group = $enrollment->group;
        History::log($enrollment->student, 'انسحب من مجموعة ' . $group->name_ar . ($reason ? " (السبب: {$reason})" : ''), ['enrollment_id' => $enrollment->id]);
        History::log($group, 'انسحب الطالب ' . $enrollment->student->full_name, ['enrollment_id' => $enrollment->id]);

        return $enrollment;
    }

    public function transfer(GroupEnrollment $enrollment, StudyGroup $target, ?string $billingType = null, $date = null): GroupEnrollment
    {
        return DB::transaction(function () use ($enrollment, $target, $billingType, $date) {
            if ($enrollment->status !== 'active') {
                throw ValidationException::withMessages(['enrollment' => 'لا يمكن نقل تسجيل منتهي.']);
            }
            if ($enrollment->study_group_id === $target->id) {
                throw ValidationException::withMessages(['target_group_id' => 'المجموعة الجديدة هي نفس المجموعة الحالية.']);
            }

            $day = Carbon::parse($date ?: now());
            $student = $enrollment->student;
            $from = $enrollment->group;

            $enrollment->update([
                'status'     => 'transferred',
                'end_date'   => $day->toDateString(),
                'end_reason' => 'انتقل إلى ' . $target->name_ar,
            ]);

            $new = $this->enroll($student, $target, $billingType ?: $enrollment->billing_type, $day);
            History::log($student, sprintf('انتقل من مجموعة %s إلى %s', $from->name_ar, $target->name_ar), [
                'from_enrollment_id' => $enrollment->id, 'to_enrollment_id' => $new->id,
            ]);
            History::log($from, sprintf('انتقل الطالب %s إلى مجموعة %s', $student->full_name, $target->name_ar), [
                'from_enrollment_id' => $enrollment->id, 'to_group_id' => $target->id, 'child_id' => $student->id,
            ]);

            return $new;
        });
    }

    private function assertCanJoin(Child $student, StudyGroup $group, string $billingType): void
    {
        if ($group->status !== 'active') {
            throw ValidationException::withMessages(['study_group_id' => 'المجموعة غير نشطة.']);
        }

        if (GroupEnrollment::where('study_group_id', $group->id)->where('child_id', $student->id)->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['study_group_id' => 'الطالب مسجل بالفعل في هذه المجموعة.']);
        }

        if ($group->available_seats <= 0) {
            throw ValidationException::withMessages(['study_group_id' => "المجموعة مكتملة ({$group->max_capacity} طالب)."]);
        }

        if (!array_key_exists($billingType, GroupEnrollment::BILLING_TYPES)) {
            throw ValidationException::withMessages(['billing_type' => 'طريقة الدفع غير صحيحة.']);
        }

        if ($group->priceFor($billingType) === null) {
            throw ValidationException::withMessages([
                'billing_type' => 'لم يُحدد سعر "' . GroupEnrollment::BILLING_TYPES[$billingType] . '" لهذه المجموعة. أضف السعر من تعديل المجموعة أولاً.',
            ]);
        }
    }
}
