<?php

namespace App\Services\Center;

use App\Models\GroupSession;
use App\Models\Teacher;
use App\Models\TeacherAgreement;
use App\Models\TeacherSettlement;
use App\Support\History;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * حساب مستحقات المدرسين وتسويات الصرف بناءً على الحصص المكتملة واتفاقات المحاسبة السارية.
 */
class TeacherSettlementService
{
    /**
     * احتساب تفصيلي لمستحقات المدرس خلال فترة زمنية محددة
     */
    public function calculate(Teacher $teacher, string $from, string $to): array
    {
        $fromDate = Carbon::parse($from)->toDateString();
        $toDate = Carbon::parse($to)->toDateString();

        $sessions = GroupSession::with(['group.activeEnrollments'])
            ->withCount(['attendances as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late'])])
            ->where('teacher_id', $teacher->id)
            ->where('status', 'completed')
            ->whereBetween('session_date', [$fromDate, $toDate])
            ->orderBy('session_date')
            ->get();

        $grouped = $sessions->groupBy('study_group_id');
        $lines = [];
        $totalSessions = 0;
        $totalPresent = 0;
        $gross = 0.0;
        $appliedDefaultMonthly = false;

        foreach ($grouped as $groupId => $groupSessions) {
            $group = $groupSessions->first()->group;
            $agreement = $teacher->agreementFor((int) $groupId, $toDate)
                ?? $teacher->agreementFor((int) $groupId, $fromDate);

            $sessionsCount = $groupSessions->count();
            $presentSum = (int) $groupSessions->sum('present_count');
            $totalSessions += $sessionsCount;
            $totalPresent += $presentSum;

            $qualifyingSessions = 0;
            $qualifyingPresent = 0;
            $amount = 0.0;

            if ($agreement) {
                $minAtt = (int) $agreement->min_attendance;
                foreach ($groupSessions as $s) {
                    if ((int) $s->present_count >= $minAtt) {
                        $qualifyingSessions++;
                        $qualifyingPresent += (int) $s->present_count;
                    }
                }

                switch ($agreement->type) {
                    case 'per_session':
                        $amount = $qualifyingSessions * (float) $agreement->rate;
                        break;

                    case 'per_student':
                        $amount = $qualifyingPresent * (float) $agreement->rate;
                        break;

                    case 'monthly':
                        if ($agreement->study_group_id) {
                            $amount = (float) $agreement->rate;
                        } elseif (!$appliedDefaultMonthly) {
                            $amount = (float) $agreement->rate;
                            $appliedDefaultMonthly = true;
                        }
                        break;

                    case 'percentage':
                        // نسبة المدرس من إجمالي قيمة اشتراكات الطلاب المسجلين النشطين في المجموعة
                        $groupRevenueBasis = 0.0;
                        if ($group) {
                            foreach ($group->activeEnrollments as $enr) {
                                $groupRevenueBasis += (float) ($group->priceFor($enr->billing_type) ?? 0);
                            }
                        }
                        $amount = round($groupRevenueBasis * ((float) $agreement->rate / 100), 2);
                        break;
                }
            }

            $gross += $amount;
            $lines[] = [
                'study_group_id'      => (int) $groupId,
                'group_name'          => $group?->name_ar ?? '#' . $groupId,
                'agreement_type'      => $agreement?->type,
                'agreement_summary'   => $agreement?->summary ?? 'بدون اتفاق ساري',
                'min_attendance'      => (int) ($agreement?->min_attendance ?? 0),
                'sessions_count'      => $sessionsCount,
                'qualifying_sessions' => $qualifyingSessions,
                'present_students'    => $presentSum,
                'amount'              => round($amount, 2),
            ];
        }

        // إذا كان للمدرس راتب شهري ثابت كاتفاق افتراضي ولم تُسجل حصص مكتملة بعد
        if (empty($lines)) {
            $defaultAgreement = $teacher->agreementFor(null, $toDate);
            if ($defaultAgreement && $defaultAgreement->type === 'monthly') {
                $gross = round((float) $defaultAgreement->rate, 2);
                $lines[] = [
                    'study_group_id'      => null,
                    'group_name'          => 'راتب شهري ثابت (الاتفاق الافتراضي)',
                    'agreement_type'      => 'monthly',
                    'agreement_summary'   => $defaultAgreement->summary,
                    'min_attendance'      => 0,
                    'sessions_count'      => 0,
                    'qualifying_sessions' => 0,
                    'present_students'    => 0,
                    'amount'              => $gross,
                ];
            }
        }

        return [
            'period_from'            => $fromDate,
            'period_to'              => $toDate,
            'sessions_count'         => $totalSessions,
            'present_students_count' => $totalPresent,
            'gross_amount'           => round($gross, 2),
            'lines'                  => $lines,
        ];
    }

    public function create(Teacher $teacher, array $data): TeacherSettlement
    {
        return DB::transaction(function () use ($teacher, $data) {
            $calc = $this->calculate($teacher, $data['period_from'], $data['period_to']);
            $bonuses = round((float) ($data['bonuses'] ?? 0), 2);
            $deductions = round((float) ($data['deductions'] ?? 0), 2);
            $net = round(max(0, $calc['gross_amount'] + $bonuses - $deductions), 2);

            $settlement = TeacherSettlement::create([
                'settlement_number'      => TeacherSettlement::generateUniqueNumber(),
                'teacher_id'             => $teacher->id,
                'period_from'            => $calc['period_from'],
                'period_to'              => $calc['period_to'],
                'sessions_count'         => $calc['sessions_count'],
                'present_students_count' => $calc['present_students_count'],
                'gross_amount'           => $calc['gross_amount'],
                'bonuses'                => $bonuses,
                'deductions'             => $deductions,
                'net_amount'             => $net,
                'status'                 => 'draft',
                'breakdown'              => $calc['lines'],
                'notes'                  => $data['notes'] ?? null,
                'created_by_user_id'     => auth('user')->id(),
            ]);

            History::log($teacher, sprintf(
                'تم إنشاء كشف مستحقات رقم %s للفترة (%s إلى %s) بصافي %s %s',
                $settlement->settlement_number,
                $calc['period_from'],
                $calc['period_to'],
                number_format($net, 2),
                __(center_currency())
            ), ['settlement_id' => $settlement->id]);

            return $settlement;
        });
    }

    public function markPaid(TeacherSettlement $settlement, array $data): TeacherSettlement
    {
        if ($settlement->status !== 'draft') {
            throw ValidationException::withMessages(['settlement' => 'يمكن صرف كشوف المسودة فقط.']);
        }

        $settlement->update([
            'status'           => 'paid',
            'paid_at'          => Carbon::parse($data['paid_at'] ?? now())->toDateString(),
            'payment_method'   => $data['payment_method'] ?? 'cash',
            'reference_number' => $data['reference_number'] ?? null,
        ]);

        if ($settlement->teacher) {
            History::log($settlement->teacher, sprintf(
                'تم صرف كشف مستحقات %s بمبلغ %s %s (%s)',
                $settlement->settlement_number,
                number_format((float) $settlement->net_amount, 2),
                __(center_currency()),
                TeacherSettlement::PAYMENT_METHODS[$settlement->payment_method] ?? $settlement->payment_method
            ), ['settlement_id' => $settlement->id]);
        }

        return $settlement;
    }

    public function cancel(TeacherSettlement $settlement): TeacherSettlement
    {
        if ($settlement->status !== 'draft') {
            throw ValidationException::withMessages(['settlement' => 'لا يمكن إلغاء كشف تم صرفه أو إلغاؤه مسبقاً.']);
        }

        $settlement->update(['status' => 'cancelled']);

        if ($settlement->teacher) {
            History::log($settlement->teacher, 'تم إلغاء كشف المستحقات رقم ' . $settlement->settlement_number, [
                'settlement_id' => $settlement->id,
            ]);
        }

        return $settlement;
    }
}
