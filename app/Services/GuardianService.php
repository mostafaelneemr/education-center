<?php

namespace App\Services;

use App\Http\Requests\GuardianFormRequest;
use App\Models\Child;
use App\Models\ChildGuardian;
use App\Models\Guardian;
use App\Repositories\Child\ChildRepository;
use App\Repositories\Guardian\GuardianRepository;
use Datatables;
use Illuminate\Support\Facades\DB;

class GuardianService extends BaseService
{
    protected $guardian_repository;
    protected $child_repository;

    public function __construct(GuardianRepository $guardian_repository, ChildRepository $child_repository)
    {
        parent::__construct();
        $this->guardian_repository = $guardian_repository;
        $this->child_repository = $child_repository;
    }

    public function loadViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Guardians List');
        $this->tableColumns([
            __('ID'),
            __('Guardian Name'),
            __('Primary Phone'),
            __('Email'),
            __('National ID / Iqama'),
            __('Children'),
            __('Status'),
            __('Action')
        ]);

        $this->jsColumns([
            'id'             => 'guardians.id',
            'name'           => 'guardians.first_name_ar',
            'phone_primary'  => 'guardians.phone_primary',
            'email'          => 'guardians.email',
            'national_id'    => 'guardians.national_id_or_iqama',
            'children_count' => 'children_count',
            'status'         => 'guardians.status',
            'action'         => 'action'
        ]);

        $this->breadcrumb('Guardians', 'system.guardian.index');
        $this->addButton('system.guardian.create');
        $this->filterIgnoreColumns(['children_count', 'action']);

        $this->otherData([
            'statuses' => $this->getStatusList(),
        ]);

        return $this->retunData;
    }

    public function loadDataTableData()
    {
        $query = $this->guardian_repository->getDataTableQuery();

        if (request()->filled('name')) {
            $term = request('name');
            $query->where(function ($q) use ($term) {
                $q->where('guardians.first_name_ar', 'like', "%{$term}%")
                  ->orWhere('guardians.last_name_ar', 'like', "%{$term}%")
                  ->orWhere('guardians.first_name_en', 'like', "%{$term}%")
                  ->orWhere('guardians.last_name_en', 'like', "%{$term}%");
            });
        }

        if (request()->filled('phone')) {
            $phone = request('phone');
            $query->where(function ($q) use ($phone) {
                $q->where('guardians.phone_primary', 'like', "%{$phone}%")
                  ->orWhere('guardians.phone_secondary', 'like', "%{$phone}%");
            });
        }

        if (request()->filled('national_id')) {
            $query->where('guardians.national_id_or_iqama', 'like', '%' . request('national_id') . '%');
        }

        if (request()->filled('email')) {
            $query->where('guardians.email', 'like', '%' . request('email') . '%');
        }

        if (request()->filled('status')) {
            $query->where('guardians.status', request('status'));
        }

        return Datatables::eloquent($query)
            ->addColumn('id', '{{$id}}')
            ->addColumn('name', function ($data) {
                $ar = e($data->full_name_ar);
                $en = e($data->full_name_en);
                $html = '<div class="d-flex flex-column">';
                $html .= '<span class="text-dark fw-bolder text-hover-primary fs-6">' . $ar . '</span>';
                if ($en && $en !== $ar) {
                    $html .= '<span class="text-muted fs-8">' . $en . '</span>';
                }
                $html .= '</div>';
                return datatable_links('system.guardian.show', route('system.guardian.show', $data->id), $html);
            })
            ->editColumn('phone_primary', function ($data) {
                return '<a href="tel:' . e($data->phone_primary) . '" class="text-gray-800 text-hover-primary" dir="ltr"><i class="fa fa-phone me-1 text-primary"></i>' . e($data->phone_primary) . '</a>';
            })
            ->editColumn('email', function ($data) {
                if ($data->email) {
                    return '<a href="mailto:' . e($data->email) . '" class="text-gray-600 text-hover-primary">' . e($data->email) . '</a>';
                }
                return '<span class="text-muted fs-8">--</span>';
            })
            ->addColumn('national_id', function ($data) {
                return $data->national_id_or_iqama ? '<span class="badge badge-light-secondary">' . e($data->national_id_or_iqama) . '</span>' : '--';
            })
            ->addColumn('children_count', function ($data) {
                $count = $data->children_count ?? $data->children()->count();
                return '<span class="badge badge-light-primary fw-bolder">' . $count . ' ' . __('Children') . '</span>';
            })
            ->editColumn('status', function ($data) {
                if ($data->status === 'active') {
                    return '<span class="badge badge-light-success fw-bold">' . __('Active') . '</span>';
                }
                return '<span class="badge badge-light-danger fw-bold">' . __('Inactive') . '</span>';
            })
            ->editColumn('action', function ($data) {
                $this->actionButtons(datatable_menu_show(route('system.guardian.show', $data->id), 'system.guardian.show'));
                $this->actionButtons(datatable_menu_edit(route('system.guardian.edit', $data->id), 'system.guardian.edit'));
                $this->actionButtons(datatable_menu_delete(route('system.guardian.destroy', $data->id), 'system.guardian.destroy', $data->id));
                return $this->actionButtonsRender($this->guardian_repository->modelPath(), $data->id);
            })
            ->escapeColumns([])
            ->make(true);
    }

    public function create(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Add New Guardian');
        $this->breadcrumb('Guardians', 'system.guardian.index');

        $this->otherData([
            'statuses'  => $this->getStatusList(),
            'languages' => [
                'ar' => __('Arabic'),
                'en' => __('English'),
            ],
        ]);

        return $this->retunData;
    }

    public function edit($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $guardian = $this->guardian_repository->findWithDetails($id);

        $this->pageTitle(__('Edit Guardian: :name', ['name' => $guardian->full_name]));
        $this->breadcrumb('Guardians', 'system.guardian.index');

        $this->otherData([
            'result'    => $guardian,
            'statuses'  => $this->getStatusList(),
            'languages' => [
                'ar' => __('Arabic'),
                'en' => __('English'),
            ],
        ]);

        return $this->retunData;
    }

    public function findById($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $guardian = $this->guardian_repository->findWithDetails($id);

        $this->pageTitle($guardian->full_name);
        $this->breadcrumb('Guardians', 'system.guardian.index');

        // Available children not yet assigned to this guardian
        $assignedChildIds = $guardian->children->pluck('id')->toArray();
        $availableChildren = Child::whereNotIn('id', $assignedChildIds)
            ->get()
            ->pluck('full_name', 'id')
            ->toArray();

        $this->otherData([
            'result'            => $guardian,
            'children'          => $guardian->children,
            'availableChildren' => $availableChildren,
            'relationships'     => (new ChildService($this->child_repository, $this->guardian_repository))->getRelationshipList(),
        ]);

        return $this->retunData;
    }

    public function store(GuardianFormRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();
            $data['first_name_en'] = $data['first_name_en'] ?? '';
            $data['last_name_en'] = $data['last_name_en'] ?? '';
            $guardian = Guardian::create($data);
            DB::commit();
            return $guardian;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function update(GuardianFormRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $guardian = $this->guardian_repository->find($id);
            $data = $request->validated();
            $data['first_name_en'] = $data['first_name_en'] ?? '';
            $data['last_name_en'] = $data['last_name_en'] ?? '';
            $guardian->update($data);
            DB::commit();
            return $guardian;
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
            $guardian = $this->guardian_repository->find($id);
            $guardian->delete(); // Soft delete
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function assignChild($guardianId, array $data)
    {
        DB::beginTransaction();
        try {
            $childId = $data['child_id'];
            $isPrimary = !empty($data['is_primary']);

            if ($isPrimary) {
                // If setting this guardian as primary for this child, reset other guardians
                ChildGuardian::where('child_id', $childId)->update(['is_primary' => false]);
            }

            ChildGuardian::updateOrCreate(
                [
                    'child_id'    => $childId,
                    'guardian_id' => $guardianId,
                ],
                [
                    'relationship'         => $data['relationship'] ?? 'father',
                    'is_primary'           => $isPrimary,
                    'is_financial_sponsor' => !empty($data['is_financial_sponsor']),
                    'can_pickup'           => isset($data['can_pickup']) ? (bool)$data['can_pickup'] : true,
                    'can_access_portal'    => isset($data['can_access_portal']) ? (bool)$data['can_access_portal'] : true,
                ]
            );

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function removeChild($guardianId, $childId)
    {
        DB::beginTransaction();
        try {
            ChildGuardian::where('guardian_id', $guardianId)
                ->where('child_id', $childId)
                ->delete();

            // If no primary guardian remains for this child and others exist, promote the first
            $remaining = ChildGuardian::where('child_id', $childId)->get();
            if ($remaining->isNotEmpty() && !$remaining->contains('is_primary', true)) {
                $remaining->first()->update(['is_primary' => true]);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function search(string $term = '')
    {
        return Guardian::query()
            ->where(function ($q) use ($term) {
                $q->where('first_name_ar', 'like', "%{$term}%")
                  ->orWhere('last_name_ar', 'like', "%{$term}%")
                  ->orWhere('first_name_en', 'like', "%{$term}%")
                  ->orWhere('last_name_en', 'like', "%{$term}%")
                  ->orWhere('phone_primary', 'like', "%{$term}%")
                  ->orWhere('national_id_or_iqama', 'like', "%{$term}%");
            })
            ->limit(20)
            ->get()
            ->map(function ($g) {
                return [
                    'id'   => $g->id,
                    'text' => $g->full_name . ' (' . $g->phone_primary . ')',
                ];
            });
    }

    public function getStatusList(): array
    {
        return [
            'active'   => __('Active'),
            'inactive' => __('Inactive'),
        ];
    }
}
