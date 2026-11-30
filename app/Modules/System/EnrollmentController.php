<?php

namespace App\Modules\System;

use App\Http\Requests\ClassroomTransferFormRequest;
use App\Http\Requests\EnrollmentFormRequest;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class EnrollmentController extends SystemController
{
    protected $enrollment_service;

    public function __construct(EnrollmentService $enrollment_service)
    {
        parent::__construct();
        $this->enrollment_service = $enrollment_service;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->enrollment_service->loadDataTableData();
        }
        return $this->view('enrollment.index', $this->enrollment_service->loadViewData());
    }

    public function create(Request $request)
    {
        return $this->view('enrollment.create', $this->enrollment_service->create($request->child_id));
    }

    public function store(EnrollmentFormRequest $request)
    {
        $result = $this->enrollment_service->store($request);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.enrollment.show', $result['data']->id)]
            );
        }

        return $this->fail($result['message']);
    }

    public function show($id)
    {
        return $this->view('enrollment.show', $this->enrollment_service->findById($id));
    }

    public function edit($id)
    {
        return $this->view('enrollment.create', $this->enrollment_service->edit($id));
    }

    public function update(EnrollmentFormRequest $request, $id)
    {
        $result = $this->enrollment_service->update($request, $id);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.enrollment.show', $id)]
            );
        }

        return $this->fail($result['message']);
    }

    public function transfer(ClassroomTransferFormRequest $request, $id)
    {
        $result = $this->enrollment_service->transfer($request, $id);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.enrollment.show', $result['data']->id), 'reload' => true]
            );
        }

        return $this->fail($result['message']);
    }

    public function cancel(Request $request, $id)
    {
        $result = $this->enrollment_service->cancel($id, $request->reason);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['reload' => true]
            );
        }

        return $this->fail($result['message']);
    }

    public function destroy($id)
    {
        $result = $this->enrollment_service->destroy($id);
        if ($result['status']) {
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }
}
