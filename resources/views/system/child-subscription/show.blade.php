@extends('system.layout')

@section('content')

    <!--begin::Row-->
    <div class="row g-5 g-xl-8">
        <!--begin::Subscription Details (Left Column)-->
        <div class="col-xl-4">
            <!--begin::Plan & Subscription Summary Card-->
            <div class="card card-flush mb-5 mb-xl-8">
                <div class="card-header pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">{{ __('Subscription Details') }}</span>
                        <span class="text-muted fw-bold fs-7">#{{ $result->id }} &bull; {{ $result->plan ? $result->plan->name_ar : '--' }}</span>
                    </h3>
                    <div class="card-toolbar">
                        @switch($result->status)
                            @case('active')
                                <span class="badge badge-success fs-7 fw-bolder">{{ __('Active') }}</span>
                                @break
                            @case('pending')
                                <span class="badge badge-warning fs-7 fw-bolder">{{ __('Pending') }}</span>
                                @break
                            @case('expired')
                                <span class="badge badge-danger fs-7 fw-bolder">{{ __('Expired') }}</span>
                                @break
                            @case('exhausted')
                                <span class="badge badge-secondary fs-7 fw-bolder">{{ __('Exhausted') }}</span>
                                @break
                            @case('cancelled')
                                <span class="badge badge-dark fs-7 fw-bolder">{{ __('Cancelled') }}</span>
                                @break
                            @default
                                <span class="badge badge-light fs-7">{{ ucfirst($result->status) }}</span>
                        @endswitch
                    </div>
                </div>

                <div class="card-body pt-2">
                    <!-- Child Profile Mini Widget -->
                    <div class="d-flex align-items-center p-3 bg-light rounded mb-5">
                        <div class="symbol symbol-50px symbol-circle me-3">
                            <img src="{{ $result->child ? $result->child->photo_asset : asset('assets/media/avatars/blank.png') }}" alt="{{ $result->child ? $result->child->full_name : '' }}" />
                        </div>
                        <div class="d-flex flex-column">
                            @if($result->child)
                                <a href="{{ route('system.child.show', $result->child_id) }}" class="text-gray-900 text-hover-primary fw-bolder fs-6">
                                    {{ $result->child->full_name_ar }}
                                </a>
                                <span class="text-muted fs-7">{{ $result->child->full_name_en ?: __('Child ID: #:id', ['id' => $result->child_id]) }}</span>
                            @else
                                <span class="text-gray-600">--</span>
                            @endif
                        </div>
                    </div>

                    <!-- Contractual Attributes -->
                    <div class="d-flex flex-column border-top pt-3">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Plan Name') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->plan ? $result->plan->name_ar : '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Plan Type') }}:</span>
                            @if($result->plan)
                                <span class="badge badge-light-primary fw-bold">{{ $result->plan->type_label }}</span>
                            @else
                                <span class="text-muted">--</span>
                            @endif
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Agreed Price') }}:</span>
                            <span class="text-success fw-bolder fs-6">{{ number_format($result->agreed_price, 2) }} {{ __($result->plan ? $result->plan->currency : center_currency()) }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Payment Status') }}:</span>
                            @switch($result->payment_status ?? 'unpaid')
                                @case('paid')
                                    <span class="badge badge-light-success fw-bolder">{{ __('Paid') }}</span>
                                    @break
                                @case('partially_paid')
                                    <span class="badge badge-light-warning fw-bolder">{{ __('Partially Paid') }}</span>
                                    @break
                                @default
                                    <span class="badge badge-light-danger fw-bolder">{{ __('Unpaid') }}</span>
                            @endswitch
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Start Date') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->start_date ? $result->start_date->format('Y-m-d') : '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Expiration Date') }}:</span>
                            <span class="text-gray-900 fw-bolder">
                                {{ $result->end_date ? $result->end_date->format('Y-m-d') : __('No Expiration') }}
                                @if($result->end_date && $result->end_date->isPast() && in_array($result->status, ['active', 'pending']))
                                    <span class="badge badge-light-danger ms-1">{{ __('Past Expiration') }}</span>
                                @endif
                            </span>
                        </div>

                        @if($result->isSuspended())
                            <div class="d-flex justify-content-between py-2 border-bottom bg-light-warning px-2 rounded">
                                <span class="text-warning fw-bolder">{{ __('Suspended On') }}:</span>
                                <span class="text-dark fw-bold">{{ $result->suspended_at ? $result->suspended_at->format('Y-m-d H:i') : '--' }}</span>
                            </div>
                            @if($result->suspension_reason)
                                <div class="py-2 border-bottom">
                                    <span class="text-muted fw-bold fs-8 d-block">{{ __('Suspension Reason') }}:</span>
                                    <span class="text-dark fs-7">{{ $result->suspension_reason }}</span>
                                </div>
                            @endif
                        @endif

                        @if($result->enrollment)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Classroom') }}:</span>
                                <span class="text-gray-900 fw-bold">
                                    {{ $result->enrollment->classroom ? $result->enrollment->classroom->name_ar : '--' }}
                                </span>
                            </div>
                        @endif

                        @if($result->notes)
                            <div class="py-2">
                                <span class="text-gray-600 fw-bold d-block mb-1">{{ __('Notes') }}:</span>
                                <div class="p-3 bg-light rounded text-gray-800 fs-7">{{ $result->notes }}</div>
                            </div>
                        @endif
                    </div>

                    <!-- Package Usage Progress Meter -->
                    @if($result->plan && $result->plan->isPackage())
                        @php
                            $percentage = $result->usage_percentage;
                            $rem = $result->remaining_quantity ?? 0;
                            $unit = $result->plan->isDayPackage() ? __('Days') : __('Hours');
                            $meterColor = 'bg-success';
                            if ($percentage >= 90 || $rem <= 0) {
                                $meterColor = 'bg-danger';
                            } elseif ($percentage >= 70) {
                                $meterColor = 'bg-warning';
                            }
                        @endphp
                        <div class="border rounded p-4 mt-4 bg-light-primary">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bolder text-gray-800">{{ __('Package Balance') }}</span>
                                <span class="fs-7 fw-bold text-gray-600">{{ $rem }} / {{ $result->initial_quantity }} {{ $unit }}</span>
                            </div>
                            <div class="progress h-8px w-100 bg-white">
                                <div class="progress-bar {{ $meterColor }}" role="progressbar" style="width: {{ $percentage }}%" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between fs-8 text-muted mt-2">
                                <span>{{ __('Used') }}: {{ $result->used_quantity }} {{ $unit }} ({{ $percentage }}%)</span>
                                <span>{{ __('Remaining') }}: {{ $rem }} {{ $unit }}</span>
                            </div>

                            @if($rem <= 0)
                                <div class="alert alert-danger d-flex align-items-center p-2 mt-3 mb-0 fs-8">
                                    <i class="fa fa-exclamation-triangle me-2 text-danger"></i>
                                    <span>{{ __('Package balance exhausted. Please renew or purchase a new package.') }}</span>
                                </div>
                            @elseif($percentage >= 80)
                                <div class="alert alert-warning d-flex align-items-center p-2 mt-3 mb-0 fs-8">
                                    <i class="fa fa-exclamation-circle me-2 text-warning"></i>
                                    <span>{{ __('Package is near exhaustion.') }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Action Buttons -->
                    <div class="d-flex flex-column gap-2 mt-6">
                        @if($result->plan && $result->plan->isPackage() && $result->status === 'active' && ($result->remaining_quantity ?? 0) > 0 && userCan('system.child-subscription.deduct-usage'))
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#deductUsageModal">
                                <i class="fa fa-minus-circle me-1"></i> {{ __('Record / Deduct Usage') }}
                            </button>
                        @endif

                        @if(userCan('system.child-subscription.suspend') && $result->status === 'active')
                            <button type="button" class="btn btn-light-warning btn-sm" data-bs-toggle="modal" data-bs-target="#suspendSubscriptionModal">
                                <i class="fa fa-pause me-1"></i> {{ __('Suspend Subscription') }}
                            </button>
                        @endif

                        @if(userCan('system.child-subscription.resume') && in_array($result->status, ['suspended', 'paused']))
                            <button type="button" class="btn btn-light-success btn-sm" data-bs-toggle="modal" data-bs-target="#resumeSubscriptionModal">
                                <i class="fa fa-play me-1"></i> {{ __('Resume Subscription') }}
                            </button>
                        @endif

                        @if($result->plan && $result->plan->isPackage() && userCan('system.child-subscription.deduct-usage'))
                            <form action="{{ route('system.child-subscription.reconcile', $result->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Reconcile and sync attendance sessions for this child package?') }}')">
                                @csrf
                                <button type="submit" class="btn btn-light-info btn-sm w-100">
                                    <i class="fa fa-sync me-1"></i> {{ __('Sync with Attendance') }}
                                </button>
                            </form>
                        @endif

                        @if(userCan('system.child-subscription.renew') && in_array($result->status, ['active', 'expired', 'exhausted']))
                            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#renewSubscriptionModal">
                                <i class="fa fa-sync-alt me-1"></i> {{ __('Renew Subscription') }}
                            </button>
                        @endif

                        @if(userCan('system.child-subscription.cancel') && in_array($result->status, ['active', 'pending', 'suspended', 'paused']))
                            <button type="button" class="btn btn-light-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelSubscriptionModal">
                                <i class="fa fa-ban me-1"></i> {{ __('Cancel Subscription') }}
                            </button>
                        @endif

                        @if(userCan('system.child-subscription.edit'))
                            <a href="{{ route('system.child-subscription.edit', $result->id) }}" class="btn btn-light-info btn-sm">
                                <i class="fa fa-edit me-1"></i> {{ __('Edit Subscription') }}
                            </a>
                        @endif

                        <a href="{{ route('system.child-subscription.index') }}" class="btn btn-light btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> {{ __('Back to Subscriptions') }}
                        </a>
                    </div>
                </div>
            </div>
            <!--end::Plan & Subscription Summary Card-->
        </div>
        <!--end::Subscription Details (Left Column)-->

        <!--begin::Right Column: Usage Ledger & Other Subscriptions-->
        <div class="col-xl-8">
            <!--begin::Usage History Card-->
            @if($result->plan && $result->plan->isPackage())
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header border-0 pt-5">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bolder fs-3 mb-1">
                                <i class="fa fa-history text-primary me-2"></i>{{ __('Auditable Usage Ledger') }}
                                <span class="badge badge-light-primary ms-2">{{ $result->usageLedgers->count() }}</span>
                            </span>
                            <span class="text-muted mt-1 fw-bold fs-7">{{ __('Transaction history of all package deductions and authorized reversals') }}</span>
                        </h3>
                    </div>

                    <div class="card-body py-3">
                        @if($result->usageLedgers->isEmpty())
                            <div class="alert alert-light-info border border-info border-dashed p-4 text-center">
                                <i class="fa fa-info-circle text-info fs-2x mb-2 d-block"></i>
                                <span class="fw-bold">{{ __('No usage recorded against this package yet.') }}</span>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-3 fs-7">
                                    <thead>
                                        <tr class="fw-bolder text-muted bg-light">
                                            <th class="ps-4 min-w-100px rounded-start">{{ __('Date') }}</th>
                                            <th class="min-w-80px">{{ __('Quantity') }}</th>
                                            <th class="min-w-70px">{{ __('Unit') }}</th>
                                            <th class="min-w-150px">{{ __('Description / Note') }}</th>
                                            <th class="min-w-100px">{{ __('Staff') }}</th>
                                            <th class="min-w-90px">{{ __('Status') }}</th>
                                            <th class="min-w-80px text-end pe-4 rounded-end">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($result->usageLedgers as $ledger)
                                            <tr class="{{ $ledger->is_reversal ? 'bg-light-danger opacity-75' : '' }}">
                                                <td class="ps-4 fw-bold">
                                                    {{ $ledger->transaction_date ? $ledger->transaction_date->format('Y-m-d') : '--' }}
                                                </td>
                                                <td>
                                                    <span class="fw-bolder {{ $ledger->is_reversal ? 'text-success' : 'text-danger' }}">
                                                        {{ $ledger->is_reversal ? '+' : '-' }}{{ $ledger->usage_quantity }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-light">{{ __(ucfirst($ledger->unit)) }}</span>
                                                </td>
                                                <td>
                                                    <div>{{ $ledger->description ?: '--' }}</div>
                                                    @if($ledger->attendance)
                                                        <div class="text-muted fs-8">
                                                            <i class="fa fa-calendar-check me-1"></i>{{ __('Attendance') }} #{{ $ledger->attendance_id }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="text-gray-800">{{ $ledger->createdBy ? $ledger->createdBy->name : '--' }}</span>
                                                </td>
                                                <td>
                                                    @if($ledger->is_reversal)
                                                        <span class="badge badge-light-danger">{{ __('Reversal Entry') }}</span>
                                                    @else
                                                        <span class="badge badge-light-success">{{ __('Charge') }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    @if(!$ledger->is_reversal && userCan('system.child-subscription.reverse-usage'))
                                                        <button type="button" class="btn btn-icon btn-light-warning btn-sm"
                                                                title="{{ __('Reverse this entry') }}"
                                                                onclick="openReverseModal('{{ $ledger->id }}', '{{ $ledger->usage_quantity }} {{ $ledger->unit }}')">
                                                            <i class="fa fa-undo"></i>
                                                        </button>
                                                    @else
                                                        <span class="text-muted fs-8">--</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
            <!--end::Usage History Card-->

            <!--begin::Other Subscriptions for this Child-->
            @php
                $childSubscriptions = \App\Models\ChildSubscription::where('child_id', $result->child_id)
                    ->where('id', '!=', $result->id)
                    ->with('plan')
                    ->orderBy('created_at', 'desc')
                    ->get();
            @endphp
            <div class="card mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">
                            <i class="fa fa-layer-group text-primary me-2"></i>{{ __('Other Subscriptions for Child') }}
                            <span class="badge badge-light-primary ms-2">{{ $childSubscriptions->count() }}</span>
                        </span>
                        <span class="text-muted mt-1 fw-bold fs-7">{{ __('Previous and additional subscription records') }}</span>
                    </h3>
                </div>

                <div class="card-body py-3">
                    @if($childSubscriptions->isEmpty())
                        <div class="text-muted fst-italic py-3 text-center">{{ __('No other subscription history recorded for this child.') }}</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-3 fs-7">
                                <thead>
                                    <tr class="fw-bolder text-muted bg-light">
                                        <th class="ps-4 min-w-120px rounded-start">{{ __('Plan') }}</th>
                                        <th class="min-w-90px">{{ __('Type') }}</th>
                                        <th class="min-w-90px">{{ __('Start Date') }}</th>
                                        <th class="min-w-90px">{{ __('End Date') }}</th>
                                        <th class="min-w-80px">{{ __('Price') }}</th>
                                        <th class="min-w-80px">{{ __('Status') }}</th>
                                        <th class="min-w-60px text-end pe-4 rounded-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($childSubscriptions as $sub)
                                        <tr>
                                            <td class="ps-4 fw-bold">
                                                <a href="{{ route('system.child-subscription.show', $sub->id) }}" class="text-gray-900 text-hover-primary">
                                                    {{ $sub->plan ? $sub->plan->name_ar : '--' }}
                                                </a>
                                            </td>
                                            <td>
                                                <span class="badge badge-light">{{ $sub->plan ? $sub->plan->type_label : '--' }}</span>
                                            </td>
                                            <td>{{ $sub->start_date ? $sub->start_date->format('Y-m-d') : '--' }}</td>
                                            <td>{{ $sub->end_date ? $sub->end_date->format('Y-m-d') : '--' }}</td>
                                            <td class="fw-bold">{{ number_format($sub->agreed_price, 2) }}</td>
                                            <td>
                                                @switch($sub->status)
                                                    @case('active') <span class="badge badge-light-success">{{ __('Active') }}</span> @break
                                                    @case('pending') <span class="badge badge-light-warning">{{ __('Pending') }}</span> @break
                                                    @case('expired') <span class="badge badge-light-danger">{{ __('Expired') }}</span> @break
                                                    @case('exhausted') <span class="badge badge-light-secondary">{{ __('Exhausted') }}</span> @break
                                                    @case('cancelled') <span class="badge badge-light-dark">{{ __('Cancelled') }}</span> @break
                                                    @default <span class="badge badge-light">{{ $sub->status }}</span>
                                                @endswitch
                                            </td>
                                            <td class="text-end pe-4">
                                                <a href="{{ route('system.child-subscription.show', $sub->id) }}" class="btn btn-icon btn-light btn-sm">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            <!--end::Other Subscriptions-->
        </div>
        <!--end::Right Column-->
    </div>
    <!--end::Row-->

    <!--begin::Modal: Deduct Usage-->
    @if($result->plan && $result->plan->isPackage())
        <div class="modal fade" id="deductUsageModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered mw-500px">
                <div class="modal-content">
                    <form action="{{ route('system.child-subscription.deduct-usage', $result->id) }}" method="POST" id="deductUsageForm">
                        @csrf
                        <div class="modal-header">
                            <h2 class="fw-bolder">{{ __('Record Package Usage') }}</h2>
                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                <i class="fa fa-times"></i>
                            </div>
                        </div>
                        <div class="modal-body py-5 px-lg-8">
                            <div class="alert alert-light-primary border border-primary border-dashed p-3 mb-4">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="fw-bold">{{ __('Current Remaining Balance') }}:</span>
                                    <span class="fw-bolder text-primary fs-6">{{ $result->remaining_quantity }} {{ $result->plan->isDayPackage() ? __('Days') : __('Hours') }}</span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="required form-label">{{ __('Usage Quantity') }} ({{ $result->plan->isDayPackage() ? __('Days') : __('Hours') }})</label>
                                <input type="number" step="{{ $result->plan->isDayPackage() ? '1' : '0.25' }}" min="0.01" max="{{ $result->remaining_quantity }}"
                                       name="usage_quantity" class="form-control form-control-solid" required
                                       value="{{ $result->plan->isDayPackage() ? '1' : '1' }}" />
                            </div>

                            <div class="mb-4">
                                <label class="required form-label">{{ __('Transaction Date') }}</label>
                                <input type="date" name="transaction_date" class="form-control form-control-solid" value="{{ date('Y-m-d') }}" required />
                            </div>

                            <div class="mb-4">
                                <label class="form-label">{{ __('Reason / Description') }}</label>
                                <textarea name="description" class="form-control form-control-solid" rows="2" placeholder="{{ __('e.g., Session attended, extra activities, etc.') }}"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __('Confirm Deduction') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
    <!--end::Modal: Deduct Usage-->

    <!--begin::Modal: Reverse Usage-->
    <div class="modal fade" id="reverseUsageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <form action="{{ route('system.child-subscription.reverse-usage', $result->id) }}" method="POST" id="reverseUsageForm">
                    @csrf
                    <input type="hidden" name="ledger_id" id="reverse_ledger_id" value="" />
                    <div class="modal-header">
                        <h2 class="fw-bolder text-warning">{{ __('Reverse Usage Entry') }}</h2>
                        <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                            <i class="fa fa-times"></i>
                        </div>
                    </div>
                    <div class="modal-body py-5 px-lg-8">
                        <div class="alert alert-warning d-flex align-items-center p-3 mb-4">
                            <i class="fa fa-exclamation-triangle fs-2 text-warning me-3"></i>
                            <div>
                                <span class="fw-bold">{{ __('You are about to reverse this entry and refund') }}:</span>
                                <span class="fw-bolder" id="reverse_quantity_label">--</span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="required form-label">{{ __('Reason for Reversal') }}</label>
                            <textarea name="reason" class="form-control form-control-solid" rows="3" required placeholder="{{ __('State the reason for this authorized correction...') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-warning">{{ __('Confirm Reversal & Refund') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Modal: Reverse Usage-->

    <!--begin::Modal: Renew Subscription-->
    <div class="modal fade" id="renewSubscriptionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <form action="{{ route('system.child-subscription.renew', $result->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h2 class="fw-bolder">{{ __('Renew Subscription') }}</h2>
                        <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                            <i class="fa fa-times"></i>
                        </div>
                    </div>
                    <div class="modal-body py-5 px-lg-8">
                        <p class="text-gray-700 fs-7 mb-4">
                            {{ __('A new subscription record will be created preserving the previous subscription history. Select the start date for the new billing cycle or package.') }}
                        </p>

                        <div class="mb-4">
                            <label class="required form-label">{{ __('Renewal Start Date') }}</label>
                            @php
                                $suggestedStart = $result->end_date ? $result->end_date->copy()->addDay()->format('Y-m-d') : date('Y-m-d');
                            @endphp
                            <input type="date" name="start_date" class="form-control form-control-solid" value="{{ $suggestedStart }}" required />
                        </div>

                        <div class="mb-4">
                            <label class="form-label">{{ __('Renewal Notes') }}</label>
                            <textarea name="notes" class="form-control form-control-solid" rows="2" placeholder="{{ __('Optional renewal notes...') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success">{{ __('Create Renewal') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Modal: Renew Subscription-->

    <!--begin::Modal: Cancel Subscription-->
    <div class="modal fade" id="cancelSubscriptionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <form action="{{ route('system.child-subscription.cancel', $result->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h2 class="fw-bolder text-danger">{{ __('Cancel Subscription') }}</h2>
                        <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                            <i class="fa fa-times"></i>
                        </div>
                    </div>
                    <div class="modal-body py-5 px-lg-8">
                        <div class="alert alert-danger d-flex align-items-center p-3 mb-4">
                            <i class="fa fa-exclamation-triangle fs-2 text-danger me-3"></i>
                            <div>
                                <span class="fw-bold">{{ __('Are you sure you want to cancel this subscription? It will immediately stop any package balance deductions.') }}</span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">{{ __('Cancellation Reason / Notes') }}</label>
                            <textarea name="reason" class="form-control form-control-solid" rows="3" placeholder="{{ __('State why the subscription is being cancelled...') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('Confirm Cancellation') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Modal: Cancel Subscription-->

    <!--begin::Modal: Suspend Subscription-->
    <div class="modal fade" id="suspendSubscriptionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <form action="{{ route('system.child-subscription.suspend', $result->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h2 class="fw-bolder text-warning">{{ __('Suspend Subscription') }}</h2>
                        <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                            <i class="fa fa-times"></i>
                        </div>
                    </div>
                    <div class="modal-body py-5 px-lg-8">
                        <p class="text-gray-700 fs-7 mb-4">
                            {{ __('Suspending a subscription temporarily halts active status and freezes balance usage until resumed.') }}
                        </p>

                        <div class="mb-4">
                            <label class="required form-label">{{ __('Suspension Reason') }}</label>
                            <textarea name="reason" class="form-control form-control-solid" rows="3" placeholder="{{ __('Reason for temporary suspension...') }}" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-warning">{{ __('Confirm Suspension') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Modal: Suspend Subscription-->

    <!--begin::Modal: Resume Subscription-->
    <div class="modal fade" id="resumeSubscriptionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <form action="{{ route('system.child-subscription.resume', $result->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h2 class="fw-bolder text-success">{{ __('Resume Subscription') }}</h2>
                        <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                            <i class="fa fa-times"></i>
                        </div>
                    </div>
                    <div class="modal-body py-5 px-lg-8">
                        <p class="text-gray-700 fs-7 mb-4">
                            {{ __('Resuming restores active status. You can optionally extend the expiration date by the number of days the subscription was on hold.') }}
                        </p>

                        <div class="form-check form-switch form-check-custom form-check-solid mb-4">
                            <input class="form-check-input" type="checkbox" name="extend_validity" value="1" id="extend_validity" checked />
                            <label class="form-check-label fw-bold text-gray-800" for="extend_validity">
                                {{ __('Extend expiration date by duration of suspension') }}
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success">{{ __('Confirm Resumption') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Modal: Resume Subscription-->

@endsection

@section('scripts')
<script>
    function openReverseModal(ledgerId, quantityLabel) {
        document.getElementById('reverse_ledger_id').value = ledgerId;
        document.getElementById('reverse_quantity_label').innerText = quantityLabel;
        var modal = new bootstrap.Modal(document.getElementById('reverseUsageModal'));
        modal.show();
    }
</script>
@endsection
