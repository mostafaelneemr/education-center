@extends('system.layout')

@section('content')

    <!--begin::Stats Summary Cards-->
    <div class="row g-5 g-xl-8 mb-5 mb-xl-8">
        <!-- Total Active -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card card-flush h-100 bg-light-primary border-primary border-dashed border">
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="symbol symbol-40px symbol-circle bg-white me-3 p-2 text-primary shadow-sm">
                            <i class="fa fa-id-badge fs-3"></i>
                        </div>
                        <div>
                            <span class="fs-7 text-muted fw-bold d-block">{{ __('Active Subscriptions') }}</span>
                            <span class="fs-2x fw-bolder text-primary">{{ number_format($stats['active']) }}</span>
                        </div>
                    </div>
                    <span class="fs-8 text-muted">{{ __('Currently valid and operational') }}</span>
                </div>
            </div>
        </div>

        <!-- Expiring Soon (7 Days) -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card card-flush h-100 bg-light-warning border-warning border-dashed border">
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="symbol symbol-40px symbol-circle bg-white me-3 p-2 text-warning shadow-sm">
                            <i class="fa fa-clock fs-3"></i>
                        </div>
                        <div>
                            <span class="fs-7 text-muted fw-bold d-block">{{ __('Expiring (7 Days)') }}</span>
                            <span class="fs-2x fw-bolder text-warning">{{ number_format($stats['expiring_soon']) }}</span>
                        </div>
                    </div>
                    <span class="fs-8 text-muted">{{ __('Requires renewal follow-up') }}</span>
                </div>
            </div>
        </div>

        <!-- Expired -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card card-flush h-100 bg-light-danger border-danger border-dashed border">
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="symbol symbol-40px symbol-circle bg-white me-3 p-2 text-danger shadow-sm">
                            <i class="fa fa-calendar-times fs-3"></i>
                        </div>
                        <div>
                            <span class="fs-7 text-muted fw-bold d-block">{{ __('Expired') }}</span>
                            <span class="fs-2x fw-bolder text-danger">{{ number_format($stats['expired']) }}</span>
                        </div>
                    </div>
                    <span class="fs-8 text-muted">{{ __('Past expiration date') }}</span>
                </div>
            </div>
        </div>

        <!-- Suspended -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card card-flush h-100 bg-light-info border-info border-dashed border">
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="symbol symbol-40px symbol-circle bg-white me-3 p-2 text-info shadow-sm">
                            <i class="fa fa-pause fs-3"></i>
                        </div>
                        <div>
                            <span class="fs-7 text-muted fw-bold d-block">{{ __('Suspended') }}</span>
                            <span class="fs-2x fw-bolder text-info">{{ number_format($stats['suspended']) }}</span>
                        </div>
                    </div>
                    <span class="fs-8 text-muted">{{ __('Temporarily on hold') }}</span>
                </div>
            </div>
        </div>

        <!-- Exhausted -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card card-flush h-100 bg-light-secondary border-secondary border-dashed border">
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="symbol symbol-40px symbol-circle bg-white me-3 p-2 text-dark shadow-sm">
                            <i class="fa fa-battery-empty fs-3"></i>
                        </div>
                        <div>
                            <span class="fs-7 text-muted fw-bold d-block">{{ __('Exhausted (0 Bal)') }}</span>
                            <span class="fs-2x fw-bolder text-dark">{{ number_format($stats['exhausted']) }}</span>
                        </div>
                    </div>
                    <span class="fs-8 text-muted">{{ __('Packages with 0 balance') }}</span>
                </div>
            </div>
        </div>

        <!-- Total Agreed Value -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card card-flush h-100 bg-light-success border-success border-dashed border">
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="symbol symbol-40px symbol-circle bg-white me-3 p-2 text-success shadow-sm">
                            <i class="fa fa-money-bill-wave fs-3"></i>
                        </div>
                        <div>
                            <span class="fs-7 text-muted fw-bold d-block">{{ __('Contract Value') }}</span>
                            <span class="fs-3 fw-bolder text-success">{{ number_format($stats['total_revenue'], 2) }}</span>
                        </div>
                    </div>
                    <span class="fs-8 text-muted">{{ __('Total contracted fees') }}</span>
                </div>
            </div>
        </div>
    </div>
    <!--end::Stats Summary Cards-->

    <!--begin::Row for Detailed Lists-->
    <div class="row g-5 g-xl-8">
        <!-- Subscriptions Expiring Soon -->
        <div class="col-xl-6">
            <div class="card card-flush h-xl-100">
                <div class="card-header pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-4 mb-1">
                            <i class="fa fa-exclamation-triangle text-warning me-2"></i>{{ __('Subscriptions Expiring Soon (Next 7 Days)') }}
                        </span>
                        <span class="text-muted fw-bold fs-7">{{ __('Proactively reach out to parents for contract renewals') }}</span>
                    </h3>
                </div>

                <div class="card-body py-3">
                    @if($expiringSubscriptions->isEmpty())
                        <div class="alert alert-light-success border border-success border-dashed p-4 text-center my-4">
                            <i class="fa fa-check-circle text-success fs-2x mb-2 d-block"></i>
                            <span class="fw-bold">{{ __('No active subscriptions expiring within the next 7 days.') }}</span>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-3 fs-7">
                                <thead>
                                    <tr class="fw-bolder text-muted bg-light">
                                        <th class="ps-3">{{ __('Child') }}</th>
                                        <th>{{ __('Plan / Package') }}</th>
                                        <th>{{ __('End Date') }}</th>
                                        <th>{{ __('Remaining') }}</th>
                                        <th class="text-end pe-3">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($expiringSubscriptions as $sub)
                                        @php
                                            $daysLeft = $sub->daysUntilExpiry();
                                        @endphp
                                        <tr>
                                            <td class="ps-3">
                                                <div class="d-flex align-items-center">
                                                    <div class="symbol symbol-30px symbol-circle me-2">
                                                        <img src="{{ $sub->child ? $sub->child->photo_asset : asset('assets/media/avatars/blank.png') }}" alt="" />
                                                    </div>
                                                    <div>
                                                        <a href="{{ route('system.child.show', $sub->child_id) }}" class="text-gray-900 text-hover-primary fw-bolder">
                                                            {{ $sub->child ? $sub->child->full_name : '--' }}
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-dark fw-bold">{{ $sub->feePlan ? $sub->feePlan->full_name : '--' }}</span>
                                            </td>
                                            <td>
                                                <span class="font-monospace fw-bold text-dark">{{ $sub->end_date ? $sub->end_date->format('Y-m-d') : '--' }}</span>
                                            </td>
                                            <td>
                                                @if($daysLeft !== null)
                                                    @if($daysLeft <= 1)
                                                        <span class="badge badge-danger">{{ __('Today / Tomorrow') }}</span>
                                                    @else
                                                        <span class="badge badge-warning">{{ __(':days days', ['days' => $daysLeft]) }}</span>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="text-end pe-3">
                                                <a href="{{ route('system.child-subscription.show', $sub->id) }}" class="btn btn-sm btn-icon btn-light-primary" title="{{ __('View') }}">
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
        </div>

        <!-- Low Balance Packages -->
        <div class="col-xl-6">
            <div class="card card-flush h-xl-100">
                <div class="card-header pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-4 mb-1">
                            <i class="fa fa-battery-half text-danger me-2"></i>{{ __('Low Balance Packages') }}
                        </span>
                        <span class="text-muted fw-bold fs-7">{{ __('Active packages with 4 or fewer remaining days / hours') }}</span>
                    </h3>
                </div>

                <div class="card-body py-3">
                    @if($lowBalancePackages->isEmpty())
                        <div class="alert alert-light-success border border-success border-dashed p-4 text-center my-4">
                            <i class="fa fa-check-circle text-success fs-2x mb-2 d-block"></i>
                            <span class="fw-bold">{{ __('All active packages currently have healthy balances.') }}</span>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-3 fs-7">
                                <thead>
                                    <tr class="fw-bolder text-muted bg-light">
                                        <th class="ps-3">{{ __('Child') }}</th>
                                        <th>{{ __('Package') }}</th>
                                        <th style="min-width: 140px;">{{ __('Balance') }}</th>
                                        <th class="text-end pe-3">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lowBalancePackages as $sub)
                                        @php
                                            $rem = floatval($sub->remaining_quantity);
                                            $init = floatval($sub->initial_quantity ?: 1);
                                            $pct = round(($sub->used_quantity / $init) * 100);
                                            $unit = $sub->feePlan && $sub->feePlan->isDayPackage() ? __('Days') : __('Hours');
                                        @endphp
                                        <tr>
                                            <td class="ps-3">
                                                <div class="d-flex align-items-center">
                                                    <div class="symbol symbol-30px symbol-circle me-2">
                                                        <img src="{{ $sub->child ? $sub->child->photo_asset : asset('assets/media/avatars/blank.png') }}" alt="" />
                                                    </div>
                                                    <div>
                                                        <a href="{{ route('system.child.show', $sub->child_id) }}" class="text-gray-900 text-hover-primary fw-bolder">
                                                            {{ $sub->child ? $sub->child->full_name : '--' }}
                                                        </a>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-dark fw-bold">{{ $sub->feePlan ? $sub->feePlan->full_name : '--' }}</span>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <div class="d-flex justify-content-between fs-8 fw-bold mb-1">
                                                        <span class="text-danger">{{ $rem }} {{ $unit }} {{ __('left') }}</span>
                                                        <span class="text-muted">{{ $init }} {{ $unit }}</span>
                                                    </div>
                                                    <div class="progress h-6px rounded bg-light-secondary">
                                                        <div class="progress-bar bg-danger" role="progressbar" style="width: {{ 100 - $pct }}%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-3">
                                                <a href="{{ route('system.child-subscription.show', $sub->id) }}" class="btn btn-sm btn-icon btn-light-primary" title="{{ __('View') }}">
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
        </div>
    </div>
    <!--end::Row for Detailed Lists-->

@endsection
