<?php

namespace App\Services;

use App\Http\Requests\ClassroomFormRequest;
use App\Models\AgeGroup;
use App\Models\Classroom;
use App\Repositories\Classroom\ClassroomRepository;
use Datatables;
use Illuminate\Support\Facades\DB;

class ClassroomService extends BaseService
{
    protected $classroom_repository;

    public function __construct(ClassroomRepository $classroom_repository)
    {
        parent::__construct();
        $this->classroom_repository = $classroom_repository;
    }

    public function loadViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Classrooms List');
        $this->tableColumns([
            __('ID'),
            __('Classroom Name'),
            __('Room / Code'),
            __('Age Group'),
            __('Capacity'),
            __('Enrolled'),
            __('Available Seats'),
            __('Status'),
            __('Action')
        ]);

        $this->jsColumns([
            'id'              => 'classrooms.id',
            'name'            => 'classrooms.name_ar',
            'room_number'     => 'classrooms.room_number',
            'age_group'       => 'age_groups.name_ar',
            'capacity'        => 'classrooms.capacity',
            'enrolled_count'  => 'active_enrolled_count',
            'available_seats' => 'available_seats',
            'status'          => 'classrooms.status',
            'action'          => 'action'
        ]);

        $this->breadcrumb('Classrooms', 'system.classroom.index');
        $this->addButton('system.classroom.create');
        $this->filterIgnoreColumns(['available_seats', 'action']);

        $this->otherData([
            'statuses'  => $this->getStatusList(),
            'ageGroups' => AgeGroup::where('status', 'active')->get()->pluck('full_name', 'id')->toArray(),
        ]);

        return $this->retunData;
    }

    public function loadDataTableData()
    {
        $query = $this->classroom_repository->getDataTableQuery();

        if (request()->filled('name')) {
            $term = request('name');
            $query->where(function ($q) use ($term) {
                $q->where('classrooms.name_ar', 'like', "%{$term}%")
                  ->orWhere('classrooms.name_en', 'like', "%{$term}%")
                  ->orWhere('classrooms.room_number', 'like', "%{$term}%");
            });
        }

        if (request()->filled('status')) {
            $query->where('classrooms.status', request('status'));
        }

        if (request()->filled('age_group_id')) {
            $query->where('classrooms.age_group_id', request('age_group_id'));
        }

        return Datatables::eloquent($query)
            ->addColumn('id', '{{$id}}')
            ->addColumn('name', function ($data) {
                $ar = e($data->name_ar);
                $en = e($data->name_en);
                $html = '<div class="d-flex flex-column">';
                $html .= '<span class="text-dark fw-bolder text-hover-primary fs-6">' . $ar . '</span>';
                if ($en && $en !== $ar) {
                    $html .= '<span class="text-muted fs-8">' . $en . '</span>';
                }
                $html .= '</div>';
                return datatable_links('system.classroom.show', route('system.classroom.show', $data->id), $html);
            })
            ->editColumn('room_number', function ($data) {
                return $data->room_number ? '<span class="badge badge-light-dark fw-bold">' . e($data->room_number) . '</span>' : '--';
            })
            ->addColumn('age_group', function ($data) {
                return $data->ageGroup ? e($data->ageGroup->full_name) : '--';
            })
            ->editColumn('capacity', function ($data) {
                return '<span class="badge badge-light-secondary fw-bolder fs-7">' . $data->capacity . ' ' . __('seats') . '</span>';
            })
            ->addColumn('enrolled_count', function ($data) {
                $count = $data->active_enrolled_count ?? $data->current_enrolled_count;
                return '<span class="badge badge-light-primary fw-bolder fs-7">' . $count . ' ' . __('Children') . '</span>';
            })
            ->addColumn('available_seats', function ($data) {
                $count = $data->active_enrolled_count ?? $data->current_enrolled_count;
                $avail = max(0, $data->capacity - $count);
                if ($avail <= 0) {
                    return '<span class="badge badge-light-danger fw-bolder">' . __('Classroom Full') . '</span>';
                }
                if ($avail <= 3) {
                    return '<span class="badge badge-light-warning fw-bolder">' . $avail . ' ' . __('seats left') . '</span>';
                }
                return '<span class="badge badge-light-success fw-bolder">' . $avail . ' ' . __('available') . '</span>';
            })
            ->editColumn('status', function ($data) {
                if ($data->status === 'active') {
                    return '<span class="badge badge-light-success fw-bold">' . __('Active') . '</span>';
                }
                return '<span class="badge badge-light-danger fw-bold">' . __('Inactive') . '</span>';
            })
            ->editColumn('action', function ($data) {
                $this->actionButtons(datatable_menu_show(route('system.classroom.show', $data->id), 'system.classroom.show'));
                $this->actionButtons(datatable_menu_edit(route('system.classroom.edit', $data->id), 'system.classroom.edit'));
                $this->actionButtons(datatable_menu_delete(route('system.classroom.destroy', $data->id), 'system.classroom.destroy', $data->id));
                return $this->actionButtonsRender($this->classroom_repository->modelPath(), $data->id);
            })
            ->escapeColumns([])
            ->make(true);
    }

    public function create(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Add New Classroom');
        $this->breadcrumb('Classrooms', 'system.classroom.index');

        $this->otherData([
            'statuses'  => $this->getStatusList(),
            'ageGroups' => AgeGroup::where('status', 'active')->get()->pluck('full_name', 'id')->toArray(),
        ]);

        return $this->retunData;
    }

    public function edit($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $classroom = $this->classroom_repository->findWithDetails($id);

        $this->pageTitle(__('Edit Classroom: :name', ['name' => $classroom->full_name]));
        $this->breadcrumb('Classrooms', 'system.classroom.index');

        $this->otherData([
            'result'    => $classroom,
            'statuses'  => $this->getStatusList(),
            'ageGroups' => AgeGroup::where('status', 'active')->get()->pluck('full_name', 'id')->toArray(),
        ]);

        return $this->retunData;
    }

    public function findById($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $classroom = $this->classroom_repository->findWithDetails($id);

        $this->pageTitle($classroom->full_name);
        $this->breadcrumb('Classrooms', 'system.classroom.index');

        $this->otherData([
            'result'            => $classroom,
            'activeEnrollments' => $classroom->activeEnrollments,
            'allEnrollments'    => $classroom->enrollments,
        ]);

        return $this->retunData;
    }

    public function store(ClassroomFormRequest $request)
    {
        DB::beginTransaction();
        try {
            $classroom = Classroom::create($request->validated());
            DB::commit();
            return $classroom;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function update(ClassroomFormRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $classroom = $this->classroom_repository->find($id);
            $classroom->update($request->validated());
            DB::commit();
            return $classroom;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $classroom = $this->classroom_repository->find($id);

            // Block deletion if active enrollments currently occupy this classroom
            $activeCount = $classroom->activeEnrollments()->count();
            if ($activeCount > 0) {
                return [
                    'status'  => false,
                    'message' => __('Cannot delete classroom while it has :count active enrolled children. Please transfer them or mark them completed first.', ['count' => $activeCount]),
                ];
            }

            $classroom->delete(); // Soft delete
            DB::commit();
            return [
                'status'  => true,
                'message' => __('Classroom deleted successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to delete classroom.'),
            ];
        }
    }

    public function getStatusList(): array
    {
        return [
            'active'   => __('Active'),
            'inactive' => __('Inactive'),
        ];
    }
}
