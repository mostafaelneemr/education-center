<?php

namespace App\Modules\System;

use App\Http\Requests\ChildFormRequest;
use App\Http\Requests\ChildGuardianFormRequest;
use App\Services\ChildService;
use App\Services\GuardianService;
use Illuminate\Http\Request;

class ChildController extends SystemController
{
    protected $child_service;
    protected $guardian_service;

    public function __construct(ChildService $child_service, GuardianService $guardian_service)
    {
        parent::__construct();
        $this->child_service = $child_service;
        $this->guardian_service = $guardian_service;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->child_service->loadDataTableData();
        }
        return $this->view('child.index', $this->child_service->loadViewData());
    }

    public function create()
    {
        return $this->view('child.create', $this->child_service->create());
    }

    public function store(ChildFormRequest $request)
    {
        $child = $this->child_service->store($request);
        if ($child) {
            flash_msg('success', __('Child record created successfully.'));
            return $this->success(
                __('Child record created successfully.'),
                ['url' => route('system.child.show', $child->id)]
            );
        }

        return $this->fail(__('Sorry, we could not save the child record.'));
    }

    public function show($id)
    {
        return $this->view('child.show', $this->child_service->findById($id));
    }

    public function edit($id)
    {
        return $this->view('child.create', $this->child_service->edit($id));
    }

    public function update(ChildFormRequest $request, $id)
    {
        $update = $this->child_service->update($request, $id);
        if ($update) {
            flash_msg('success', __('Child record updated successfully.'));
            return $this->success(
                __('Child record updated successfully.'),
                ['url' => route('system.child.show', $id)]
            );
        }

        return $this->fail(__('Sorry, we could not update the child record.'));
    }

    public function destroy($id)
    {
        $deleted = $this->child_service->destroy($id);
        if ($deleted) {
            return $this->success(__('Child record deleted successfully.'));
        }

        return $this->fail(__('Sorry, we could not delete this child record.'));
    }

    public function assignGuardian(ChildGuardianFormRequest $request, $id)
    {
        $assigned = $this->child_service->assignGuardian($id, $request->validated());
        if ($assigned) {
            flash_msg('success', __('Guardian assigned to child successfully.'));
            return $this->success(
                __('Guardian assigned to child successfully.'),
                ['reload' => true]
            );
        }

        return $this->fail(__('Sorry, we could not assign this guardian.'));
    }

    public function removeGuardian($childId, $guardianId)
    {
        $removed = $this->child_service->removeGuardian($childId, $guardianId);
        if ($removed) {
            flash_msg('success', __('Guardian association removed successfully.'));
            return $this->success(
                __('Guardian association removed successfully.'),
                ['reload' => true]
            );
        }

        return $this->fail(__('Sorry, we could not remove this guardian association.'));
    }

    public function searchGuardians(Request $request)
    {
        $term = $request->get('q', '');
        return response()->json($this->guardian_service->search($term));
    }
}
