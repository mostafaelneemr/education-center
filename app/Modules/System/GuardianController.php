<?php

namespace App\Modules\System;

use App\Http\Requests\ChildGuardianFormRequest;
use App\Http\Requests\GuardianFormRequest;
use App\Models\Child;
use App\Services\GuardianService;
use Illuminate\Http\Request;

class GuardianController extends SystemController
{
    protected $guardian_service;

    public function __construct(GuardianService $guardian_service)
    {
        parent::__construct();
        $this->guardian_service = $guardian_service;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->guardian_service->loadDataTableData();
        }
        return $this->view('guardian.index', $this->guardian_service->loadViewData());
    }

    public function create()
    {
        return $this->view('guardian.create', $this->guardian_service->create());
    }

    public function store(GuardianFormRequest $request)
    {
        $guardian = $this->guardian_service->store($request);
        if ($guardian) {
            flash_msg('success', __('Guardian record created successfully.'));
            return $this->success(
                __('Guardian record created successfully.'),
                ['url' => route('system.guardian.show', $guardian->id)]
            );
        }

        return $this->fail(__('Sorry, we could not save the guardian record.'));
    }

    public function show($id)
    {
        return $this->view('guardian.show', $this->guardian_service->findById($id));
    }

    public function edit($id)
    {
        return $this->view('guardian.create', $this->guardian_service->edit($id));
    }

    public function update(GuardianFormRequest $request, $id)
    {
        $update = $this->guardian_service->update($request, $id);
        if ($update) {
            flash_msg('success', __('Guardian record updated successfully.'));
            return $this->success(
                __('Guardian record updated successfully.'),
                ['url' => route('system.guardian.show', $id)]
            );
        }

        return $this->fail(__('Sorry, we could not update the guardian record.'));
    }

    public function destroy($id)
    {
        $deleted = $this->guardian_service->destroy($id);
        if ($deleted) {
            return $this->success(__('Guardian record deleted successfully.'));
        }

        return $this->fail(__('Sorry, we could not delete this guardian record.'));
    }

    public function assignChild(ChildGuardianFormRequest $request, $id)
    {
        $assigned = $this->guardian_service->assignChild($id, $request->validated());
        if ($assigned) {
            flash_msg('success', __('Child assigned to guardian successfully.'));
            return $this->success(
                __('Child assigned to guardian successfully.'),
                ['reload' => true]
            );
        }

        return $this->fail(__('Sorry, we could not assign this child.'));
    }

    public function removeChild($guardianId, $childId)
    {
        $removed = $this->guardian_service->removeChild($guardianId, $childId);
        if ($removed) {
            flash_msg('success', __('Child association removed successfully.'));
            return $this->success(
                __('Child association removed successfully.'),
                ['reload' => true]
            );
        }

        return $this->fail(__('Sorry, we could not remove this child association.'));
    }

    public function searchChildren(Request $request)
    {
        $term = $request->get('q', '');
        $results = Child::query()
            ->where(function ($q) use ($term) {
                $q->where('first_name_ar', 'like', "%{$term}%")
                  ->orWhere('last_name_ar', 'like', "%{$term}%")
                  ->orWhere('first_name_en', 'like', "%{$term}%")
                  ->orWhere('last_name_en', 'like', "%{$term}%")
                  ->orWhere('national_id_or_birth_cert_no', 'like', "%{$term}%");
            })
            ->limit(20)
            ->get()
            ->map(function ($c) {
                return [
                    'id'   => $c->id,
                    'text' => $c->full_name . ' (' . ($c->dob ? $c->dob->format('Y-m-d') : '') . ')',
                ];
            });

        return response()->json($results);
    }
}
