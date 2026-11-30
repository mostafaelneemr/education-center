<?php

namespace App\Services;

use App\Http\Requests\AttendanceCheckOutRequest;
use App\Http\Requests\AttendanceFormRequest;
use App\Models\AcademicYear;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildAuthorizedPickup;
use App\Models\ChildPickupRecord;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Repositories\Attendance\AttendanceRepository;
use Carbon\Carbon;
use Datatables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceService extends BaseService
{
    protected $attendance_repository;

    public function __construct(AttendanceRepository $attendance_repository)
    {
        parent::__construct();
        $this->attendance_repository = $attendance_repository;
    }

    /**
     * Prepare data for the Daily Attendance interactive roster
     */
    public function loadDailyViewData(Request $request): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $selectedDate = $request->filled('date') ? $request->date : now()->toDateString();
        $selectedClassroomId = $request->filled('classroom_id') ? $request->classroom_id : null;
        $selectedAcademicYearId = $request->filled('academic_year_id') ? $request->academic_year_id : null;
        $statusFilter = $request->filled('status_filter') ? $request->status_filter : 'all';
        $searchTerm = $request->filled('search') ? trim($request->search) : null;

        $this->pageTitle('Daily Attendance');
        $this->breadcrumb('Daily Attendance', 'system.attendance.daily');

        // Query eligible enrollments active on the selected date
        $enrollmentQuery = Enrollment::with([
            'child.healthRecord',
            'classroom.ageGroup',
            'academicYear',
            'gradeLevel'
        ])
        ->where('status', '!=', 'cancelled')
        ->whereDate('enrollment_date', '<=', $selectedDate)
        ->where(function ($q) use ($selectedDate) {
            $q->whereNull('end_date')
              ->orWhereDate('end_date', '>=', $selectedDate);
        });

        if ($selectedAcademicYearId) {
            $enrollmentQuery->where('academic_year_id', $selectedAcademicYearId);
        }

        if ($selectedClassroomId) {
            $enrollmentQuery->where('classroom_id', $selectedClassroomId);
        }

        if ($searchTerm) {
            $enrollmentQuery->whereHas('child', function ($q) use ($searchTerm) {
                $q->where('first_name_ar', 'like', "%{$searchTerm}%")
                  ->orWhere('last_name_ar', 'like', "%{$searchTerm}%")
                  ->orWhere('first_name_en', 'like', "%{$searchTerm}%")
                  ->orWhere('last_name_en', 'like', "%{$searchTerm}%")
                  ->orWhere('student_code', 'like', "%{$searchTerm}%")
                  ->orWhere('national_id_or_birth_cert_no', 'like', "%{$searchTerm}%");
            });
        }

        $enrollments = $enrollmentQuery->get();

        // Get all child IDs
        $childIds = $enrollments->pluck('child_id')->unique()->toArray();

        // Fetch existing attendance records for the selected date
        $existingAttendances = ChildAttendance::whereDate('attendance_date', $selectedDate)
            ->whereIn('child_id', $childIds)
            ->with(['checkInBy', 'checkOutBy', 'pickupRecord'])
            ->get()
            ->keyBy('child_id');

        // Build roster list & compute summary counters
        $roster = [];
        $counts = [
            'total'              => 0,
            'present'            => 0,
            'late'               => 0,
            'absent'             => 0,
            'excused'            => 0,
            'sick'               => 0,
            'not_recorded'       => 0,
            'checked_out'        => 0,
            'checked_in_active'  => 0, // In center: checked-in but not yet checked-out
        ];

        foreach ($enrollments as $enr) {
            $child = $enr->child;
            if (!$child) continue;

            $att = $existingAttendances->get($child->id);
            $status = $att ? $att->status : 'not_recorded';

            $counts['total']++;
            if (isset($counts[$status])) {
                $counts[$status]++;
            } else {
                $counts['not_recorded']++;
            }

            $isCheckedOut = $att && !empty($att->check_out_time);
            $isCheckedInActive = $att && in_array($status, ['present', 'late']) && empty($att->check_out_time);

            if ($isCheckedOut) {
                $counts['checked_out']++;
            }

            if ($isCheckedInActive) {
                $counts['checked_in_active']++;
            }

            // Apply status filter if set
            if ($statusFilter !== 'all') {
                if ($statusFilter === 'checked_in_active' && !$isCheckedInActive) {
                    continue;
                } elseif ($statusFilter === 'checked_out' && !$isCheckedOut) {
                    continue;
                } elseif (!in_array($statusFilter, ['checked_in_active', 'checked_out']) && $status !== $statusFilter) {
                    continue;
                }
            }

            $roster[] = [
                'child'               => $child,
                'enrollment'          => $enr,
                'classroom'           => $enr->classroom,
                'attendance'          => $att,
                'status'              => $status,
                'check_in'            => $att ? $att->check_in_time : null,
                'check_out'           => $att ? $att->check_out_time : null,
                'is_checked_in_active'=> $isCheckedInActive,
                'is_checked_out'      => $isCheckedOut,
                'duration'            => $att ? $att->duration_formatted : '--',
                'temperature'         => $att ? $att->body_temperature : null,
                'remarks'             => $att ? $att->remarks : null,
            ];
        }

        // Active classrooms & academic years for dropdowns
        $classrooms = Classroom::where('status', 'active')
            ->orderBy('name_ar')
            ->pluck('name_ar', 'id')
            ->toArray();

        $academicYears = AcademicYear::orderBy('start_date', 'desc')
            ->pluck('name_ar', 'id')
            ->toArray();

        $this->otherData([
            'roster'                 => $roster,
            'counts'                 => $counts,
            'selectedDate'           => $selectedDate,
            'selectedClassroomId'    => $selectedClassroomId,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'statusFilter'           => $statusFilter,
            'searchTerm'             => $searchTerm,
            'classrooms'             => $classrooms,
            'academicYears'          => $academicYears,
            'statuses'               => $this->getStatusList(),
        ]);

        return $this->retunData;
    }

    /**
     * Record Check-In
     */
    public function checkIn(array $data)
    {
        DB::beginTransaction();
        try {
            $childId = $data['child_id'];
            $date = $data['attendance_date'] ?? now()->toDateString();
            $time = $data['check_in_time'] ?? now()->format('H:i:s');
            $status = in_array($data['status'] ?? 'present', ['present', 'late']) ? $data['status'] : 'present';

            // Verify eligible enrollment on that date
            $enrollment = $this->findEligibleEnrollment($childId, $date);
            if (!$enrollment) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Child has no active or eligible enrollment for the selected date (:date).', ['date' => $date]),
                ];
            }

            // Lock attendance row if already exists
            $attendance = ChildAttendance::where('child_id', $childId)
                ->whereDate('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if ($attendance) {
                // If already checked in with present or late and check-in time recorded
                if (!empty($attendance->check_in_time) && empty($data['force_update'])) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Child has already checked in on this date at :time.', ['time' => $attendance->check_in_time]),
                    ];
                }

                // Update existing record (e.g. was absent or correcting)
                $attendance->update([
                    'status'              => $status,
                    'check_in_time'       => $time,
                    'check_in_by_user_id' => auth()->id(),
                    'body_temperature'    => $data['body_temperature'] ?? $attendance->body_temperature,
                    'health_observations' => $data['health_observations'] ?? $attendance->health_observations,
                    'remarks'             => $data['remarks'] ?? $data['notes'] ?? $attendance->remarks,
                    'classroom_id'        => $enrollment->classroom_id,
                    'enrollment_id'       => $enrollment->id,
                ]);
            } else {
                // Create new record
                $attendance = ChildAttendance::create([
                    'child_id'            => $childId,
                    'classroom_id'        => $enrollment->classroom_id,
                    'enrollment_id'       => $enrollment->id,
                    'attendance_date'     => $date,
                    'status'              => $status,
                    'check_in_time'       => $time,
                    'check_in_by_user_id' => auth()->id(),
                    'body_temperature'    => $data['body_temperature'] ?? null,
                    'health_observations' => $data['health_observations'] ?? null,
                    'remarks'             => $data['remarks'] ?? $data['notes'] ?? null,
                ]);
            }

            // Task 4: Auto-sync Day Package consumption
            try {
                app(\App\Services\ChildSubscriptionService::class)->syncAttendanceCheckIn($attendance);
            } catch (\Throwable $subEx) {
                report($subEx);
            }

            DB::commit();

            // إطلاق إشعار الحضور أو التأخر آلياً لولي الأمر بعد التأكيد
            try {
                $trigger = app(\App\Services\AutomatedNotificationTriggerService::class);
                if ($attendance->status === 'late') {
                    $trigger->onStudentLate($attendance);
                } else {
                    $trigger->onStudentCheckIn($attendance);
                }
            } catch (\Throwable $notifEx) {
                report($notifEx);
            }

            return [
                'status'  => true,
                'data'    => $attendance,
                'message' => __('Check-in recorded successfully for :name at :time.', [
                    'name' => $attendance->child ? $attendance->child->full_name : '#' . $childId,
                    'time' => substr($time, 0, 5),
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to record check-in: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Record Check-Out
     */
    public function checkOut($attendanceId, AttendanceCheckOutRequest $request)
    {
        DB::beginTransaction();
        try {
            $attendance = ChildAttendance::where('id', $attendanceId)->lockForUpdate()->firstOrFail();

            if (empty($attendance->check_in_time)) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Cannot record check-out without a check-in time.'),
                ];
            }

            $checkOutTime = $request->check_out_time ?: now()->format('H:i:s');

            // Format check-in and check-out to HH:MM:SS for strict chronological comparison
            $inFormatted = strlen($attendance->check_in_time) === 5 ? $attendance->check_in_time . ':00' : $attendance->check_in_time;
            $outFormatted = strlen($checkOutTime) === 5 ? $checkOutTime . ':00' : $checkOutTime;

            if (strcmp($outFormatted, $inFormatted) < 0) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Check-out time (:out) cannot be earlier than check-in time (:in).', [
                        'out' => substr($checkOutTime, 0, 5),
                        'in'  => substr($attendance->check_in_time, 0, 5),
                    ]),
                ];
            }

            $attendance->check_out_time = $checkOutTime;
            $attendance->check_out_by_user_id = auth()->id();

            if ($request->filled('remarks') || $request->filled('notes')) {
                $newNote = $request->remarks ?: $request->notes;
                $attendance->remarks = trim(($attendance->remarks ? $attendance->remarks . ' | ' : '') . $newNote);
            }

            $attendance->save();

            // Task 4: Auto-sync Hour Package consumption
            try {
                app(\App\Services\ChildSubscriptionService::class)->syncAttendanceCheckOut($attendance);
            } catch (\Throwable $subEx) {
                report($subEx);
            }

            DB::commit();

            // إطلاق إشعار الانصراف والخروج لولي الأمر
            try {
                app(\App\Services\AutomatedNotificationTriggerService::class)->onStudentCheckOut($attendance);
            } catch (\Throwable $notifEx) {
                report($notifEx);
            }

            return [
                'status'  => true,
                'data'    => $attendance,
                'message' => __('Check-out recorded successfully for :name at :time.', [
                    'name' => $attendance->child ? $attendance->child->full_name : '#' . $attendance->child_id,
                    'time' => substr($checkOutTime, 0, 5),
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to record check-out: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Mark child as Absent or Excused
     */
    public function markAbsentOrExcused(array $data)
    {
        DB::beginTransaction();
        try {
            $childId = $data['child_id'];
            $date = $data['attendance_date'] ?? now()->toDateString();
            $status = in_array($data['status'], ['absent', 'excused', 'sick']) ? $data['status'] : 'absent';
            $remarks = $data['remarks'] ?? $data['notes'] ?? null;

            // Verify eligible enrollment on that date
            $enrollment = $this->findEligibleEnrollment($childId, $date);
            if (!$enrollment) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Child has no active or eligible enrollment for the selected date (:date).', ['date' => $date]),
                ];
            }

            $attendance = ChildAttendance::where('child_id', $childId)
                ->whereDate('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if ($attendance) {
                // If child is currently checked in, require explicit force flag
                if (!empty($attendance->check_in_time) && empty($data['force_update'])) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Child has already checked in at :time. Please use edit/correction if you need to change status to Absent.', ['time' => $attendance->check_in_time]),
                    ];
                }

                $attendance->update([
                    'status'              => $status,
                    'check_in_time'       => null,
                    'check_out_time'      => null,
                    'check_in_by_user_id' => auth()->id(),
                    'remarks'             => $remarks ?: $attendance->remarks,
                    'classroom_id'        => $enrollment->classroom_id,
                    'enrollment_id'       => $enrollment->id,
                ]);
            } else {
                $attendance = ChildAttendance::create([
                    'child_id'            => $childId,
                    'classroom_id'        => $enrollment->classroom_id,
                    'enrollment_id'       => $enrollment->id,
                    'attendance_date'     => $date,
                    'status'              => $status,
                    'check_in_time'       => null,
                    'check_out_time'      => null,
                    'check_in_by_user_id' => auth()->id(),
                    'remarks'             => $remarks,
                ]);
            }

            // Task 4: Reconcile any prior package consumption if marked absent/excused
            try {
                app(\App\Services\ChildSubscriptionService::class)->reconcileAttendanceCancellation($attendance);
            } catch (\Throwable $subEx) {
                report($subEx);
            }

            DB::commit();

            // إطلاق إشعار الغياب لولي الأمر
            try {
                if ($status === 'absent') {
                    app(\App\Services\AutomatedNotificationTriggerService::class)->onStudentAbsent($attendance);
                }
            } catch (\Throwable $notifEx) {
                report($notifEx);
            }

            return [
                'status'  => true,
                'data'    => $attendance,
                'message' => __('Attendance status updated to :status for :name.', [
                    'status' => __($status),
                    'name'   => $attendance->child ? $attendance->child->full_name : '#' . $childId,
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to update status: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Efficient Bulk Attendance Submission
     */
    public function bulkStore(array $data)
    {
        DB::beginTransaction();
        try {
            $date = $data['attendance_date'];
            $records = $data['records'] ?? [];
            $processedCount = 0;

            if (empty($records)) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('No attendance records provided for bulk submission.'),
                ];
            }

            foreach ($records as $index => $rec) {
                $childId = $rec['child_id'];
                $status = $rec['status'];
                $checkIn = $rec['check_in_time'] ?? null;
                $checkOut = $rec['check_out_time'] ?? null;
                $remarks = $rec['remarks'] ?? null;
                $temp = $rec['body_temperature'] ?? null;

                // Validate eligible enrollment
                $enrollment = $this->findEligibleEnrollment($childId, $date);
                if (!$enrollment) {
                    DB::rollBack();
                    $childName = Child::find($childId)?->full_name ?: '#' . $childId;
                    return [
                        'status'  => false,
                        'message' => __('Child :name has no active enrollment for :date.', ['name' => $childName, 'date' => $date]),
                    ];
                }

                // If check-out is set, verify check-in is also set and chronological order holds
                if (!empty($checkOut)) {
                    if (empty($checkIn)) {
                        DB::rollBack();
                        return [
                            'status'  => false,
                            'message' => __('Check-out requires a check-in time for student #:id.', ['id' => $childId]),
                        ];
                    }

                    $inF = strlen($checkIn) === 5 ? $checkIn . ':00' : $checkIn;
                    $outF = strlen($checkOut) === 5 ? $checkOut . ':00' : $checkOut;
                    if (strcmp($outF, $inF) < 0) {
                        DB::rollBack();
                        return [
                            'status'  => false,
                            'message' => __('Check-out cannot be earlier than check-in for student #:id.', ['id' => $childId]),
                        ];
                    }
                }

                // Absent/Excused resets timestamps
                if (in_array($status, ['absent', 'excused', 'sick'])) {
                    $checkIn = null;
                    $checkOut = null;
                }

                // Upsert ChildAttendance record safely
                $att = ChildAttendance::where('child_id', $childId)
                    ->whereDate('attendance_date', $date)
                    ->lockForUpdate()
                    ->first();

                if ($att) {
                    $att->update([
                        'classroom_id'         => $enrollment->classroom_id,
                        'enrollment_id'        => $enrollment->id,
                        'status'               => $status,
                        'check_in_time'        => $checkIn ?: $att->check_in_time,
                        'check_out_time'       => $checkOut ?: $att->check_out_time,
                        'check_in_by_user_id'  => auth()->id() ?: $att->check_in_by_user_id,
                        'check_out_by_user_id' => !empty($checkOut) ? auth()->id() : $att->check_out_by_user_id,
                        'body_temperature'     => $temp ?: $att->body_temperature,
                        'remarks'              => $remarks ?: $att->remarks,
                    ]);
                } else {
                    ChildAttendance::create([
                        'child_id'             => $childId,
                        'classroom_id'         => $enrollment->classroom_id,
                        'enrollment_id'        => $enrollment->id,
                        'attendance_date'      => $date,
                        'status'               => $status,
                        'check_in_time'        => $checkIn,
                        'check_out_time'       => $checkOut,
                        'check_in_by_user_id'  => auth()->id(),
                        'check_out_by_user_id' => !empty($checkOut) ? auth()->id() : null,
                        'body_temperature'     => $temp,
                        'remarks'              => $remarks,
                    ]);
                }

                $processedCount++;
            }

            DB::commit();

            return [
                'status'  => true,
                'count'   => $processedCount,
                'message' => __('Successfully processed bulk attendance for :count students on :date.', [
                    'count' => $processedCount,
                    'date'  => $date,
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Bulk attendance submission failed: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Record Secure Child Handover / Pickup
     */
    public function recordPickup(array $data)
    {
        DB::beginTransaction();
        try {
            $childId = $data['child_id'];
            $child = Child::findOrFail($childId);
            $pickupDate = $data['pickup_date'] ?? now()->toDateString();
            $pickupTime = $data['pickup_time'] ?? now()->format('H:i:s');
            $personType = $data['pickup_person_type'];
            $guardianId = $data['guardian_id'] ?? null;
            $authorizedPickupId = $data['authorized_pickup_id'] ?? null;
            $verificationMethod = $data['verification_method'] ?? 'id_card';
            $pinCode = $data['pin_code'] ?? null;
            $notes = $data['notes'] ?? null;

            $personName = $data['person_name'] ?? null;
            $personPhone = $data['person_phone'] ?? null;
            $personNationalId = $data['person_national_id'] ?? null;

            // 1. Authorize Guardian
            if ($personType === 'guardian') {
                if (!$guardianId) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Please select the guardian picking up the child.'),
                    ];
                }

                $isLinked = $child->guardians()->where('guardians.id', $guardianId)->exists();
                if (!$isLinked) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('The selected guardian is not registered as an authorized guardian for this student.'),
                    ];
                }

                $guardian = Guardian::find($guardianId);
                $personName = $personName ?: $guardian->full_name;
                $personPhone = $personPhone ?: $guardian->mobile;
                $personNationalId = $personNationalId ?: $guardian->national_id;
            }

            // 2. Authorize Registered Authorized Pickup Contact
            elseif ($personType === 'authorized_pickup') {
                if (!$authorizedPickupId) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Please select the authorized pickup contact.'),
                    ];
                }

                $contact = ChildAuthorizedPickup::where('child_id', $childId)
                    ->where('id', $authorizedPickupId)
                    ->first();

                if (!$contact || !$contact->is_active) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('The pickup contact is either not found or is currently marked inactive for this student.'),
                    ];
                }

                // Check validity date boundaries
                if ($contact->valid_from && Carbon::parse($pickupDate)->lt($contact->valid_from)) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('This pickup authorization is not valid until :date.', ['date' => $contact->valid_from->format('Y-m-d')]),
                    ];
                }

                if ($contact->valid_to && Carbon::parse($pickupDate)->gt($contact->valid_to)) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('This pickup authorization expired on :date.', ['date' => $contact->valid_to->format('Y-m-d')]),
                    ];
                }

                // PIN verification if required
                if ($verificationMethod === 'pin_code') {
                    if (empty($pinCode) || empty($contact->security_pin_code) || trim($pinCode) !== trim($contact->security_pin_code)) {
                        DB::rollBack();
                        return [
                            'status'  => false,
                            'message' => __('Invalid security PIN code provided for authorized pickup.'),
                        ];
                    }
                }

                $personName = $personName ?: ($contact->name_ar ?: $contact->name_en);
                $personPhone = $personPhone ?: $contact->phone;
                $personNationalId = $personNationalId ?: $contact->national_id_or_iqama;
            }

            // 3. Emergency Contact
            elseif ($personType === 'emergency_contact') {
                $emg = $child->emergencyContacts()->first();
                if (!$emg) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('No emergency contact registered for this child.'),
                    ];
                }
                $personName = $personName ?: ($emg->name_ar ?: $emg->name_en);
                $personPhone = $personPhone ?: $emg->phone_primary;
            }

            // 4. Other Collector
            else {
                if (empty($personName)) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Collector full name is required for extraordinary pickup authorization.'),
                    ];
                }
            }

            // Find or associate active attendance for today
            $attendanceId = $data['attendance_id'] ?? null;
            if (!$attendanceId) {
                $todayAtt = ChildAttendance::where('child_id', $childId)
                    ->whereDate('attendance_date', $pickupDate)
                    ->first();
                if ($todayAtt) {
                    $attendanceId = $todayAtt->id;
                }
            }

            $userId = auth('user')->id() ?: (auth()->id() ?: ($data['dispatched_by_user_id'] ?? null));
            if (!$userId) {
                $firstUser = \App\Models\User::first();
                $userId = $firstUser ? $firstUser->id : 1;
            }

            // Create ChildPickupRecord
            $pickupRecord = ChildPickupRecord::create([
                'child_id'              => $childId,
                'attendance_id'         => $attendanceId,
                'pickup_date'           => $pickupDate,
                'pickup_time'           => $pickupTime,
                'pickup_person_type'    => $personType,
                'guardian_id'           => $guardianId,
                'authorized_pickup_id'  => $authorizedPickupId,
                'person_name'           => $personName,
                'person_national_id'    => $personNationalId,
                'person_phone'          => $personPhone,
                'dispatched_by_user_id' => $userId,
                'verification_method'   => $verificationMethod,
                'notes'                 => $notes,
            ]);

            // If attendance record exists and has no checkout time, automatically check out the student
            if ($attendanceId) {
                $att = ChildAttendance::find($attendanceId);
                if ($att && empty($att->check_out_time)) {
                    $formattedTime = strlen($pickupTime) === 5 ? $pickupTime . ':00' : $pickupTime;
                    $att->update([
                        'check_out_time'       => $formattedTime,
                        'check_out_by_user_id' => $userId,
                        'remarks'              => trim(($att->remarks ? $att->remarks . ' | ' : '') . "[Handover: {$personName} ({$personType})]"),
                    ]);
                }
            }

            DB::commit();

            // إطلاق إشعار تسليم واستلام الطالب لولي الأمر
            try {
                if ($attendanceId) {
                    $attObj = ChildAttendance::find($attendanceId);
                    if ($attObj) {
                        app(\App\Services\AutomatedNotificationTriggerService::class)->onStudentCheckOut($attObj, $personName);
                    }
                }
            } catch (\Throwable $notifEx) {
                report($notifEx);
            }

            return [
                'status'  => true,
                'data'    => $pickupRecord,
                'message' => __('Secure child handover recorded successfully. Student dispatched to :collector.', ['collector' => $personName]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to record child handover: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Get authorized pickup contacts for a child (AJAX helper)
     */
    public function getPickupContactsForChild(int $childId): array
    {
        $child = Child::with(['guardians', 'authorizedPickups', 'emergencyContacts'])->findOrFail($childId);

        $guardians = $child->guardians->map(function ($g) {
            return [
                'id'            => $g->id,
                'name'          => $g->full_name,
                'relationship'  => $g->pivot->relationship_type ?? __('Guardian'),
                'mobile'        => $g->mobile,
                'is_primary'    => (bool)($g->pivot->is_primary ?? false),
            ];
        });

        $authorizedPickups = $child->authorizedPickups()->where('is_active', true)->get()->map(function ($p) {
            return [
                'id'            => $p->id,
                'name'          => $p->name_ar ?: $p->name_en,
                'relationship'  => $p->relationship_ar ?: $p->relationship_en,
                'phone'         => $p->phone,
                'has_pin'       => !empty($p->security_pin_code),
                'valid_from'    => $p->valid_from ? $p->valid_from->format('Y-m-d') : null,
                'valid_to'      => $p->valid_to ? $p->valid_to->format('Y-m-d') : null,
            ];
        });

        $emergencyContacts = $child->emergencyContacts->map(function ($e) {
            return [
                'id'            => $e->id,
                'name'          => $e->name_ar ?: $e->name_en,
                'relationship'  => $e->relationship_ar ?: $e->relationship_en,
                'phone'         => $e->phone_primary,
            ];
        });

        return [
            'child_id'           => $child->id,
            'child_name'         => $child->full_name,
            'guardians'          => $guardians,
            'authorized_pickups' => $authorizedPickups,
            'emergency_contacts' => $emergencyContacts,
        ];
    }

    /**
     * Comprehensive Store (Single Form Submit)
     */
    public function store(AttendanceFormRequest $request)
    {
        $data = $request->validated();
        if (in_array($data['status'], ['present', 'late'])) {
            return $this->checkIn($data);
        }
        return $this->markAbsentOrExcused($data);
    }

    /**
     * Update/Correction of Attendance
     */
    public function update($id, AttendanceFormRequest $request)
    {
        DB::beginTransaction();
        try {
            $attendance = ChildAttendance::where('id', $id)->lockForUpdate()->firstOrFail();
            $data = $request->validated();

            // Check if check-out earlier than check-in
            $checkIn = $data['check_in_time'] ?? $attendance->check_in_time;
            $checkOut = $data['check_out_time'] ?? $attendance->check_out_time;

            if (!empty($checkIn) && !empty($checkOut)) {
                $inF = strlen($checkIn) === 5 ? $checkIn . ':00' : $checkIn;
                $outF = strlen($checkOut) === 5 ? $checkOut . ':00' : $checkOut;
                if (strcmp($outF, $inF) < 0) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Check-out time cannot be earlier than check-in time.'),
                    ];
                }
            }

            if (in_array($data['status'], ['absent', 'excused', 'sick'])) {
                $data['check_in_time'] = null;
                $data['check_out_time'] = null;
            }

            if (isset($data['notes'])) {
                $data['remarks'] = $data['notes'];
                unset($data['notes']);
            }

            $attendance->update($data);

            // Task 4: Reconcile or sync if status changed
            try {
                if (in_array($attendance->status, ['absent', 'excused', 'sick'])) {
                    app(\App\Services\ChildSubscriptionService::class)->reconcileAttendanceCancellation($attendance);
                } elseif (in_array($attendance->status, ['present', 'late'])) {
                    app(\App\Services\ChildSubscriptionService::class)->syncAttendanceCheckIn($attendance);
                    if ($attendance->check_out_time) {
                        app(\App\Services\ChildSubscriptionService::class)->syncAttendanceCheckOut($attendance);
                    }
                }
            } catch (\Throwable $subEx) {
                report($subEx);
            }

            DB::commit();

            return [
                'status'  => true,
                'data'    => $attendance,
                'message' => __('Attendance record updated successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to update attendance record: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Soft Delete Attendance
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $attendance = ChildAttendance::findOrFail($id);

            // Task 4: Reconcile package consumption if attendance deleted
            try {
                app(\App\Services\ChildSubscriptionService::class)->reconcileAttendanceCancellation($attendance);
            } catch (\Throwable $subEx) {
                report($subEx);
            }

            $attendance->delete();
            DB::commit();

            return [
                'status'  => true,
                'message' => __('Attendance record removed successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to delete attendance record.'),
            ];
        }
    }

    /**
     * Load Attendance History View Data
     */
    public function loadHistoryViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Attendance History');
        $this->tableColumns([
            __('ID'),
            __('Date'),
            __('Child Name'),
            __('Classroom'),
            __('Status'),
            __('Check-In'),
            __('Check-Out'),
            __('Duration'),
            __('Recorded By'),
            __('Notes'),
            __('Action'),
        ]);

        $this->jsColumns([
            'id'              => 'child_attendances.id',
            'attendance_date' => 'child_attendances.attendance_date',
            'child_name'      => 'children.first_name_ar',
            'classroom_name'  => 'classrooms.name_ar',
            'status'          => 'child_attendances.status',
            'check_in_time'   => 'child_attendances.check_in_time',
            'check_out_time'  => 'child_attendances.check_out_time',
            'duration'        => 'duration',
            'recorded_by'     => 'users.name',
            'remarks'         => 'child_attendances.remarks',
            'action'          => 'action',
        ]);

        $this->breadcrumb('Attendance History', 'system.attendance.history');
        $this->filterIgnoreColumns(['duration', 'action']);

        $classrooms = Classroom::orderBy('name_ar')->pluck('name_ar', 'id')->toArray();
        $academicYears = AcademicYear::orderBy('start_date', 'desc')->pluck('name_ar', 'id')->toArray();
        $children = Child::orderBy('first_name_ar')->get()->mapWithKeys(function ($c) {
            return [$c->id => "{$c->full_name} ({$c->age_formatted})"];
        })->toArray();

        $this->otherData([
            'classrooms'    => $classrooms,
            'academicYears' => $academicYears,
            'children'      => $children,
            'statuses'      => $this->getStatusList(),
        ]);

        return $this->retunData;
    }

    /**
     * DataTables query for Attendance History
     */
    public function loadHistoryDataTableData()
    {
        $query = $this->attendance_repository->getDataTableQuery()
            ->select('child_attendances.*')
            ->join('children', 'children.id', '=', 'child_attendances.child_id')
            ->join('classrooms', 'classrooms.id', '=', 'child_attendances.classroom_id')
            ->leftJoin('users', 'users.id', '=', 'child_attendances.check_in_by_user_id');

        if (request()->filled('child_id')) {
            $query->where('child_attendances.child_id', request('child_id'));
        }

        if (request()->filled('classroom_id')) {
            $query->where('child_attendances.classroom_id', request('classroom_id'));
        }

        if (request()->filled('status')) {
            $query->where('child_attendances.status', request('status'));
        }

        if (request()->filled('date_from')) {
            $query->whereDate('child_attendances.attendance_date', '>=', request('date_from'));
        }

        if (request()->filled('date_to')) {
            $query->whereDate('child_attendances.attendance_date', '<=', request('date_to'));
        }

        if (request()->filled('search_term')) {
            $term = request('search_term');
            $query->where(function ($q) use ($term) {
                $q->where('children.first_name_ar', 'like', "%{$term}%")
                  ->orWhere('children.last_name_ar', 'like', "%{$term}%")
                  ->orWhere('children.first_name_en', 'like', "%{$term}%")
                  ->orWhere('children.last_name_en', 'like', "%{$term}%")
                  ->orWhere('children.student_code', 'like', "%{$term}%")
                  ->orWhere('classrooms.name_ar', 'like', "%{$term}%");
            });
        }

        return Datatables::eloquent($query)
            ->addColumn('id', '{{$id}}')
            ->editColumn('attendance_date', function ($data) {
                return $data->attendance_date ? $data->attendance_date->format('Y-m-d') : '--';
            })
            ->addColumn('child_name', function ($data) {
                if (!$data->child) return '--';
                $name = e($data->child->full_name);
                $code = $data->child->student_code ? ' <span class="badge badge-light-primary fs-9">' . e($data->child->student_code) . '</span>' : '';
                return '<a href="' . route('system.child.show', $data->child_id) . '" class="text-dark fw-bolder text-hover-primary">' . $name . '</a>' . $code;
            })
            ->addColumn('classroom_name', function ($data) {
                if (!$data->classroom) return '--';
                return '<a href="' . route('system.classroom.show', $data->classroom_id) . '" class="text-dark fw-bold text-hover-primary">' . e($data->classroom->full_name) . '</a>';
            })
            ->editColumn('status', function ($data) {
                switch ($data->status) {
                    case 'present':
                        return '<span class="badge badge-light-success fw-bold">' . __('Present') . '</span>';
                    case 'late':
                        return '<span class="badge badge-light-warning fw-bold">' . __('Late') . '</span>';
                    case 'absent':
                        return '<span class="badge badge-light-danger fw-bold">' . __('Absent') . '</span>';
                    case 'excused':
                        return '<span class="badge badge-light-primary fw-bold">' . __('Excused') . '</span>';
                    case 'sick':
                        return '<span class="badge badge-light-info fw-bold">' . __('Sick') . '</span>';
                    default:
                        return '<span class="badge badge-light">' . e($data->status) . '</span>';
                }
            })
            ->editColumn('check_in_time', function ($data) {
                return $data->check_in_time ? substr($data->check_in_time, 0, 5) : '<span class="text-muted">--</span>';
            })
            ->editColumn('check_out_time', function ($data) {
                return $data->check_out_time ? substr($data->check_out_time, 0, 5) : '<span class="text-muted">--</span>';
            })
            ->addColumn('duration', function ($data) {
                return '<span class="badge badge-light-dark fw-bold">' . $data->duration_formatted . '</span>';
            })
            ->addColumn('recorded_by', function ($data) {
                return $data->checkInBy ? e($data->checkInBy->name) : '--';
            })
            ->editColumn('remarks', function ($data) {
                return $data->remarks ? '<span class="text-truncate d-inline-block" style="max-width: 160px;" title="' . e($data->remarks) . '">' . e($data->remarks) . '</span>' : '--';
            })
            ->editColumn('action', function ($data) {
                $this->actionButtons(datatable_menu_delete(route('system.attendance.destroy', $data->id), 'system.attendance.destroy', $data->id));
                return $this->actionButtonsRender($this->attendance_repository->modelPath(), $data->id);
            })
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * Load Pickup & Handover History View Data
     */
    public function loadPickupHistoryViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Pickup & Handover History');
        $this->tableColumns([
            __('ID'),
            __('Date & Time'),
            __('Child Name'),
            __('Collector Name'),
            __('Role / Relationship'),
            __('Dispatched By'),
            __('Verification Method'),
            __('Notes'),
        ]);

        $this->jsColumns([
            'id'                  => 'child_pickup_records.id',
            'pickup_date'         => 'child_pickup_records.pickup_date',
            'child_name'          => 'children.first_name_ar',
            'person_name'         => 'child_pickup_records.person_name',
            'pickup_person_type'  => 'child_pickup_records.pickup_person_type',
            'dispatched_by'       => 'users.name',
            'verification_method' => 'child_pickup_records.verification_method',
            'notes'               => 'child_pickup_records.notes',
        ]);

        $this->breadcrumb('Pickup History', 'system.attendance.pickup-history');

        $children = Child::orderBy('first_name_ar')->get()->mapWithKeys(function ($c) {
            return [$c->id => "{$c->full_name} ({$c->age_formatted})"];
        })->toArray();

        $this->otherData([
            'children' => $children,
        ]);

        return $this->retunData;
    }

    /**
     * DataTables query for Pickup & Handover History
     */
    public function loadPickupHistoryDataTableData()
    {
        $query = ChildPickupRecord::query()
            ->select('child_pickup_records.*')
            ->join('children', 'children.id', '=', 'child_pickup_records.child_id')
            ->join('users', 'users.id', '=', 'child_pickup_records.dispatched_by_user_id')
            ->with(['child', 'dispatchedBy', 'guardian', 'authorizedPickup']);

        if (request()->filled('child_id')) {
            $query->where('child_pickup_records.child_id', request('child_id'));
        }

        if (request()->filled('pickup_person_type')) {
            $query->where('child_pickup_records.pickup_person_type', request('pickup_person_type'));
        }

        if (request()->filled('verification_method')) {
            $query->where('child_pickup_records.verification_method', request('verification_method'));
        }

        if (request()->filled('date_from')) {
            $query->whereDate('child_pickup_records.pickup_date', '>=', request('date_from'));
        }

        if (request()->filled('date_to')) {
            $query->whereDate('child_pickup_records.pickup_date', '<=', request('date_to'));
        }

        return Datatables::eloquent($query)
            ->addColumn('id', '{{$id}}')
            ->editColumn('pickup_date', function ($data) {
                $d = $data->pickup_date ? $data->pickup_date->format('Y-m-d') : '--';
                $t = $data->pickup_time ? substr($data->pickup_time, 0, 5) : '';
                return "<strong>{$d}</strong> <span class=\"text-muted fs-8 font-monospace\">{$t}</span>";
            })
            ->addColumn('child_name', function ($data) {
                if (!$data->child) return '--';
                return '<a href="' . route('system.child.show', $data->child_id) . '" class="text-dark fw-bolder text-hover-primary">' . e($data->child->full_name) . '</a>';
            })
            ->editColumn('person_name', function ($data) {
                $name = e($data->person_name);
                $phone = $data->person_phone ? '<br/><span class="text-muted fs-8"><i class="fa fa-phone fs-9 me-1"></i>' . e($data->person_phone) . '</span>' : '';
                return $name . $phone;
            })
            ->editColumn('pickup_person_type', function ($data) {
                switch ($data->pickup_person_type) {
                    case 'guardian':
                        return '<span class="badge badge-light-primary fw-bold">' . __('Guardian') . '</span>';
                    case 'authorized_pickup':
                        return '<span class="badge badge-light-success fw-bold">' . __('Authorized Pickup') . '</span>';
                    case 'emergency_contact':
                        return '<span class="badge badge-light-warning fw-bold">' . __('Emergency Contact') . '</span>';
                    default:
                        return '<span class="badge badge-light-secondary fw-bold">' . __('Other') . '</span>';
                }
            })
            ->addColumn('dispatched_by', function ($data) {
                return $data->dispatchedBy ? e($data->dispatchedBy->name) : '--';
            })
            ->editColumn('verification_method', function ($data) {
                switch ($data->verification_method) {
                    case 'pin_code':
                        return '<span class="badge badge-light-info"><i class="fa fa-key me-1"></i> ' . __('PIN Code') . '</span>';
                    case 'id_card':
                        return '<span class="badge badge-light-primary"><i class="fa fa-id-card me-1"></i> ' . __('National ID') . '</span>';
                    case 'photo_match':
                        return '<span class="badge badge-light-success"><i class="fa fa-camera me-1"></i> ' . __('Photo Match') . '</span>';
                    case 'staff_recognition':
                        return '<span class="badge badge-light-secondary"><i class="fa fa-user-check me-1"></i> ' . __('Staff Recognition') . '</span>';
                    default:
                        return e($data->verification_method);
                }
            })
            ->editColumn('notes', function ($data) {
                return $data->notes ? '<span class="text-truncate d-inline-block" style="max-width: 180px;" title="' . e($data->notes) . '">' . e($data->notes) . '</span>' : '--';
            })
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * Reports View Data: Classroom Summaries, Attendance Rates, Active Visits
     */
    public function loadReportsViewData(Request $request): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Attendance Reports & Summaries');
        $this->breadcrumb('Attendance Reports', 'system.attendance.reports');

        $dateFrom = $request->filled('date_from') ? $request->date_from : now()->startOfMonth()->toDateString();
        $dateTo = $request->filled('date_to') ? $request->date_to : now()->toDateString();
        $classroomId = $request->filled('classroom_id') ? $request->classroom_id : null;

        // 1. Overall Attendance Statistics across range
        $overallStatsQuery = ChildAttendance::query()
            ->whereDate('attendance_date', '>=', $dateFrom)
            ->whereDate('attendance_date', '<=', $dateTo);

        if ($classroomId) {
            $overallStatsQuery->where('classroom_id', $classroomId);
        }

        $totalRecords = (clone $overallStatsQuery)->count();
        $presentCount = (clone $overallStatsQuery)->where('status', 'present')->count();
        $lateCount = (clone $overallStatsQuery)->where('status', 'late')->count();
        $absentCount = (clone $overallStatsQuery)->where('status', 'absent')->count();
        $excusedCount = (clone $overallStatsQuery)->whereIn('status', ['excused', 'sick'])->count();

        $presentRate = $totalRecords > 0 ? round((($presentCount + $lateCount) / $totalRecords) * 100, 1) : 0;
        $absentRate = $totalRecords > 0 ? round(($absentCount / $totalRecords) * 100, 1) : 0;

        // 2. Classroom-by-Classroom Summary
        $classrooms = Classroom::with(['ageGroup'])->where('status', 'active')->orderBy('name_ar')->get();
        $classroomSummaries = [];

        foreach ($classrooms as $cls) {
            $clsAttQuery = ChildAttendance::where('classroom_id', $cls->id)
                ->whereDate('attendance_date', '>=', $dateFrom)
                ->whereDate('attendance_date', '<=', $dateTo);

            $clsTotal = (clone $clsAttQuery)->count();
            $clsPresent = (clone $clsAttQuery)->whereIn('status', ['present', 'late'])->count();
            $clsAbsent = (clone $clsAttQuery)->where('status', 'absent')->count();
            $clsExcused = (clone $clsAttQuery)->whereIn('status', ['excused', 'sick'])->count();

            $clsRate = $clsTotal > 0 ? round(($clsPresent / $clsTotal) * 100, 1) : 0;

            $classroomSummaries[] = [
                'classroom'    => $cls,
                'total'        => $clsTotal,
                'present'      => $clsPresent,
                'absent'       => $clsAbsent,
                'excused'      => $clsExcused,
                'present_rate' => $clsRate,
            ];
        }

        // 3. Students Currently Checked-In (Active Visits) Today
        $activeVisits = ChildAttendance::with(['child', 'classroom', 'checkInBy'])
            ->whereDate('attendance_date', now()->toDateString())
            ->whereIn('status', ['present', 'late'])
            ->whereNull('check_out_time')
            ->get();

        $this->otherData([
            'dateFrom'           => $dateFrom,
            'dateTo'             => $dateTo,
            'classroomId'        => $classroomId,
            'classrooms'         => $classrooms->pluck('name_ar', 'id')->toArray(),
            'totalRecords'       => $totalRecords,
            'presentCount'       => $presentCount,
            'lateCount'          => $lateCount,
            'absentCount'        => $absentCount,
            'excusedCount'       => $excusedCount,
            'presentRate'        => $presentRate,
            'absentRate'         => $absentRate,
            'classroomSummaries' => $classroomSummaries,
            'activeVisits'       => $activeVisits,
        ]);

        return $this->retunData;
    }

    /**
     * Find active/eligible enrollment for a child on a given date
     */
    public function findEligibleEnrollment($childId, $date, $academicYearId = null): ?Enrollment
    {
        $query = Enrollment::where('child_id', $childId)
            ->where('status', '!=', 'cancelled')
            ->whereDate('enrollment_date', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('end_date')
                  ->orWhereDate('end_date', '>=', $date);
            });

        if ($academicYearId) {
            $query->where('academic_year_id', $academicYearId);
        }

        return $query->latest('id')->first();
    }

    public function getStatusList(): array
    {
        return [
            'present' => __('Present'),
            'late'    => __('Late'),
            'absent'  => __('Absent'),
            'excused' => __('Excused'),
            'sick'    => __('Sick'),
        ];
    }
}
