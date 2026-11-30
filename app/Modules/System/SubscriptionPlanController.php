<?php

namespace App\Modules\System;

use App\Http\Requests\SubscriptionPlanFormRequest;
use App\Services\SubscriptionPlanService;
use Illuminate\Http\Request;

class SubscriptionPlanController extends SystemController
{
    protected $plan_service;

    public function __construct(SubscriptionPlanService $plan_service)
    {
        parent::__construct();
        $this->plan_service = $plan_service;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->plan_service->loadDataTableData();
        }
        return $this->view('subscription-plan.index', $this->plan_service->loadViewData());
    }

    public function create()
    {
        return $this->view('subscription-plan.create', $this->plan_service->create());
    }

    public function store(SubscriptionPlanFormRequest $request)
    {
        $plan = $this->plan_service->store($request);
        if ($plan) {
            flash_msg('success', __('Subscription plan created successfully.'));
            return $this->success(
                __('Subscription plan created successfully.'),
                ['url' => route('system.subscription-plan.index')]
            );
        }

        return $this->fail(__('Failed to save subscription plan.'));
    }

    public function edit($id)
    {
        return $this->view('subscription-plan.create', $this->plan_service->edit($id));
    }

    public function update(SubscriptionPlanFormRequest $request, $id)
    {
        $plan = $this->plan_service->update($request, $id);
        if ($plan) {
            flash_msg('success', __('Subscription plan updated successfully.'));
            return $this->success(
                __('Subscription plan updated successfully.'),
                ['url' => route('system.subscription-plan.index')]
            );
        }

        return $this->fail(__('Failed to update subscription plan.'));
    }

    public function destroy($id)
    {
        $result = $this->plan_service->destroy($id);
        if ($result['status']) {
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }
}
