<?php

namespace App\Modules\System;

use App\Http\Requests\FeePackageAddonFormRequest;
use App\Services\FeeService;
use Illuminate\Http\Request;

/**
 * متحكم تعريف الرسوم والخدمات الإضافية (FeePackageAddonController)
 *
 * مسؤول عن إعدادات بطاقات الرسوم والخدمات وتفعيلها وإيقافها.
 */
class FeePackageAddonController extends SystemController
{
    protected $feeService;

    public function __construct(FeeService $feeService)
    {
        parent::__construct();
        $this->feeService = $feeService;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->feeService->loadDataTableData($request);
        }
        return $this->view('fee.index', $this->feeService->loadViewData());
    }

    public function create()
    {
        return $this->view('fee.create', $this->feeService->create());
    }

    public function store(FeePackageAddonFormRequest $request)
    {
        $result = $this->feeService->store($request->validated());

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.fee.index')]
            );
        }

        return $this->fail($result['message']);
    }

    public function edit($id)
    {
        return $this->view('fee.create', $this->feeService->edit($id));
    }

    public function update(FeePackageAddonFormRequest $request, $id)
    {
        $result = $this->feeService->update($id, $request->validated());

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.fee.index')]
            );
        }

        return $this->fail($result['message']);
    }

    public function destroy($id)
    {
        $result = $this->feeService->destroy($id);

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }
}
