<?php

namespace App\Services;

use App\Http\Requests\SubscriptionPlanFormRequest;
use App\Models\FeePlan;
use App\Repositories\SubscriptionPlan\SubscriptionPlanRepository;
use Datatables;
use Illuminate\Support\Facades\DB;

class SubscriptionPlanService extends BaseService
{
    protected $plan_repository;

    public function __construct(SubscriptionPlanRepository $plan_repository)
    {
        parent::__construct();
        $this->plan_repository = $plan_repository;
    }

    public function loadViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Subscription Plans & Packages');
        $this->tableColumns([
            __('ID'),
            __('Plan Name'),
            __('Code'),
            __('Type'),
            __('Price'),
            __('Package Entitlement'),
            __('Validity'),
            __('Active Subscriptions'),
            __('Status'),
            __('Action'),
        ]);

        $this->jsColumns([
            'id'                   => 'fee_plans.id',
            'name'                 => 'fee_plans.name_ar',
            'code'                 => 'fee_plans.code',
            'plan_type'            => 'fee_plans.plan_type',
            'base_fee'             => 'fee_plans.base_fee',
            'package_entitlement'  => 'package_entitlement',
            'validity'             => 'fee_plans.validity_days',
            'active_subscriptions' => 'subscriptions_count',
            'is_active'            => 'fee_plans.is_active',
            'action'               => 'action',
        ]);

        $this->breadcrumb('Subscription Plans', 'system.subscription-plan.index');
        $this->addButton('system.subscription-plan.create');
        $this->filterIgnoreColumns(['package_entitlement', 'action']);

        $this->otherData([
            'types' => $this->getPlanTypesList(),
        ]);

        return $this->retunData;
    }

    public function loadDataTableData()
    {
        $query = $this->plan_repository->getDataTableQuery();

        if (request()->filled('plan_type')) {
            $query->where('fee_plans.plan_type', request('plan_type'));
        }

        if (request()->filled('is_active')) {
            $query->where('fee_plans.is_active', request('is_active'));
        }

        if (request()->filled('name')) {
            $term = request('name');
            $query->where(function ($q) use ($term) {
                $q->where('fee_plans.name_ar', 'like', "%{$term}%")
                  ->orWhere('fee_plans.name_en', 'like', "%{$term}%")
                  ->orWhere('fee_plans.code', 'like', "%{$term}%");
            });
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
                return $html;
            })
            ->editColumn('code', function ($data) {
                return '<span class="badge badge-light-primary fw-bolder font-monospace">' . e($data->code) . '</span>';
            })
            ->editColumn('plan_type', function ($data) {
                switch ($data->plan_type) {
                    case 'monthly':
                    case 'full_time':
                        return '<span class="badge badge-light-info fw-bold">' . __('Monthly Subscription') . '</span>';
                    case 'day_pack':
                        return '<span class="badge badge-light-warning fw-bold">' . __('Day Package') . '</span>';
                    case 'hour_pack':
                    case 'hourly_pack':
                        return '<span class="badge badge-light-primary fw-bold">' . __('Hour Package') . '</span>';
                    case 'half_day':
                        return '<span class="badge badge-light-dark fw-bold">' . __('Half Day') . '</span>';
                    default:
                        return '<span class="badge badge-light">' . e($data->plan_type) . '</span>';
                }
            })
            ->editColumn('base_fee', function ($data) {
                $currency = $data->currency ?: center_currency();
                return '<span class="fw-bolder text-dark">' . number_format($data->base_fee, 2) . ' ' . __($currency) . '</span>';
            })
            ->addColumn('package_entitlement', function ($data) {
                if ($data->isDayPackage()) {
                    return '<span class="badge badge-light-warning fw-bolder">' . ($data->included_days ?: 0) . ' ' . __('Days') . '</span>';
                }
                if ($data->isHourPackage()) {
                    return '<span class="badge badge-light-primary fw-bolder">' . ($data->included_hours ?: 0) . ' ' . __('Hours') . '</span>';
                }
                return '<span class="text-muted">' . __('Unlimited Days') . '</span>';
            })
            ->addColumn('validity', function ($data) {
                if ($data->validity_days) {
                    return $data->validity_days . ' ' . __('Days');
                }
                return __('Monthly / 30 Days');
            })
            ->addColumn('active_subscriptions', function ($data) {
                $count = $data->subscriptions_count ?? 0;
                return '<span class="badge badge-light-success fw-bolder">' . $count . ' ' . __('Active') . '</span>';
            })
            ->editColumn('is_active', function ($data) {
                if ($data->is_active) {
                    return '<span class="badge badge-light-success fw-bold">' . __('Active') . '</span>';
                }
                return '<span class="badge badge-light-danger fw-bold">' . __('Inactive') . '</span>';
            })
            ->editColumn('action', function ($data) {
                $this->actionButtons(datatable_menu_edit(route('system.subscription-plan.edit', $data->id), 'system.subscription-plan.edit'));
                $this->actionButtons(datatable_menu_delete(route('system.subscription-plan.destroy', $data->id), 'system.subscription-plan.destroy', $data->id));
                return $this->actionButtonsRender($this->plan_repository->modelPath(), $data->id);
            })
            ->escapeColumns([])
            ->make(true);
    }

    public function create(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Add New Subscription Plan / Package');
        $this->breadcrumb('Subscription Plans', 'system.subscription-plan.index');

        $this->otherData([
            'types' => $this->getPlanTypesList(),
            'code'  => FeePlan::generateUniqueCode('monthly'),
        ]);

        return $this->retunData;
    }

    public function store(SubscriptionPlanFormRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();
            if ($data['plan_type'] === 'monthly') {
                $data['billing_cycle'] = 'monthly';
            } else {
                $data['billing_cycle'] = 'one_time';
            }

            $data['currency'] = $data['currency'] ?? \App\Support\CenterProfile::currency();
            $plan = FeePlan::create($data);
            DB::commit();

            return $plan;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return false;
        }
    }

    public function edit($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $plan = $this->plan_repository->findWithDetails($id);

        $this->pageTitle(__('Edit Plan: :name', ['name' => $plan->full_name]));
        $this->breadcrumb('Subscription Plans', 'system.subscription-plan.index');

        $this->otherData([
            'result' => $plan,
            'types'  => $this->getPlanTypesList(),
        ]);

        return $this->retunData;
    }

    public function update(SubscriptionPlanFormRequest $request, $id)
    {
        DB::beginTransaction();
        try {
            $plan = $this->plan_repository->find($id);
            $data = $request->validated();

            if ($data['plan_type'] === 'monthly') {
                $data['billing_cycle'] = 'monthly';
            } else {
                $data['billing_cycle'] = 'one_time';
            }

            $plan->update($data);
            DB::commit();

            return $plan;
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
            $plan = $this->plan_repository->find($id);

            // Block deletion if referenced by existing child subscriptions
            $count = $plan->subscriptions()->count();
            if ($count > 0) {
                return [
                    'status'  => false,
                    'message' => __('Cannot delete plan because it is referenced by :count child subscription(s). Please deactivate it instead.', ['count' => $count]),
                ];
            }

            $plan->delete(); // Soft delete
            DB::commit();

            return [
                'status'  => true,
                'message' => __('Subscription plan deleted successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to delete subscription plan.'),
            ];
        }
    }

    public function getPlanTypesList(): array
    {
        return [
            'monthly'    => __('Monthly Subscription (Full-time / Standard)'),
            'day_pack'   => __('Day Package (Defined Number of Days)'),
            'hour_pack'  => __('Hour Package (Defined Hours / Flexible)'),
            'half_day'   => __('Half Day Subscription'),
            'after_school'=> __('After School Care'),
        ];
    }
}
