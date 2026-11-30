<?php

namespace App\Modules\System;

use App\Http\Requests\ClassroomFormRequest;
use App\Services\ClassroomService;
use Illuminate\Http\Request;

class ClassroomController extends SystemController
{
    protected $classroom_service;

    public function __construct(ClassroomService $classroom_service)
    {
        parent::__construct();
        $this->classroom_service = $classroom_service;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->classroom_service->loadDataTableData();
        }
        return $this->view('classroom.index', $this->classroom_service->loadViewData());
    }

    public function create()
    {
        return $this->view('classroom.create', $this->classroom_service->create());
    }

    public function store(ClassroomFormRequest $request)
    {
        $classroom = $this->classroom_service->store($request);
        if ($classroom) {
            flash_msg('success', __('Classroom created successfully.'));
            return $this->success(
                __('Classroom created successfully.'),
                ['url' => route('system.classroom.show', $classroom->id)]
            );
        }

        return $this->fail(__('Sorry, we could not save the classroom.'));
    }

    public function show($id)
    {
        return $this->view('classroom.show', $this->classroom_service->findById($id));
    }

    public function edit($id)
    {
        return $this->view('classroom.create', $this->classroom_service->edit($id));
    }

    public function update(ClassroomFormRequest $request, $id)
    {
        $classroom = $this->classroom_service->update($request, $id);
        if ($classroom) {
            flash_msg('success', __('Classroom updated successfully.'));
            return $this->success(
                __('Classroom updated successfully.'),
                ['url' => route('system.classroom.show', $id)]
            );
        }

        return $this->fail(__('Sorry, we could not update the classroom.'));
    }

    public function destroy($id)
    {
        $result = $this->classroom_service->destroy($id);
        if ($result['status']) {
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }
}
