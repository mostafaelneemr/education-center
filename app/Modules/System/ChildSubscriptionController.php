<?php

namespace App\Modules\System;

use App\Http\Requests\ChildSubscriptionFormRequest;
use App\Services\ChildSubscriptionService;
use Illuminate\Http\Request;

class ChildSubscriptionController extends SystemController
{
    protected $subscription_service;

    public function __construct(ChildSubscriptionService $subscription_service)
    {
        parent::__construct();
        $this->subscription_service = $subscription_service;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->subscription_service->loadDataTableData();
        }
        return $this->view('child-subscription.index', $this->subscription_service->loadViewData());
    }

    public function create(Request $request)
    {
        return $this->view('child-subscription.create', $this->subscription_service->create($request->child_id));
    }

    public function store(ChildSubscriptionFormRequest $request)
    {
        $result = $this->subscription_service->store($request);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.child-subscription.show', $result['data']->id)]
            );
        }

        return $this->fail($result['message']);
    }

    public function show($id)
    {
        return $this->view('child-subscription.show', $this->subscription_service->findById($id));
    }

    public function edit($id)
    {
        return $this->view('child-subscription.create', $this->subscription_service->edit($id));
    }

    public function update(ChildSubscriptionFormRequest $request, $id)
    {
        $result = $this->subscription_service->update($id, $request);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.child-subscription.show', $id)]
            );
        }

        return $this->fail($result['message']);
    }

    public function deductUsage(Request $request, $id)
    {
        $request->validate([
            'usage_quantity'  => 'required|numeric|min:0.01',
            'unit'            => 'nullable|in:day,hour,minute,days,hours',
            'transaction_date'=> 'required|date',
            'description'     => 'nullable|string',
            'attendance_id'   => 'nullable|exists:child_attendances,id',
        ]);

        $result = $this->subscription_service->deductUsage($id, $request->all());
        if ($result['status']) {
            return $this->success($result['message'], ['reload' => true]);
        }

        return $this->fail($result['message']);
    }

    public function reverseUsage(Request $request, $id)
    {
        $request->validate([
            'ledger_id' => 'required|exists:subscription_usage_ledgers,id',
            'reason'    => 'required|string|min:3',
        ]);

        $result = $this->subscription_service->reverseUsage($id, $request->ledger_id, $request->reason);
        if ($result['status']) {
            return $this->success($result['message'], ['reload' => true]);
        }

        return $this->fail($result['message']);
    }

    public function renew(Request $request, $id)
    {
        $result = $this->subscription_service->renew($id, $request->all());
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message'], ['url' => route('system.child-subscription.show', $result['data']->id)]);
        }

        return $this->fail($result['message']);
    }

    public function reports()
    {
        return $this->view('child-subscription.reports', $this->subscription_service->loadReportsViewData());
    }

    public function suspend(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|min:3',
        ]);

        $result = $this->subscription_service->suspend($id, $request->all());
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message'], ['reload' => true]);
        }

        return $this->fail($result['message']);
    }

    public function resume(Request $request, $id)
    {
        $result = $this->subscription_service->resume($id, $request->all());
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message'], ['reload' => true]);
        }

        return $this->fail($result['message']);
    }

    public function cancel(Request $request, $id)
    {
        $result = $this->subscription_service->cancel($id, $request->reason);
        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success($result['message'], ['reload' => true]);
        }

        return $this->fail($result['message']);
    }

    public function reconcileUsage(Request $request, $id)
    {
        $sub = \App\Models\ChildSubscription::findOrFail($id);
        // Find recent attendances for child and reconcile
        $attendances = \App\Models\ChildAttendance::where('child_id', $sub->child_id)->orderBy('attendance_date', 'desc')->limit(10)->get();
        $synced = 0;
        foreach ($attendances as $att) {
            if (in_array($att->status, ['present', 'late'])) {
                if ($sub->feePlan && $sub->feePlan->isDayPackage()) {
                    $res = $this->subscription_service->syncAttendanceCheckIn($att);
                    if ($res && !empty($res['status'])) $synced++;
                } elseif ($sub->feePlan && $sub->feePlan->isHourPackage() && $att->check_out_time) {
                    $res = $this->subscription_service->syncAttendanceCheckOut($att);
                    if ($res && !empty($res['status'])) $synced++;
                }
            }
        }

        return $this->success(__('Usage reconciliation complete. Synchronized :count session(s).', ['count' => $synced]), ['reload' => true]);
    }

    public function destroy($id)
    {
        $result = $this->subscription_service->destroy($id);
        if ($result['status']) {
            return $this->success($result['message']);
        }

        return $this->fail($result['message']);
    }
}
