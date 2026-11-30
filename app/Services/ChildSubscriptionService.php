<?php

namespace App\Services;

use App\Http\Requests\ChildSubscriptionFormRequest;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildSubscription;
use App\Models\FeePlan;
use App\Models\SubscriptionUsageLedger;
use App\Repositories\ChildSubscription\ChildSubscriptionRepository;
use Carbon\Carbon;
use Datatables;
use Illuminate\Support\Facades\DB;

class ChildSubscriptionService extends BaseService
{
    protected $subscription_repository;

    public function __construct(ChildSubscriptionRepository $subscription_repository)
    {
        parent::__construct();
        $this->subscription_repository = $subscription_repository;
    }

    public function loadViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Child Subscriptions & Packages');
        $this->tableColumns([
            __('ID'),
            __('Child'),
            __('Plan / Package'),
            __('Type'),
            __('Agreed Price'),
            __('Dates (Start & Expiry)'),
            __('Package Balance'),
            __('Status'),
            __('Action'),
        ]);

        $this->jsColumns([
            'id'              => 'child_subscriptions.id',
            'child_name'      => 'children.first_name_ar',
            'plan_name'       => 'fee_plans.name_ar',
            'plan_type'       => 'fee_plans.plan_type',
            'agreed_price'    => 'child_subscriptions.agreed_price',
            'dates'           => 'child_subscriptions.start_date',
            'package_balance' => 'package_balance',
            'status'          => 'child_subscriptions.status',
            'action'          => 'action',
        ]);

        $this->breadcrumb('Child Subscriptions', 'system.child-subscription.index');
        $this->addButton('system.child-subscription.create');
        $this->filterIgnoreColumns(['package_balance', 'action']);

        $plans = FeePlan::where('is_active', true)->get()->mapWithKeys(function ($p) {
            return [$p->id => "{$p->full_name} ({$p->type_label}) - {$p->base_fee} {$p->currency}"];
        })->toArray();

        $children = Child::orderBy('first_name_ar')->get()->mapWithKeys(function ($c) {
            return [$c->id => "{$c->full_name} ({$c->age_formatted})"];
        })->toArray();

        $this->otherData([
            'plans'    => $plans,
            'children' => $children,
            'statuses' => $this->getStatusList(),
        ]);

        return $this->retunData;
    }

    public function loadDataTableData()
    {
        $query = $this->subscription_repository->getDataTableQuery()
            ->select('child_subscriptions.*')
            ->join('children', 'children.id', '=', 'child_subscriptions.child_id')
            ->join('fee_plans', 'fee_plans.id', '=', 'child_subscriptions.fee_plan_id');

        if (request()->filled('child_id')) {
            $query->where('child_subscriptions.child_id', request('child_id'));
        }

        if (request()->filled('fee_plan_id')) {
            $query->where('child_subscriptions.fee_plan_id', request('fee_plan_id'));
        }

        if (request()->filled('status')) {
            $query->where('child_subscriptions.status', request('status'));
        }

        if (request()->filled('date_from')) {
            $query->whereDate('child_subscriptions.start_date', '>=', request('date_from'));
        }

        if (request()->filled('date_to')) {
            $query->whereDate('child_subscriptions.start_date', '<=', request('date_to'));
        }

        return Datatables::eloquent($query)
            ->addColumn('id', '{{$id}}')
            ->addColumn('child_name', function ($data) {
                if (!$data->child) return '--';
                $photo = $data->child->photo_asset;
                $name = e($data->child->full_name);
                $html = '<div class="d-flex align-items-center">';
                $html .= '<div class="symbol symbol-35px symbol-circle me-3"><img src="' . $photo . '" alt="' . $name . '" /></div>';
                $html .= '<div class="d-flex flex-column">';
                $html .= '<span class="text-dark fw-bolder text-hover-primary fs-6">' . $name . '</span>';
                $html .= '<span class="text-muted fs-8">' . e($data->child->age_formatted) . '</span>';
                $html .= '</div></div>';
                return datatable_links('system.child-subscription.show', route('system.child-subscription.show', $data->id), $html);
            })
            ->addColumn('plan_name', function ($data) {
                if (!$data->feePlan) return '--';
                $name = e($data->feePlan->full_name);
                $code = e($data->feePlan->code);
                return '<div><span class="text-dark fw-bolder">' . $name . '</span><br/><span class="badge badge-light-dark fs-9">' . $code . '</span></div>';
            })
            ->addColumn('plan_type', function ($data) {
                return $data->feePlan ? '<span class="badge badge-light fw-bold">' . e($data->feePlan->type_label) . '</span>' : '--';
            })
            ->editColumn('agreed_price', function ($data) {
                $cur = $data->feePlan ? $data->feePlan->currency : center_currency();
                $price = $data->agreed_price ?? ($data->custom_monthly_fee ?? ($data->feePlan ? $data->feePlan->base_fee : 0));
                return '<span class="fw-bolder text-dark font-monospace">' . number_format($price, 2) . ' ' . __($cur) . '</span>';
            })
            ->addColumn('dates', function ($data) {
                $start = $data->start_date ? $data->start_date->format('Y-m-d') : '--';
                $end = $data->end_date ? $data->end_date->format('Y-m-d') : '<span class="text-muted">' . __('No Expiry') . '</span>';
                return '<div class="fs-8"><span>' . __('From') . ': ' . $start . '</span><br/><span>' . __('To') . ': ' . $end . '</span></div>';
            })
            ->addColumn('package_balance', function ($data) {
                if ($data->isPackage() && $data->initial_quantity !== null) {
                    $rem = floatval($data->remaining_quantity);
                    $init = floatval($data->initial_quantity);
                    $unit = $data->feePlan->isDayPackage() ? __('Days') : __('Hours');
                    $pct = $init > 0 ? min(100, round(($data->used_quantity / $init) * 100)) : 0;
                    $color = $rem <= 0 ? 'bg-danger' : ($pct >= 80 ? 'bg-warning' : 'bg-success');

                    $html = '<div class="d-flex flex-column" style="min-width: 110px;">';
                    $html .= '<div class="d-flex justify-content-between fs-8 fw-bold mb-1">';
                    $html .= '<span>' . $rem . ' / ' . $init . ' ' . $unit . '</span>';
                    $html .= '</div>';
                    $html .= '<div class="progress h-6px rounded bg-light-secondary">';
                    $html .= '<div class="progress-bar ' . $color . '" role="progressbar" style="width: ' . (100 - $pct) . '%;"></div>';
                    $html .= '</div></div>';
                    return $html;
                }
                return '<span class="text-muted fs-8">' . __('Monthly Entitlement') . '</span>';
            })
            ->editColumn('status', function ($data) {
                switch ($data->status) {
                    case 'active':
                        return '<span class="badge badge-light-success fw-bold">' . __('Active') . '</span>';
                    case 'pending':
                        return '<span class="badge badge-light-warning fw-bold">' . __('Pending') . '</span>';
                    case 'expired':
                        return '<span class="badge badge-light-danger fw-bold">' . __('Expired') . '</span>';
                    case 'exhausted':
                        return '<span class="badge badge-light-dark fw-bold">' . __('Exhausted') . '</span>';
                    case 'cancelled':
                        return '<span class="badge badge-light-secondary fw-bold">' . __('Cancelled') . '</span>';
                    default:
                        return '<span class="badge badge-light">' . e($data->status) . '</span>';
                }
            })
            ->editColumn('action', function ($data) {
                $this->actionButtons(datatable_menu_show(route('system.child-subscription.show', $data->id), 'system.child-subscription.show'));
                $this->actionButtons(datatable_menu_edit(route('system.child-subscription.edit', $data->id), 'system.child-subscription.edit'));
                $this->actionButtons(datatable_menu_delete(route('system.child-subscription.destroy', $data->id), 'system.child-subscription.destroy', $data->id));
                return $this->actionButtonsRender($this->subscription_repository->modelPath(), $data->id);
            })
            ->escapeColumns([])
            ->make(true);
    }

    public function create($preselectedChildId = null): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Assign Subscription Plan / Package');
        $this->breadcrumb('Child Subscriptions', 'system.child-subscription.index');

        $plans = FeePlan::where('is_active', true)->get();
        $planDropdown = $plans->mapWithKeys(function ($p) {
            return [$p->id => "{$p->full_name} ({$p->type_label}) - {$p->base_fee} {$p->currency}"];
        })->toArray();

        // Metadata map for frontend live calculation
        $planMeta = $plans->mapWithKeys(function ($p) {
            return [$p->id => [
                'type'           => $p->plan_type,
                'price'          => $p->base_fee,
                'currency'       => $p->currency,
                'included_days'  => $p->included_days,
                'included_hours' => $p->included_hours,
                'validity_days'  => $p->validity_days,
            ]];
        });

        $children = Child::orderBy('first_name_ar')->get()->mapWithKeys(function ($c) {
            return [$c->id => "{$c->full_name} ({$c->age_formatted})"];
        })->toArray();

        $this->otherData([
            'plans'              => $planDropdown,
            'planMeta'          => $planMeta,
            'children'           => $children,
            'preselectedChildId' => $preselectedChildId,
            'statuses'           => $this->getStatusList(),
        ]);

        return $this->retunData;
    }

    public function store(ChildSubscriptionFormRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();
            $plan = FeePlan::where('id', $data['fee_plan_id'])->lockForUpdate()->firstOrFail();

            if (!$plan->is_active) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Selected subscription plan is inactive.'),
                ];
            }

            // 1. Contractual Price (frozen at purchase)
            $agreedPrice = isset($data['agreed_price']) && is_numeric($data['agreed_price'])
                ? floatval($data['agreed_price'])
                : floatval($plan->base_fee);

            $data['agreed_price'] = $agreedPrice;
            $data['custom_monthly_fee'] = $agreedPrice;

            // 2. Initial & Remaining Package Balance
            if ($plan->isDayPackage()) {
                $data['initial_quantity'] = $plan->included_days ?: 0;
                $data['remaining_quantity'] = $data['initial_quantity'];
            } elseif ($plan->isHourPackage()) {
                $data['initial_quantity'] = $plan->included_hours ?: 0;
                $data['remaining_quantity'] = $data['initial_quantity'];
            } else {
                $data['initial_quantity'] = null;
                $data['remaining_quantity'] = null;
            }

            // 3. Expiration calculation if not manually entered
            if (empty($data['end_date'])) {
                $data['end_date'] = ChildSubscription::calculateExpirationDate($data['start_date'], $plan);
            }

            // 4. Associate child's enrollment and guardian
            $child = Child::with(['activeEnrollment', 'guardians'])->findOrFail($data['child_id']);
            if ($child->activeEnrollment) {
                $data['enrollment_id'] = $child->activeEnrollment->id;
                $data['academic_year_id'] = $child->activeEnrollment->academic_year_id;
            }
            if ($child->guardians->isNotEmpty()) {
                $primary = $child->guardians->firstWhere('pivot.is_primary', true) ?: $child->guardians->first();
                $data['guardian_id'] = $primary->id;
            }

            $data['created_by_user_id'] = auth('user')->id() ?: (auth()->id() ?: null);
            $data['payment_status'] = $data['payment_status'] ?? 'unpaid';

            $subscription = ChildSubscription::create($data);

            DB::commit();

            return [
                'status'  => true,
                'data'    => $subscription,
                'message' => __('Subscription assigned successfully to :name.', ['name' => $child->full_name]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to assign subscription: ') . $e->getMessage(),
            ];
        }
    }

    public function findById($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $sub = $this->subscription_repository->findWithDetails($id);

        $this->pageTitle(__('Subscription Details') . ' #' . $sub->id);
        $this->breadcrumb('Child Subscriptions', 'system.child-subscription.index');

        $this->otherData([
            'result'       => $sub,
            'usageLedgers' => $sub->usageLedgers,
        ]);

        return $this->retunData;
    }

    public function edit($id): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $sub = $this->subscription_repository->findWithDetails($id);

        $this->pageTitle(__('Edit Subscription: #:id', ['id' => $sub->id]));
        $this->breadcrumb('Child Subscriptions', 'system.child-subscription.index');

        $plans = FeePlan::all()->mapWithKeys(function ($p) {
            return [$p->id => "{$p->full_name} ({$p->type_label})"];
        })->toArray();

        $this->otherData([
            'result'   => $sub,
            'plans'    => $plans,
            'statuses' => $this->getStatusList(),
        ]);

        return $this->retunData;
    }

    public function update($id, ChildSubscriptionFormRequest $request)
    {
        DB::beginTransaction();
        try {
            $subscription = ChildSubscription::where('id', $id)->lockForUpdate()->firstOrFail();
            $data = $request->validated();

            $subscription->update($data);

            DB::commit();

            return [
                'status'  => true,
                'data'    => $subscription,
                'message' => __('Subscription updated successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to update subscription.'),
            ];
        }
    }

    /**
     * Deduct usage from package with auditable ledger
     */
    public function deductUsage(int $subscriptionId, array $data)
    {
        DB::beginTransaction();
        try {
            $sub = ChildSubscription::where('id', $subscriptionId)->lockForUpdate()->firstOrFail();

            if (!$sub->isActive()) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Cannot deduct from an inactive, expired, or exhausted subscription.'),
                ];
            }

            if (!$sub->isPackage()) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Usage deductions apply only to day or hour packages, not monthly subscriptions.'),
                ];
            }

            $amount = floatval($data['usage_quantity'] ?? 1.0);
            $unit = $data['unit'] ?? ($sub->feePlan->isDayPackage() ? 'day' : 'hour');
            $date = $data['transaction_date'] ?? now()->toDateString();
            $attendanceId = $data['attendance_id'] ?? null;
            $desc = $data['description'] ?? __('Usage deduction');

            // Balance check
            if ($sub->remaining_quantity < $amount) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Insufficient package balance. Remaining: :rem :unit, requested: :req :unit.', [
                        'rem'  => $sub->remaining_quantity,
                        'unit' => $unit,
                        'req'  => $amount,
                    ]),
                ];
            }

            // Check duplicate attendance deduction
            if ($attendanceId) {
                $exists = SubscriptionUsageLedger::where('subscription_id', $sub->id)
                    ->where('attendance_id', $attendanceId)
                    ->where('is_reversal', false)
                    ->first();

                if ($exists) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'message' => __('Attendance session on :date has already been deducted from this package.', ['date' => $exists->transaction_date->format('Y-m-d')]),
                    ];
                }
            }

            // 1. Create Ledger Transaction
            $ledger = SubscriptionUsageLedger::create([
                'subscription_id'    => $sub->id,
                'attendance_id'      => $attendanceId,
                'usage_quantity'     => $amount,
                'unit'               => $unit,
                'transaction_date'   => $date,
                'description'        => $desc,
                'is_reversal'        => false,
                'created_by_user_id' => auth()->id(),
            ]);

            // 2. Deduct Balance
            $sub->remaining_quantity = max(0.0, floatval($sub->remaining_quantity) - $amount);
            if ($sub->remaining_quantity <= 0) {
                $sub->status = 'exhausted';
            }
            $sub->save();

            DB::commit();

            return [
                'status'  => true,
                'data'    => $ledger,
                'message' => __('Deducted :amount :unit successfully. Remaining balance: :rem :unit.', [
                    'amount' => $amount,
                    'unit'   => $unit,
                    'rem'    => $sub->remaining_quantity,
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to deduct usage: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Reverse a usage entry
     */
    public function reverseUsage(int $subscriptionId, int $ledgerId, string $reason)
    {
        DB::beginTransaction();
        try {
            $sub = ChildSubscription::where('id', $subscriptionId)->lockForUpdate()->firstOrFail();
            $original = SubscriptionUsageLedger::where('id', $ledgerId)
                ->where('subscription_id', $sub->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($original->is_reversal) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Cannot reverse a transaction that is already a reversal.'),
                ];
            }

            $alreadyReversed = SubscriptionUsageLedger::where('reversal_of_id', $original->id)->exists();
            if ($alreadyReversed) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('This usage transaction has already been reversed.'),
                ];
            }

            $qty = floatval($original->usage_quantity);

            // 1. Create Reversal Ledger
            $reversal = SubscriptionUsageLedger::create([
                'subscription_id'    => $sub->id,
                'attendance_id'      => $original->attendance_id,
                'usage_quantity'     => $qty,
                'unit'               => $original->unit,
                'transaction_date'   => now()->toDateString(),
                'description'        => __('Reversal of transaction #:id. Reason: :reason', ['id' => $original->id, 'reason' => $reason]),
                'is_reversal'        => true,
                'reversal_of_id'     => $original->id,
                'created_by_user_id' => auth()->id(),
            ]);

            // 2. Restore balance
            $sub->remaining_quantity = floatval($sub->remaining_quantity) + $qty;
            if ($sub->status === 'exhausted' && $sub->remaining_quantity > 0) {
                $sub->status = 'active';
            }
            $sub->save();

            DB::commit();

            return [
                'status'  => true,
                'data'    => $reversal,
                'message' => __('Transaction reversed successfully. Restored :qty :unit to package balance.', [
                    'qty'  => $qty,
                    'unit' => $original->unit,
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to reverse transaction: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Renew subscription without overwriting history
     */
    public function renew(int $subscriptionId, array $data)
    {
        DB::beginTransaction();
        try {
            $oldSub = ChildSubscription::where('id', $subscriptionId)->firstOrFail();
            $plan = $oldSub->feePlan ?: FeePlan::findOrFail($oldSub->fee_plan_id);

            // Determine start date
            $startDate = !empty($data['start_date'])
                ? $data['start_date']
                : ($oldSub->end_date && $oldSub->end_date->isFuture() ? $oldSub->end_date->copy()->addDay()->toDateString() : now()->toDateString());

            $endDate = !empty($data['end_date'])
                ? $data['end_date']
                : ChildSubscription::calculateExpirationDate($startDate, $plan);

            $agreedPrice = !empty($data['agreed_price']) ? floatval($data['agreed_price']) : floatval($plan->base_fee);

            $newSub = ChildSubscription::create([
                'child_id'           => $oldSub->child_id,
                'fee_plan_id'        => $plan->id,
                'enrollment_id'      => $oldSub->enrollment_id,
                'guardian_id'        => $oldSub->guardian_id,
                'academic_year_id'   => $oldSub->academic_year_id,
                'start_date'         => $startDate,
                'end_date'           => $endDate,
                'agreed_price'       => $agreedPrice,
                'custom_monthly_fee' => $agreedPrice,
                'initial_quantity'   => $plan->isDayPackage() ? $plan->included_days : ($plan->isHourPackage() ? $plan->included_hours : null),
                'remaining_quantity' => $plan->isDayPackage() ? $plan->included_days : ($plan->isHourPackage() ? $plan->included_hours : null),
                'status'             => 'active',
                'notes'              => "Renewed from subscription #{$oldSub->id}. " . ($data['notes'] ?? ''),
                'created_by_user_id' => auth()->id(),
            ]);

            DB::commit();

            return [
                'status'  => true,
                'data'    => $newSub,
                'message' => __('Subscription renewed successfully. New subscription reference: #:id.', ['id' => $newSub->id]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to renew subscription: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Suspend subscription
     */
    public function suspend(int $subscriptionId, array $data)
    {
        DB::beginTransaction();
        try {
            $sub = ChildSubscription::where('id', $subscriptionId)->lockForUpdate()->firstOrFail();
            if ($sub->status === 'cancelled' || $sub->status === 'expired') {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Cannot suspend a cancelled or expired subscription.'),
                ];
            }

            $reason = $data['reason'] ?? $data['suspension_reason'] ?? __('Administrative suspension');
            $sub->status = 'suspended';
            $sub->suspended_at = now();
            $sub->suspension_reason = $reason;
            $sub->notes = trim(($sub->notes ?? '') . " [Suspended on " . now()->toDateString() . ": {$reason}]");
            $sub->save();

            DB::commit();

            return [
                'status'  => true,
                'data'    => $sub,
                'message' => __('Subscription #:id has been suspended.', ['id' => $sub->id]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to suspend subscription: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Resume subscription with optional validity extension
     */
    public function resume(int $subscriptionId, array $data = [])
    {
        DB::beginTransaction();
        try {
            $sub = ChildSubscription::where('id', $subscriptionId)->lockForUpdate()->firstOrFail();
            if (!in_array($sub->status, ['suspended', 'paused'])) {
                DB::rollBack();
                return [
                    'status'  => false,
                    'message' => __('Subscription is not currently suspended.'),
                ];
            }

            $suspendedAt = $sub->suspended_at ? Carbon::parse($sub->suspended_at) : now();
            $suspendedDays = max(0, $suspendedAt->diffInDays(now()));
            $extendValidity = isset($data['extend_validity']) ? filter_var($data['extend_validity'], FILTER_VALIDATE_BOOLEAN) : true;

            $sub->status = 'active';
            $sub->resumed_at = now();

            if ($extendValidity && $suspendedDays > 0 && $sub->end_date) {
                $sub->end_date = $sub->end_date->copy()->addDays($suspendedDays);
                $sub->notes = trim(($sub->notes ?? '') . " [Resumed on " . now()->toDateString() . ": extended by {$suspendedDays} days]");
            } else {
                $sub->notes = trim(($sub->notes ?? '') . " [Resumed on " . now()->toDateString() . "]");
            }

            $sub->save();

            DB::commit();

            return [
                'status'  => true,
                'data'    => $sub,
                'message' => __('Subscription #:id resumed successfully.' . ($extendValidity && $suspendedDays > 0 ? " Validity extended by {$suspendedDays} day(s)." : ''), ['id' => $sub->id]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to resume subscription: ') . $e->getMessage(),
            ];
        }
    }

    /**
     * Cancel subscription
     */
    public function cancel(int $subscriptionId, ?string $reason = null)
    {
        DB::beginTransaction();
        try {
            $sub = ChildSubscription::where('id', $subscriptionId)->lockForUpdate()->firstOrFail();
            $sub->status = 'cancelled';
            $sub->cancelled_at = now();
            $sub->cancellation_reason = $reason;
            $sub->end_date = now()->toDateString();
            if ($reason) {
                $sub->notes = trim(($sub->notes ?? '') . " [Cancelled on " . now()->toDateString() . ": {$reason}]");
            }
            $sub->save();

            DB::commit();

            return [
                'status'  => true,
                'data'    => $sub,
                'message' => __('Subscription #:id has been cancelled.', ['id' => $sub->id]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to cancel subscription.'),
            ];
        }
    }

    /**
     * Deducts day package usage when child is marked present or late
     */
    public function syncAttendanceCheckIn(ChildAttendance $attendance)
    {
        if (!in_array($attendance->status, ['present', 'late'])) {
            return null;
        }

        // Find active day package subscription for this child
        $sub = ChildSubscription::where('child_id', $attendance->child_id)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString());
            })
            ->whereHas('feePlan', function ($q) {
                $q->where('plan_type', 'day_pack');
            })
            ->lockForUpdate()
            ->first();

        if (!$sub) {
            return null;
        }

        // Idempotency check: Already deducted for this attendance session?
        $alreadyDeducted = SubscriptionUsageLedger::where('subscription_id', $sub->id)
            ->where('attendance_id', $attendance->id)
            ->where('is_reversal', false)
            ->exists();

        if ($alreadyDeducted) {
            return null;
        }

        return $this->deductUsage($sub->id, [
            'usage_quantity'   => 1.0,
            'unit'             => 'day',
            'transaction_date' => $attendance->attendance_date ? (is_string($attendance->attendance_date) ? $attendance->attendance_date : $attendance->attendance_date->format('Y-m-d')) : now()->toDateString(),
            'attendance_id'    => $attendance->id,
            'description'      => "Attendance Day deduction for " . ($attendance->attendance_date ?? now()->toDateString()),
        ]);
    }

    /**
     * Deducts hour package usage when child checks out with valid check_in and check_out times
     */
    public function syncAttendanceCheckOut(ChildAttendance $attendance)
    {
        if (empty($attendance->check_in_time) || empty($attendance->check_out_time)) {
            // Missing check-out time is handled explicitly: do not deduct arbitrary hours!
            return null;
        }

        // Find active hour package subscription
        $sub = ChildSubscription::where('child_id', $attendance->child_id)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString());
            })
            ->whereHas('feePlan', function ($q) {
                $q->whereIn('plan_type', ['hour_pack', 'hourly_pack']);
            })
            ->lockForUpdate()
            ->first();

        if (!$sub) {
            return null;
        }

        // Idempotency check
        $alreadyDeducted = SubscriptionUsageLedger::where('subscription_id', $sub->id)
            ->where('attendance_id', $attendance->id)
            ->where('is_reversal', false)
            ->exists();

        if ($alreadyDeducted) {
            return null;
        }

        // Calculate hours
        $inTime = Carbon::createFromTimeString($attendance->check_in_time);
        $outTime = Carbon::createFromTimeString($attendance->check_out_time);
        $minutes = $inTime->diffInMinutes($outTime);

        // Rounding rule: min 0.5 hour, ceil to nearest 0.5 hour (30 min step)
        $hours = max(0.5, ceil($minutes / 30) * 0.5);

        return $this->deductUsage($sub->id, [
            'usage_quantity'   => $hours,
            'unit'             => 'hour',
            'transaction_date' => $attendance->attendance_date ? (is_string($attendance->attendance_date) ? $attendance->attendance_date : $attendance->attendance_date->format('Y-m-d')) : now()->toDateString(),
            'attendance_id'    => $attendance->id,
            'description'      => "Care session deduction ({$minutes} mins, billed as {$hours} hrs) on " . ($attendance->attendance_date ?? now()->toDateString()),
        ]);
    }

    /**
     * Reconcile/reverse package usage when attendance is cancelled, deleted, or marked absent
     */
    public function reconcileAttendanceCancellation(ChildAttendance $attendance)
    {
        $ledgers = SubscriptionUsageLedger::where('attendance_id', $attendance->id)
            ->where('is_reversal', false)
            ->get();

        $reversals = [];
        foreach ($ledgers as $ledger) {
            $alreadyReversed = SubscriptionUsageLedger::where('reversal_of_id', $ledger->id)->exists();
            if (!$alreadyReversed) {
                $revResult = $this->reverseUsage(
                    $ledger->subscription_id,
                    $ledger->id,
                    "Attendance cancellation or absence for attendance record #{$attendance->id}"
                );
                $reversals[] = $revResult;
            }
        }

        return $reversals;
    }

    /**
     * Expire due subscriptions and mark zero balance packages as exhausted
     */
    public function expireDueSubscriptions(): array
    {
        $today = now()->toDateString();
        $expiredCount = 0;
        $exhaustedCount = 0;

        // 1. Mark expired subscriptions
        $toExpire = ChildSubscription::where('status', 'active')
            ->whereNotNull('end_date')
            ->where('end_date', '<', $today)
            ->get();

        foreach ($toExpire as $sub) {
            $sub->status = 'expired';
            $sub->save();
            $expiredCount++;
        }

        // 2. Mark exhausted packages
        $toExhaust = ChildSubscription::where('status', 'active')
            ->whereNotNull('initial_quantity')
            ->where('remaining_quantity', '<=', 0)
            ->get();

        foreach ($toExhaust as $sub) {
            $sub->status = 'exhausted';
            $sub->save();
            $exhaustedCount++;
        }

        return [
            'expired'   => $expiredCount,
            'exhausted' => $exhaustedCount,
        ];
    }

    /**
     * Load Subscription Reports Data
     */
    public function loadReportsViewData(): array
    {
        $this->clearRetunData();
        $this->initReturnData();

        $this->pageTitle('Subscription & Package Reports');
        $this->breadcrumb('Subscriptions', 'system.child-subscription.index');
        $this->breadcrumb('Reports', 'system.child-subscription.reports');

        $now = Carbon::now();
        $today = $now->toDateString();
        $in7Days = $now->copy()->addDays(7)->toDateString();

        $stats = [
            'total'          => ChildSubscription::count(),
            'active'         => ChildSubscription::where('status', 'active')->count(),
            'expiring_soon'  => ChildSubscription::where('status', 'active')
                                    ->whereNotNull('end_date')
                                    ->whereBetween('end_date', [$today, $in7Days])
                                    ->count(),
            'expired'        => ChildSubscription::where('status', 'expired')
                                    ->orWhere(function ($q) use ($today) {
                                        $q->where('status', 'active')->whereNotNull('end_date')->where('end_date', '<', $today);
                                    })->count(),
            'suspended'      => ChildSubscription::whereIn('status', ['suspended', 'paused'])->count(),
            'exhausted'      => ChildSubscription::where('status', 'exhausted')->count(),
            'total_revenue'  => ChildSubscription::sum('agreed_price'),
        ];

        // Expiring Soon List
        $expiringSubscriptions = ChildSubscription::with(['child', 'feePlan', 'enrollment.classroom'])
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [$today, $in7Days])
            ->orderBy('end_date')
            ->limit(20)
            ->get();

        // Low Balance Packages (<= 2 days or <= 4 hours remaining)
        $lowBalancePackages = ChildSubscription::with(['child', 'feePlan'])
            ->where('status', 'active')
            ->whereNotNull('initial_quantity')
            ->where('remaining_quantity', '>', 0)
            ->where('remaining_quantity', '<=', 4)
            ->orderBy('remaining_quantity')
            ->limit(20)
            ->get();

        $this->otherData([
            'stats'                 => $stats,
            'expiringSubscriptions' => $expiringSubscriptions,
            'lowBalancePackages'    => $lowBalancePackages,
        ]);

        return $this->retunData;
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $sub = $this->subscription_repository->find($id);
            $sub->delete(); // Soft delete
            DB::commit();

            return [
                'status'  => true,
                'message' => __('Subscription record removed successfully.'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return [
                'status'  => false,
                'message' => __('Failed to delete subscription record.'),
            ];
        }
    }

    public function getStatusList(): array
    {
        return [
            'active'    => __('Active'),
            'pending'   => __('Pending'),
            'suspended' => __('Suspended'),
            'paused'    => __('Paused'),
            'expired'   => __('Expired'),
            'exhausted' => __('Exhausted (0 Balance)'),
            'cancelled' => __('Cancelled'),
        ];
    }
}
