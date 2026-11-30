@extends('system.layout')

@section('content')

    <!--begin::Filter Bar-->
    <div class="card mb-6">
        <div class="card-body py-4">
            <form method="GET" action="{{ route('system.attendance.reports') }}" id="reportFilterForm">
                <div class="row g-4 align-items-end">
                    <div class="col-lg-3 col-md-4">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Classroom') }}</label>
                        <select name="classroom_id" class="form-select form-select-solid" onchange="$('#reportFilterForm').submit()">
                            <option value="">{{ __('All Classrooms') }}</option>
                            @foreach($classrooms as $id => $name)
                                <option value="{{ $id }}" {{ $classroomId == $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-4">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Date From') }}</label>
                        <input type="date" name="date_from" class="form-control form-control-solid" value="{{ $dateFrom }}" />
                    </div>

                    <div class="col-lg-3 col-md-4">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Date To') }}</label>
                        <input type="date" name="date_to" class="form-control form-control-solid" value="{{ $dateTo }}" />
                    </div>

                    <div class="col-lg-3 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa fa-filter me-1"></i> {{ __('Apply Filters') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!--end::Filter Bar-->

    <!--begin::Summary Counters Row-->
    <div class="row g-5 g-xl-8 mb-6">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-primary border border-primary border-dashed">
                <div class="card-body py-4 text-center">
                    <span class="fs-2 fw-bolder text-primary d-block">{{ $totalRecords }}</span>
                    <span class="fs-7 fw-bold text-gray-600">{{ __('Total Attendance Records') }}</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-success border border-success border-dashed">
                <div class="card-body py-4 text-center">
                    <span class="fs-2 fw-bolder text-success d-block">{{ $presentCount + $lateCount }} ({{ $presentRate }}%)</span>
                    <span class="fs-7 fw-bold text-gray-600">{{ __('Present & Late (Attendance Rate)') }}</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-danger border border-danger border-dashed">
                <div class="card-body py-4 text-center">
                    <span class="fs-2 fw-bolder text-danger d-block">{{ $absentCount }} ({{ $absentRate }}%)</span>
                    <span class="fs-7 fw-bold text-gray-600">{{ __('Unexcused Absences') }}</span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-info border border-info border-dashed">
                <div class="card-body py-4 text-center">
                    <span class="fs-2 fw-bolder text-info d-block">{{ $excusedCount }}</span>
                    <span class="fs-7 fw-bold text-gray-600">{{ __('Excused & Sick Absences') }}</span>
                </div>
            </div>
        </div>
    </div>
    <!--end::Summary Counters Row-->

    <!--begin::Classroom Summaries Card-->
    <div class="card mb-6">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1">
                    <i class="fa fa-chart-pie text-primary me-2"></i> {{ __('Attendance Summary by Classroom') }}
                </span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Calculated for period') }} {{ $dateFrom }} {{ __('to') }} {{ $dateTo }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="table-responsive">
                <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                    <thead>
                        <tr class="fw-bolder text-muted bg-light">
                            <th class="ps-4 min-w-150px rounded-start">{{ __('Classroom') }}</th>
                            <th class="min-w-100px text-center">{{ __('Total Records') }}</th>
                            <th class="min-w-100px text-center">{{ __('Present / Late') }}</th>
                            <th class="min-w-100px text-center">{{ __('Absent') }}</th>
                            <th class="min-w-100px text-center">{{ __('Excused') }}</th>
                            <th class="min-w-150px rounded-end">{{ __('Attendance Rate') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classroomSummaries as $row)
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex flex-column">
                                        <span class="text-dark fw-bolder fs-6">{{ $row['classroom']->full_name }}</span>
                                        <span class="text-muted fs-8">{{ $row['classroom']->ageGroup?->name_ar }}</span>
                                    </div>
                                </td>
                                <td class="text-center font-monospace fw-bold">{{ $row['total'] }}</td>
                                <td class="text-center">
                                    <span class="badge badge-light-success font-monospace fw-bold">{{ $row['present'] }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light-danger font-monospace fw-bold">{{ $row['absent'] }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light-info font-monospace fw-bold">{{ $row['excused'] }}</span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="fs-7 fw-bolder me-2 font-monospace">{{ $row['present_rate'] }}%</span>
                                        <div class="progress h-6px w-100 bg-light-primary">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $row['present_rate'] }}%"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-6 text-muted">{{ __('No classrooms found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!--end::Classroom Summaries Card-->

    <!--begin::Active Visits (Currently In Center) Card-->
    <div class="card">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1">
                    <i class="fa fa-walking text-warning me-2"></i> {{ __('Active Center Visits (Checked-in, Not Checked-out Today)') }}
                </span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Real-time head count for students currently in nursery/center') }}</span>
            </h3>
            <div class="card-toolbar">
                <span class="badge badge-light-warning fs-7 fw-bolder px-3 py-2">
                    {{ count($activeVisits) }} {{ __('Students In Center') }}
                </span>
            </div>
        </div>
        <div class="card-body pt-3">
            @if($activeVisits->isEmpty())
                <div class="text-center py-8 text-muted">
                    <i class="fa fa-user-check fs-2x mb-2 d-block text-success"></i>
                    {{ __('All checked-in students have checked out for today.') }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                        <thead>
                            <tr class="fw-bolder text-muted bg-light">
                                <th class="ps-4 min-w-150px rounded-start">{{ __('Student') }}</th>
                                <th class="min-w-120px">{{ __('Classroom') }}</th>
                                <th class="min-w-100px text-center">{{ __('Check-In Time') }}</th>
                                <th class="min-w-120px">{{ __('Recorded By') }}</th>
                                <th class="min-w-100px text-end pe-4 rounded-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeVisits as $visit)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-35px symbol-circle me-3">
                                                <img src="{{ $visit->child->photo_asset }}" alt="{{ $visit->child->full_name }}" />
                                            </div>
                                            <div class="d-flex flex-column">
                                                <a href="{{ route('system.child.show', $visit->child_id) }}" class="text-dark fw-bolder text-hover-primary fs-6">
                                                    {{ $visit->child->full_name }}
                                                </a>
                                                <span class="text-muted fs-8">{{ $visit->child->student_code }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $visit->classroom?->full_name ?: '--' }}</td>
                                    <td class="text-center font-monospace fw-bolder text-dark">{{ substr($visit->check_in_time, 0, 5) }}</td>
                                    <td>{{ $visit->checkInBy?->name ?: '--' }}</td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('system.attendance.daily') }}" class="btn btn-sm btn-light-primary py-1 px-3">
                                            <i class="fa fa-sign-out-alt me-1"></i> {{ __('Check-Out') }}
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
    <!--end::Active Visits Card-->

@endsection
