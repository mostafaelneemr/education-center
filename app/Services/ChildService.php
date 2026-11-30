<?php

namespace App\Services;

use App\Http\Requests\ChildFormRequest;
use App\Models\Child;
use App\Models\ChildGuardian;
use App\Models\ChildHealthRecord;
use App\Repositories\Child\ChildRepository;
use App\Repositories\Guardian\GuardianRepository;
use Datatables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ChildService extends BaseService
{
    protected $child_repository;
    protected $guardian_repository;

    public function __construct(ChildRepository $child_repository, GuardianRepository $guardian_repository)
    {
        parent::__construct();
        $this->child_repository = $child_repository;
        $this->guardian_repository = $guardian_repository;
    }

    public function loadViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Students List');
        $this->tableColumns([
            __('ID'),
            __('Student Code'),
            __('Photo'),
            __('Student Name'),
            __('Gender'),
            __('Date of Birth'),
            __('Age'),
            __('Primary Guardian'),
            __('Status'),
            __('Admission Date'),
            __('Action')
        ]);

        $this->jsColumns([
            'id'               => 'children.id',
            'student_code'     => 'children.student_code',
            'photo'            => 'photo',
            'name'             => 'children.first_name_ar',
            'gender'           => 'children.gender',
            'dob'              => 'children.dob',
            'age'              => 'age',
            'primary_guardian' => 'primary_guardian',
            'status'           => 'children.status',
            'admission_date'   => 'children.admission_date',
            'action'           => 'action'
        ]);

        $this->breadcrumb('Students', 'system.child.index');
        $this->addButton('system.child.create');
        $this->filterIgnoreColumns(['photo', 'age', 'primary_guardian', 'action']);

        $this->otherData([
            'statuses'      => $this->getStatusList(),
            'genders'       => $this->getGenderList(),
            'bloodTypes'    => $this->getBloodTypeList(),
            'academicYears' => \App\Models\AcademicYear::all()->pluck('full_name', 'id')->toArray(),
            'gradeLevels'   => \App\Models\GradeLevel::where('is_active', true)->get()->pluck('full_name', 'id')->toArray(),
            'classrooms'    => \App\Models\Classroom::where('status', 'active')->get()->pluck('full_name', 'id')->toArray(),
        ]);

        return $this->retunData;
    }

    public function loadDataTableData()
    {
        $query = $this->child_repository->getDataTableQuery();

        if (request()->filled('name')) {
            $term = request('name');
            $query->where(function ($q) use ($term) {
                $q->where('children.first_name_ar', 'like', "%{$term}%")
                  ->orWhere('children.last_name_ar', 'like', "%{$term}%")
                  ->orWhere('children.first_name_en', 'like', "%{$term}%")
                  ->orWhere('children.last_name_en', 'like', "%{$term}%")
                  ->orWhere('children.second_name_ar', 'like', "%{$term}%")
                  ->orWhere('children.second_name_en', 'like', "%{$term}%")
                  ->orWhere('children.student_code', 'like', "%{$term}%")
                  ->orWhere('children.national_id_or_birth_cert_no', 'like', "%{$term}%")
                  ->orWhere('children.school_name', 'like', "%{$term}%")
                  ->orWhere('children.embassy_seating_number', 'like', "%{$term}%");
            });
        }

        if (request()->filled('student_code')) {
            $code = request('student_code');
            $query->where('children.student_code', 'like', "%{$code}%");
        }

        if (request()->filled('guardian_search')) {
            $gTerm = request('guardian_search');
            $query->whereHas('guardians', function ($g) use ($gTerm) {
                $g->where('first_name_ar', 'like', "%{$gTerm}%")
                  ->orWhere('last_name_ar', 'like', "%{$gTerm}%")
                  ->orWhere('first_name_en', 'like', "%{$gTerm}%")
                  ->orWhere('last_name_en', 'like', "%{$gTerm}%")
                  ->orWhere('phone_primary', 'like', "%{$gTerm}%")
                  ->orWhere('national_id_or_iqama', 'like', "%{$gTerm}%");
            });
        }

        if (request()->filled('status')) {
            $query->where('children.status', request('status'));
        }

        if (request()->filled('gender')) {
            $query->where('children.gender', request('gender'));
        }

        if (request()->filled('blood_type')) {
            $query->where('children.blood_type', request('blood_type'));
        }

        if (request()->filled('admission_date_from')) {
            $query->whereDate('children.admission_date', '>=', request('admission_date_from'));
        }

        if (request()->filled('admission_date_to')) {
            $query->whereDate('children.admission_date', '<=', request('admission_date_to'));
        }

        if (request()->filled('grade_level_id')) {
            $gradeId = request('grade_level_id');
            $query->whereHas('enrollments', function ($e) use ($gradeId) {
                $e->where('grade_level_id', $gradeId)
                  ->where('status', 'active');
            });
        }

        if (request()->filled('academic_year_id')) {
            $yearId = request('academic_year_id');
            $query->whereHas('enrollments', function ($e) use ($yearId) {
                $e->where('academic_year_id', $yearId);
            });
        }

        if (request()->filled('classroom_id')) {
            $classroomId = request('classroom_id');
            $query->whereHas('enrollments', function ($e) use ($classroomId) {
                $e->where('classroom_id', $classroomId)
                  ->where('status', 'active');
            });
        }

        return Datatables::eloquent($query)
            ->addColumn('id', '{{$id}}')
            ->addColumn('student_code', function ($data) {
                $code = e($data->student_code ?? '--');
                return '<span class="badge badge-light-primary fw-bolder font-monospace fs-8">' . $code . '</span>';
            })
            ->addColumn('photo', function ($data) {
                $src = $data->photo_asset;
                return '<div class="symbol symbol-40 symbol-circle"><img src="' . e($src) . '" alt="avatar" style="width:40px;height:40px;object-fit:cover;border-radius:50%;border:1px solid #e4e6ef;"/></div>';
            })
            ->addColumn('name', function ($data) {
                $ar = e($data->full_name_ar);
                $en = e($data->full_name_en);
                $html = '<div class="d-flex flex-column">';
                $html .= '<span class="text-dark fw-bolder text-hover-primary fs-6">' . $ar . '</span>';
                if ($en && $en !== $ar) {
                    $html .= '<span class="text-muted fs-8">' . $en . '</span>';
                }
                $html .= '</div>';
                return datatable_links('system.child.show', route('system.child.show', $data->id), $html);
            })
            ->editColumn('gender', function ($data) {
                if ($data->gender === 'male') {
                    return '<span class="badge badge-light-primary"><i class="fa fa-mars me-1 text-primary"></i>' . __('Male') . '</span>';
                }
                return '<span class="badge badge-light-danger"><i class="fa fa-venus me-1 text-danger"></i>' . __('Female') . '</span>';
            })
            ->editColumn('dob', function ($data) {
                return $data->dob ? $data->dob->format('Y-m-d') : '--';
            })
            ->addColumn('age', function ($data) {
                return '<span class="badge badge-light-info">' . e($data->age_formatted) . '</span>';
            })
            ->addColumn('primary_guardian', function ($data) {
                $primary = $data->guardians->firstWhere('pivot.is_primary', true) ?? $data->guardians->first();
                if ($primary) {
                    $linkText = e($primary->full_name) . ' (' . e($primary->phone_primary) . ')';
                    return datatable_links('system.guardian.show', route('system.guardian.show', $primary->id), $linkText);
                }
                return '<span class="text-muted fs-8">' . __('No Guardian Assigned') . '</span>';
            })
            ->editColumn('status', function ($data) {
                return $this->renderStatusBadge($data->status);
            })
            ->editColumn('admission_date', function ($data) {
                return $data->admission_date ? $data->admission_date->format('Y-m-d') : '--';
            })
            ->editColumn('action', function ($data) {
                $this->actionButtons(datatable_menu_show(route('system.child.show', $data->id), 'system.child.show'));
                $this->actionButtons(datatable_menu_edit(route('system.child.edit', $data->id), 'system.child.edit'));
                $this->actionButtons(datatable_menu_delete(route('system.child.destroy', $data->id), 'system.child.destroy', $data->id));
                return $this->actionButtonsRender($this->child_repository->modelPath(), $data->id);
            })
            ->escapeColumns([])
            ->make(true);
    }

    public function create(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Add New Child');
        $this->breadcrumb('Children', 'system.child.index');

        $this->otherData([
            'statuses'     => $this->getStatusList(),
            'genders'      => $this->getGenderList(),
            'bloodTypes'   => $this->getBloodTypeList(),
            'relationships'=> $this->getRelationshipList(),
            'guardians'    => $this->guardian_repository->get()->pluck('full_name', 'id')->toArray(),
        ]);

        return $this->retunData;
    }

    public function edit($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $child = $this->child_repository->findWithDetails($id);

        $this->pageTitle(__('Edit Child: :name', ['name' => $child->full_name]));
        $this->breadcrumb('Children', 'system.child.index');

        $this->otherData([
            'result'        => $child,
            'healthRecord'  => $child->healthRecord,
            'statuses'      => $this->getStatusList(),
            'genders'       => $this->getGenderList(),
            'bloodTypes'    => $this->getBloodTypeList(),
            'relationships' => $this->getRelationshipList(),
        ]);

        return $this->retunData;
    }

    public function findById($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $child = $this->child_repository->findWithDetails($id);

        $this->pageTitle($child->full_name);
        $this->breadcrumb('Children', 'system.child.index');

        // Available guardians not yet associated with this child
        $assignedGuardianIds = $child->guardians->pluck('id')->toArray();
        $availableGuardians = \App\Models\Guardian::whereNotIn('id', $assignedGuardianIds)
            ->where('status', 'active')
            ->get()
            ->pluck('full_name', 'id')
            ->toArray();

        $this->otherData([
            'result'             => $child,
            'healthRecord'       => $child->healthRecord,
            'guardians'          => $child->guardians,
            'emergencyContacts'  => $child->emergencyContacts,
            'relationships'      => $this->getRelationshipList(),
            'availableGuardians' => $availableGuardians,
        ]);

        return $this->retunData;
    }

    public function store(ChildFormRequest $request)
    {
        DB::beginTransaction();
        try {
            $childData = $request->only([
                'first_name_ar',
                'first_name_en',
                'second_name_ar',
                'second_name_en',
                'last_name_ar',
                'last_name_en',
                'gender',
                'dob',
                'blood_type',
                'national_id_or_birth_cert_no',
                'nationality',
                'status',
                'admission_date',
                'student_code',
                'school_name',
                'embassy_seating_number',
                'notes',
            ]);

            if (empty($childData['nationality'])) {
                $childData['nationality'] = \App\Support\CenterProfile::get('nationality');
            }

            if (empty($childData['student_code'])) {
                $childData['student_code'] = Child::generateUniqueCode();
            }

            $childData['created_by_user_id'] = auth('user')->id();

            // Handle Profile Photo Upload
            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store('uploads/children', 'public');
                $childData['photo_url'] = $path;
            }

            $child = Child::create($childData);

            // Handle Health Record
            $this->saveHealthRecord($child, $request);

            // Handle Initial Guardian Assignment if provided
            if ($request->filled('guardian_id')) {
                $isPrimary = $request->boolean('is_primary', true);
                ChildGuardian::create([
                    'child_id'             => $child->id,
                    'guardian_id'          => $request->guardian_id,
                    'relationship'         => $request->relationship ?: 'father',
                    'is_primary'           => $isPrimary,
                    'is_financial_sponsor' => $request->boolean('is_financial_sponsor', true),
                    'can_pickup'           => $request->boolean('can_pickup', true),
                    'can_access_portal'    => $request->boolean('can_access_portal', true),
                ]);
            }

            DB::commit();
            return $child;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function update(ChildFormRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $child = $this->child_repository->find($id);

            $childData = $request->only([
                'first_name_ar',
                'first_name_en',
                'second_name_ar',
                'second_name_en',
                'last_name_ar',
                'last_name_en',
                'gender',
                'dob',
                'blood_type',
                'national_id_or_birth_cert_no',
                'nationality',
                'status',
                'admission_date',
                'student_code',
                'school_name',
                'embassy_seating_number',
                'notes',
            ]);

            // Handle Photo Upload
            if ($request->hasFile('photo')) {
                if ($child->photo_url && Storage::disk('public')->exists($child->photo_url)) {
                    Storage::disk('public')->delete($child->photo_url);
                }
                $path = $request->file('photo')->store('uploads/children', 'public');
                $childData['photo_url'] = $path;
            }

            $child->update($childData);

            // Save Health Record if authorized / submitted
            $this->saveHealthRecord($child, $request);

            DB::commit();
            return $child;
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
            $child = $this->child_repository->find($id);
            $child->delete(); // Soft delete
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function assignGuardian($childId, array $data)
    {
        DB::beginTransaction();
        try {
            $child = $this->child_repository->find($childId);
            $guardianId = $data['guardian_id'];
            $isPrimary = !empty($data['is_primary']);

            if ($isPrimary) {
                // If setting this guardian as primary, reset other guardians for this child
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

    public function removeGuardian($childId, $guardianId)
    {
        DB::beginTransaction();
        try {
            ChildGuardian::where('child_id', $childId)
                ->where('guardian_id', $guardianId)
                ->delete();

            // If no primary guardian remains and other guardians exist, promote the first one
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

    protected function saveHealthRecord(Child $child, $request)
    {
        $healthFields = [
            'has_allergies'              => $request->boolean('has_allergies', false),
            'allergies'                  => $request->input('allergies'),
            'medical_conditions'         => $request->input('medical_conditions'),
            'chronic_diseases'           => $request->input('chronic_diseases'),
            'regular_medications'        => $request->input('regular_medications'),
            'dietary_requirements'       => $request->input('dietary_requirements'),
            'special_care_instructions'  => $request->input('special_care_instructions'),
            'pediatrician_name'          => $request->input('pediatrician_name'),
            'pediatrician_phone'         => $request->input('pediatrician_phone'),
            'preferred_hospital'         => $request->input('preferred_hospital'),
            'insurance_carrier'          => $request->input('insurance_carrier'),
            'insurance_policy_number'     => $request->input('insurance_policy_number'),
        ];

        // Check if any health info is provided
        $hasData = $healthFields['has_allergies'] || array_filter(array_slice($healthFields, 1));
        if ($hasData || $child->healthRecord) {
            ChildHealthRecord::updateOrCreate(
                ['child_id' => $child->id],
                $healthFields
            );
        }
    }

    public function getStatusList(): array
    {
        return [
            'inquiry'    => __('Inquiry'),
            'registered' => __('Registered'),
            'enrolled'   => __('Enrolled'),
            'suspended'  => __('Suspended'),
            'graduated'  => __('Graduated'),
            'withdrawn'  => __('Withdrawn'),
        ];
    }

    public function getGenderList(): array
    {
        return [
            'male'   => __('Male'),
            'female' => __('Female'),
        ];
    }

    public function getBloodTypeList(): array
    {
        return [
            'unknown' => __('Unknown'),
            'A+'      => 'A+',
            'A-'      => 'A-',
            'B+'      => 'B+',
            'B-'      => 'B-',
            'AB+'     => 'AB+',
            'AB-'     => 'AB-',
            'O+'      => 'O+',
            'O-'      => 'O-',
        ];
    }

    public function getRelationshipList(): array
    {
        return [
            'father'         => __('Father'),
            'mother'         => __('Mother'),
            'brother'        => __('Brother'),
            'sister'         => __('Sister'),
            'uncle'          => __('Uncle'),
            'aunt'           => __('Aunt'),
            'grandparent'    => __('Grandparent'),
            'legal_guardian' => __('Legal Guardian'),
            'other'          => __('Other'),
        ];
    }

    protected function renderStatusBadge(string $status): string
    {
        $badges = [
            'inquiry'    => 'badge-light-warning',
            'registered' => 'badge-light-primary',
            'enrolled'   => 'badge-light-success',
            'suspended'  => 'badge-light-danger',
            'graduated'  => 'badge-light-info',
            'withdrawn'  => 'badge-light-dark',
        ];
        $class = $badges[$status] ?? 'badge-light-secondary';
        $labels = $this->getStatusList();
        $label = $labels[$status] ?? ucfirst($status);

        return '<span class="badge ' . $class . ' fw-bold">' . e($label) . '</span>';
    }
}
