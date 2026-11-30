<?php

namespace App\Services;

use App\Http\Requests\ClassroomTransferFormRequest;
use App\Http\Requests\EnrollmentFormRequest;
use App\Models\AcademicYear;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Repositories\Enrollment\EnrollmentRepository;
use Datatables;
use Illuminate\Support\Facades\DB;

class EnrollmentService extends BaseService
{
    protected $enrollment_repository;

    public function __construct(EnrollmentRepository $enrollment_repository)
    {
        parent::__construct();
        $this->enrollment_repository = $enrollment_repository;
    }

    public function loadViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Enrollments List');
        $this->tableColumns([
            __('ID'),
            __('Reference Code'),
            __('Child Name'),
            __('Classroom'),
            __('Academic Year'),
            __('Enrollment Date'),
            __('Expected End Date'),
            __('Status'),
            __('Action')
        ]);

        $this->jsColumns([
            'id'              => 'enrollments.id',
            'enrollment_code' => 'enrollments.enrollment_code',
            'child_name'      => 'children.first_name_ar',
            'classroom_name'  => 'classrooms.name_ar',
            'academic_year'   => 'academic_years.name_ar',
            'enrollment_date' => 'enrollments.enrollment_date',
            'end_date'        => 'enrollments.end_date',
            'status'          => 'enrollments.status',
            'action'          => 'action'
        ]);

        $this->breadcrumb('Enrollments', 'system.enrollment.index');
        $this->addButton('system.enrollment.create');
        $this->filterIgnoreColumns(['action']);

        $classrooms = Classroom::where('status', 'active')->with('ageGroup')->get()->mapWithKeys(function ($c) {
            $avail = max(0, $c->capacity - $c->activeEnrollments()->count());
            return [$c->id => "{$c->full_name} ({$avail} " . __('seats available') . ")"];
        })->toArray();

        $this->otherData([
            'statuses'         => $this->getStatusList(),
            'classrooms'       => $classrooms,
            'academicYears'    => AcademicYear::all()->pluck('full_name', 'id')->toArray(),
            'gradeLevels'      => \App\Models\GradeLevel::where('is_active', true)->get()->pluck('full_name', 'id')->toArray(),
            'curriculumTracks' => \App\Models\CurriculumTrack::where('is_active', true)->get()->pluck('full_name', 'id')->toArray(),
        ]);

        return $this->retunData;
    }

    public function loadDataTableData()
    {
        $query = $this->enrollment_repository->getDataTableQuery()
            ->select('enrollments.*')
            ->join('children', 'children.id', '=', 'enrollments.child_id')
            ->join('classrooms', 'classrooms.id', '=', 'enrollments.classroom_id')
            ->leftJoin('academic_years', 'academic_years.id', '=', 'enrollments.academic_year_id')
            ->leftJoin('grade_levels', 'grade_levels.id', '=', 'enrollments.grade_level_id');

        if (request()->filled('search_term')) {
            $term = request('search_term');
            $query->where(function ($q) use ($term) {
                $q->where('enrollments.enrollment_code', 'like', "%{$term}%")
                  ->orWhere('children.first_name_ar', 'like', "%{$term}%")
                  ->orWhere('children.last_name_ar', 'like', "%{$term}%")
                  ->orWhere('children.first_name_en', 'like', "%{$term}%")
                  ->orWhere('children.last_name_en', 'like', "%{$term}%")
                  ->orWhere('children.student_code', 'like', "%{$term}%");
            });
        }

        if (request()->filled('classroom_id')) {
            $query->where('enrollments.classroom_id', request('classroom_id'));
        }

        if (request()->filled('child_id')) {
            $query->where('enrollments.child_id', request('child_id'));
        }

        if (request()->filled('academic_year_id')) {
            $query->where('enrollments.academic_year_id', request('academic_year_id'));
        }

        if (request()->filled('grade_level_id')) {
            $query->where('enrollments.grade_level_id', request('grade_level_id'));
        }

        if (request()->filled('curriculum_track_id')) {
            $query->where('enrollments.curriculum_track_id', request('curriculum_track_id'));
        }

        if (request()->filled('status')) {
            $query->where('enrollments.status', request('status'));
        }

        if (request()->filled('date_from')) {
            $query->whereDate('enrollments.enrollment_date', '>=', request('date_from'));
        }

        if (request()->filled('date_to')) {
            $query->whereDate('enrollments.enrollment_date', '<=', request('date_to'));
        }

        return Datatables::eloquent($query)
            ->addColumn('id', '{{$id}}')
            ->editColumn('enrollment_code', function ($data) {
                $code = e($data->enrollment_code ?? ('#' . $data->id));
                $html = '<span class="badge badge-light-primary fw-bolder fs-7 font-monospace">' . $code . '</span>';
                return datatable_links('system.enrollment.show', route('system.enrollment.show', $data->id), $html);
            })
            ->addColumn('child_name', function ($data) {
                if (!$data->child) {
                    return '--';
                }
                $photo = $data->child->photo_asset;
                $name = e($data->child->full_name);
                $html = '<div class="d-flex align-items-center">';
                $html .= '<div class="symbol symbol-35px symbol-circle me-3">';
                $html .= '<img src="' . $photo . '" alt="' . $name . '" />';
                $html .= '</div>';
                $html .= '<div class="d-flex flex-column">';
                $html .= '<span class="text-dark fw-bolder text-hover-primary fs-6">' . $name . '</span>';
                $html .= '<span class="text-muted fs-8">' . e($data->child->age_formatted) . '</span>';
                $html .= '</div>';
                $html .= '</div>';
                return datatable_links('system.child.show', route('system.child.show', $data->child_id), $html);
            })
            ->addColumn('classroom_name', function ($data) {
                if (!$data->classroom) {
                    return '--';
                }
                $name = e($data->classroom->full_name);
                $room = $data->classroom->room_number ? ' <span class="badge badge-light-dark fs-8">' . e($data->classroom->room_number) . '</span>' : '';
                return '<a href="' . route('system.classroom.show', $data->classroom_id) . '" class="text-dark fw-bolder text-hover-primary">' . $name . '</a>' . $room;
            })
            ->addColumn('academic_year', function ($data) {
                return $data->academicYear ? e($data->academicYear->full_name) : '--';
            })
            ->editColumn('enrollment_date', function ($data) {
                return $data->enrollment_date ? $data->enrollment_date->format('Y-m-d') : '--';
            })
            ->editColumn('end_date', function ($data) {
                return $data->end_date ? $data->end_date->format('Y-m-d') : '<span class="text-muted">--</span>';
            })
            ->editColumn('status', function ($data) {
                switch ($data->status) {
                    case 'active':
                        return '<span class="badge badge-light-success fw-bold">' . __('Active') . '</span>';
                    case 'pending':
                        return '<span class="badge badge-light-warning fw-bold">' . __('Pending') . '</span>';
                    case 'completed':
                        return '<span class="badge badge-light-primary fw-bold">' . __('Completed') . '</span>';
                    case 'transferred':
                        return '<span class="badge badge-light-secondary fw-bold">' . __('Transferred') . '</span>';
                    case 'cancelled':
                        return '<span class="badge badge-light-danger fw-bold">' . __('Cancelled') . '</span>';
                    case 'withdrawn':
                        return '<span class="badge badge-light-dark fw-bold">' . __('Withdrawn') . '</span>';
                    default:
                        return '<span class="badge badge-light fw-bold">' . e($data->status) . '</span>';
                }
            })
            ->editColumn('action', function ($data) {
                $this->actionButtons(datatable_menu_show(route('system.enrollment.show', $data->id), 'system.enrollment.show'));
                $this->actionButtons(datatable_menu_edit(route('system.enrollment.edit', $data->id), 'system.enrollment.edit'));

                if ($data->status === 'active') {
                    $this->actionButtons(datatable_menu_link(
                        'javascript:openTransferModal(' . $data->id . ', ' . json_encode($data->classroom ? $data->classroom->full_name : '') . ', ' . $data->classroom_id . ');',
                        'system.enrollment.transfer',
                        __('Transfer Classroom')
                    ));
                }

                if (in_array($data->status, ['active', 'pending'])) {
                    $this->actionButtons(datatable_menu_link(
                        'javascript:cancelEnrollment(' . $data->id . ', ' . json_encode($data->enrollment_code) . ');',
                        'system.enrollment.cancel',
                        __('Cancel Enrollment')
                    ));
                }

                $this->actionButtons(datatable_menu_delete(route('system.enrollment.destroy', $data->id), 'system.enrollment.destroy', $data->id));
                return $this->actionButtonsRender($this->enrollment_repository->modelPath(), $data->id);
            })
            ->escapeColumns([])
            ->make(true);
    }

    public function create($preselectedChildId = null): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Enroll Child');
        $this->breadcrumb('Enrollments', 'system.enrollment.index');

        $children = Child::whereIn('status', ['registered', 'inquiry', 'enrolled'])
            ->orderBy('first_name_ar')
            ->get()
            ->mapWithKeys(function ($child) {
                return [$child->id => "{$child->full_name} ({$child->age_formatted}) - [" . __($child->status) . "]"];
            })->toArray();

        $classrooms = Classroom::where('status', 'active')
            ->with(['ageGroup', 'activeEnrollments'])
            ->get()
            ->mapWithKeys(function ($c) {
                $count = $c->activeEnrollments->count();
                $avail = max(0, $c->capacity - $count);
                $label = "{$c->full_name} - [{$avail}/{$c->capacity} " . __('seats available') . "]";
                return [$c->id => $label];
            })->toArray();

        $academicYears = AcademicYear::all()->pluck('full_name', 'id')->toArray();
        $academicYears = AcademicYear::all()->pluck('full_name', 'id')->toArray();
        $currentYear = AcademicYear::current() ?? AcademicYear::where('is_active', true)->first();

        $this->otherData([
            'children'             => $children,
            'classrooms'           => $classrooms,
            'academicYears'        => $academicYears,
            'currentYearId'        => $currentYear ? $currentYear->id : null,
            'gradeLevels'          => \App\Models\GradeLevel::where('is_active', true)->get()->pluck('full_name', 'id')->toArray(),
            'curriculumTracks'     => \App\Models\CurriculumTrack::where('is_active', true)->get()->pluck('full_name', 'id')->toArray(),
            'statuses'             => $this->getStatusList(),
            'preselectedChildId'   => $preselectedChildId,
        ]);

        return $this->retunData;
    }

    public function store(EnrollmentFormRequest $request)
    {
        DB::beginTransaction();
        try {
            // Concurrency protection: lock classroom row
            $classroom = Classroom::where('id', $request->classroom_id)->lockForUpdate()->firstOrFail();

            if ($classroom->status !== 'active') {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Selected classroom is inactive and cannot accept enrollments.'),
                ];
            }

            $data = $request->validated();

            // Academic Year resolution
            $academicYearId = $request->academic_year_id;
            if (!$academicYearId) {
                $currentYear = AcademicYear::current();
                if (!$currentYear) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('No active academic year is configured for new enrollments.'),
                    ];
                }
                $academicYearId = $currentYear->id;
            }
            $data['academic_year_id'] = $academicYearId;

            if ($request->status === 'active') {
                // Lock and count active enrollments in classroom
                $activeCount = Enrollment::where('classroom_id', $classroom->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->count();

                if ($activeCount >= $classroom->capacity) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Classroom ":name" is already at maximum capacity (:capacity seats). Available seats: 0.', [
                            'name'     => $classroom->full_name,
                            'capacity' => $classroom->capacity,
                        ]),
                    ];
                }

                // Check for existing active enrollment in this academic year
                $existingActive = Enrollment::where('child_id', $request->child_id)
                    ->where('academic_year_id', $academicYearId)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if ($existingActive) {
                    DB::rollBack();
                    $activeClassroomName = $existingActive->classroom ? $existingActive->classroom->full_name : '#' . $existingActive->classroom_id;
                    return [
                        'status'  => false,
                        'message' => __('Child already has an active enrollment (:code) in this academic year (classroom ":classroom"). Please complete, cancel, or transfer the existing enrollment first.', [
                            'code'      => $existingActive->enrollment_code,
                            'classroom' => $activeClassroomName,
                        ]),
                    ];
                }
            }

            $data['enrollment_code'] = Enrollment::generateUniqueCode();
            $data['created_by_user_id'] = auth()->id();

            $enrollment = Enrollment::create($data);

            if ($enrollment->status === 'active') {
                $child = Child::find($request->child_id);
                if ($child && $child->status !== 'enrolled') {
                    $child->update(['status' => 'enrolled']);
                }
            }

            DB::commit();
            return [
                'status'  => true,
                'data'    => $enrollment,
                'message' => __('Child enrolled successfully with reference code: :code', ['code' => $enrollment->enrollment_code]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('An error occurred while creating the enrollment: ') . $e->getMessage(),
            ];
        }
    }

    public function edit($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $enrollment = $this->enrollment_repository->findWithDetails($id);

        $this->pageTitle(__('Edit Enrollment: :code', ['code' => $enrollment->enrollment_code ?? '#' . $enrollment->id]));
        $this->breadcrumb('Enrollments', 'system.enrollment.index');

        $children = Child::orderBy('first_name_ar')->get()->mapWithKeys(function ($child) {
            return [$child->id => "{$child->full_name} ({$child->age_formatted})"];
        })->toArray();

        $classrooms = Classroom::with(['ageGroup', 'activeEnrollments'])->get()->mapWithKeys(function ($c) {
            $count = $c->activeEnrollments->count();
            $avail = max(0, $c->capacity - $count);
            return [$c->id => "{$c->full_name} - [{$avail}/{$c->capacity} " . __('seats available') . "]"];
        })->toArray();

        $this->otherData([
            'result'           => $enrollment,
            'children'         => $children,
            'classrooms'       => $classrooms,
            'academicYears'    => AcademicYear::all()->pluck('full_name', 'id')->toArray(),
            'gradeLevels'      => \App\Models\GradeLevel::where('is_active', true)->get()->pluck('full_name', 'id')->toArray(),
            'curriculumTracks' => \App\Models\CurriculumTrack::where('is_active', true)->get()->pluck('full_name', 'id')->toArray(),
            'statuses'         => $this->getStatusList(),
        ]);

        return $this->retunData;
    }

    public function update(EnrollmentFormRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $enrollment = Enrollment::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($request->status === 'active') {
                $targetClassroomId = $request->classroom_id;
                $classroom = Classroom::where('id', $targetClassroomId)->lockForUpdate()->firstOrFail();

                if ($classroom->status !== 'active') {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Selected classroom is inactive.'),
                    ];
                }

                // If classroom is changed or enrollment previously wasn't active, verify capacity
                if ($enrollment->classroom_id != $targetClassroomId || $enrollment->status !== 'active') {
                    $activeCount = Enrollment::where('classroom_id', $targetClassroomId)
                        ->where('status', 'active')
                        ->where('id', '!=', $enrollment->id)
                        ->lockForUpdate()
                        ->count();

                    if ($activeCount >= $classroom->capacity) {
                        DB::rollBack();
                        return [
                            'status'  => false,
                            'message' => __('Classroom ":name" has reached maximum capacity (:capacity seats).', [
                                'name'     => $classroom->full_name,
                                'capacity' => $classroom->capacity,
                            ]),
                        ];
                    }
                }

                // Check active enrollments for child excluding this record
                $otherActive = Enrollment::where('child_id', $request->child_id)
                    ->where('status', 'active')
                    ->where('id', '!=', $enrollment->id)
                    ->lockForUpdate()
                    ->first();

                if ($otherActive) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Child already has another active enrollment (:code).', [
                            'code' => $otherActive->enrollment_code,
                        ]),
                    ];
                }
            }

            $wasActive = $enrollment->status === 'active';
            $enrollment->update($request->validated());
            $nowActive = $enrollment->status === 'active';

            // Sync child status
            $child = Child::find($enrollment->child_id);
            if ($child) {
                if ($nowActive && $child->status !== 'enrolled') {
                    $child->update(['status' => 'enrolled']);
                } elseif ($wasActive && !$nowActive) {
                    $hasAnyActive = Enrollment::where('child_id', $child->id)->where('status', 'active')->exists();
                    if (!$hasAnyActive && $child->status === 'enrolled') {
                        $child->update(['status' => 'registered']);
                    }
                }
            }

            DB::commit();
            return [
                'status'  => true,
                'data'    => $enrollment,
                'message' => __('Enrollment updated successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('An error occurred while updating the enrollment: ') . $e->getMessage(),
            ];
        }
    }

    public function findById($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $enrollment = $this->enrollment_repository->findWithDetails($id);

        $this->pageTitle(__('Enrollment Details') . ': ' . ($enrollment->enrollment_code ?? '#' . $enrollment->id));
        $this->breadcrumb('Enrollments', 'system.enrollment.index');

        // Other enrollments of this child for history
        $childHistory = Enrollment::where('child_id', $enrollment->child_id)
            ->where('id', '!=', $enrollment->id)
            ->with(['classroom', 'academicYear'])
            ->orderBy('id', 'desc')
            ->get();

        $activeClassrooms = Classroom::where('status', 'active')
            ->where('id', '!=', $enrollment->classroom_id)
            ->with('ageGroup')
            ->get();

        $this->otherData([
            'result'           => $enrollment,
            'childHistory'     => $childHistory,
            'activeClassrooms' => $activeClassrooms,
        ]);

        return $this->retunData;
    }

    public function transfer(ClassroomTransferFormRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $enrollment = Enrollment::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($enrollment->status !== 'active') {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Only active enrollments can be transferred to another classroom.'),
                ];
            }

            if ($enrollment->classroom_id == $request->new_classroom_id) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('The selected destination classroom is the same as the child\'s current classroom.'),
                ];
            }

            // Lock destination classroom
            $newClassroom = Classroom::where('id', $request->new_classroom_id)->lockForUpdate()->firstOrFail();

            if ($newClassroom->status !== 'active') {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Destination classroom is inactive and cannot accept transfers.'),
                ];
            }

            // Check capacity in destination classroom
            $activeCountInNew = Enrollment::where('classroom_id', $newClassroom->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->count();

            if ($activeCountInNew >= $newClassroom->capacity) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Destination classroom ":name" is at full capacity (:capacity seats). Transfer cannot be completed.', [
                        'name'     => $newClassroom->full_name,
                        'capacity' => $newClassroom->capacity,
                    ]),
                ];
            }

            $transferDate = $request->transfer_date;
            $oldClassroomName = $enrollment->classroom ? $enrollment->classroom->full_name : '#' . $enrollment->classroom_id;

            // 1. Close current enrollment with 'transferred' status
            $enrollment->status = 'transferred';
            $enrollment->end_date = $transferDate;
            $transferNote = " [Transferred to {$newClassroom->full_name} on {$transferDate}." . ($request->notes ? " Reason: {$request->notes}" : '') . "]";
            $enrollment->notes = trim(($enrollment->notes ?? '') . $transferNote);
            $enrollment->save();

            // 2. Create new active enrollment in destination classroom
            $newEnrollment = Enrollment::create([
                'enrollment_code'     => Enrollment::generateUniqueCode(),
                'child_id'            => $enrollment->child_id,
                'classroom_id'        => $newClassroom->id,
                'academic_year_id'    => $enrollment->academic_year_id,
                'grade_level_id'      => $enrollment->grade_level_id,
                'curriculum_track_id' => $enrollment->curriculum_track_id,
                'enrollment_date'     => $transferDate,
                'end_date'            => null,
                'status'              => 'active',
                'notes'               => "Transferred from {$oldClassroomName} (Ref: {$enrollment->enrollment_code}) on {$transferDate}." . ($request->notes ? " Notes: {$request->notes}" : ''),
                'created_by_user_id'  => auth()->id(),
            ]);

            DB::commit();

            return [
                'status'  => true,
                'data'    => $newEnrollment,
                'message' => __('Child successfully transferred to :new_classroom. New enrollment reference: :code', [
                    'new_classroom' => $newClassroom->full_name,
                    'code'          => $newEnrollment->enrollment_code,
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('An error occurred during classroom transfer: ') . $e->getMessage(),
            ];
        }
    }

    public function cancel($id, $reason = null)
    {
        DB::beginTransaction();
        try {
            $enrollment = Enrollment::where('id', $id)->lockForUpdate()->firstOrFail();

            if (!in_array($enrollment->status, ['active', 'pending'])) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Only active or pending enrollments can be cancelled.'),
                ];
            }

            $enrollment->status = 'cancelled';
            $enrollment->end_date = now()->toDateString();
            if ($reason) {
                $enrollment->notes = trim(($enrollment->notes ?? '') . " [Cancelled on " . now()->toDateString() . ": {$reason}]");
            }
            $enrollment->save();

            // If child has no other active enrollments, update child status to registered
            $child = Child::find($enrollment->child_id);
            if ($child) {
                $hasOtherActive = Enrollment::where('child_id', $child->id)
                    ->where('status', 'active')
                    ->where('id', '!=', $enrollment->id)
                    ->exists();

                if (!$hasOtherActive && $child->status === 'enrolled') {
                    $child->update(['status' => 'registered']);
                }
            }

            DB::commit();

            return [
                'status'  => true,
                'message' => __('Enrollment :code has been cancelled successfully.', ['code' => $enrollment->enrollment_code]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to cancel enrollment: ') . $e->getMessage(),
            ];
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $enrollment = $this->enrollment_repository->find($id);

            // Active enrollments should ideally be cancelled, not deleted
            if ($enrollment->status === 'active') {
                return [
                    'status'  => false,
                    'message' => __('Active enrollments cannot be deleted directly. Please cancel or complete the enrollment first to preserve audit history.'),
                ];
            }

            $enrollment->delete(); // Soft delete
            DB::commit();

            return [
                'status'  => true,
                'message' => __('Enrollment record removed successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to remove enrollment record.'),
            ];
        }
    }

    public function getStatusList(): array
    {
        return [
            'pending'     => __('Pending'),
            'active'      => __('Active'),
            'completed'   => __('Completed'),
            'transferred' => __('Transferred'),
            'cancelled'   => __('Cancelled'),
            'withdrawn'   => __('Withdrawn'),
        ];
    }
}
