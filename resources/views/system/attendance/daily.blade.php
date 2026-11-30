@extends('system.layout')

@section('content')

    <!--begin::Summary Counters Row-->
    <div class="row g-4 g-xl-6 mb-6">
        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('system.attendance.daily', array_merge(request()->all(), ['status_filter' => 'all'])) }}" class="card bg-light-primary border border-primary border-dashed h-100 text-decoration-none">
                <div class="card-body py-3 px-3 text-center">
                    <span class="fs-4 fw-bolder text-primary d-block">{{ $counts['total'] }}</span>
                    <span class="fs-8 fw-bold text-gray-700">{{ __('Total Eligible') }}</span>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('system.attendance.daily', array_merge(request()->all(), ['status_filter' => 'present'])) }}" class="card bg-light-success border border-success border-dashed h-100 text-decoration-none">
                <div class="card-body py-3 px-3 text-center">
                    <span class="fs-4 fw-bolder text-success d-block">{{ $counts['present'] }}</span>
                    <span class="fs-8 fw-bold text-gray-700">{{ __('Present') }}</span>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('system.attendance.daily', array_merge(request()->all(), ['status_filter' => 'late'])) }}" class="card bg-light-warning border border-warning border-dashed h-100 text-decoration-none">
                <div class="card-body py-3 px-3 text-center">
                    <span class="fs-4 fw-bolder text-warning d-block">{{ $counts['late'] }}</span>
                    <span class="fs-8 fw-bold text-gray-700">{{ __('Late') }}</span>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('system.attendance.daily', array_merge(request()->all(), ['status_filter' => 'absent'])) }}" class="card bg-light-danger border border-danger border-dashed h-100 text-decoration-none">
                <div class="card-body py-3 px-3 text-center">
                    <span class="fs-4 fw-bolder text-danger d-block">{{ $counts['absent'] }}</span>
                    <span class="fs-8 fw-bold text-gray-700">{{ __('Absent') }}</span>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('system.attendance.daily', array_merge(request()->all(), ['status_filter' => 'checked_in_active'])) }}" class="card bg-light-dark border border-dark border-dashed h-100 text-decoration-none">
                <div class="card-body py-3 px-3 text-center">
                    <span class="fs-4 fw-bolder text-dark d-block">{{ $counts['checked_in_active'] }}</span>
                    <span class="fs-8 fw-bold text-primary">{{ __('In Center Now') }}</span>
                </div>
            </a>
        </div>

        <div class="col-xl-2 col-md-4 col-6">
            <a href="{{ route('system.attendance.daily', array_merge(request()->all(), ['status_filter' => 'not_recorded'])) }}" class="card bg-light-secondary border border-secondary border-dashed h-100 text-decoration-none">
                <div class="card-body py-3 px-3 text-center">
                    <span class="fs-4 fw-bolder text-muted d-block">{{ $counts['not_recorded'] }}</span>
                    <span class="fs-8 fw-bold text-gray-600">{{ __('Not Recorded') }}</span>
                </div>
            </a>
        </div>
    </div>
    <!--end::Summary Counters Row-->

    <!--begin::Filter Bar-->
    <div class="card mb-6">
        <div class="card-body py-4">
            <form method="GET" action="{{ route('system.attendance.daily') }}" id="dailyFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-2 col-md-3">
                        <label class="form-label fs-8 fw-bolder text-gray-700">{{ __('Date') }}</label>
                        <input type="date" name="date" class="form-control form-control-solid form-control-sm" value="{{ $selectedDate }}" onchange="$('#dailyFilterForm').submit()" />
                    </div>

                    <div class="col-lg-2 col-md-3">
                        <label class="form-label fs-8 fw-bolder text-gray-700">{{ __('Academic Year') }}</label>
                        <select name="academic_year_id" class="form-select form-select-solid form-select-sm" onchange="$('#dailyFilterForm').submit()">
                            <option value="">{{ __('All Academic Years') }}</option>
                            @foreach($academicYears as $yId => $yName)
                                <option value="{{ $yId }}" {{ $selectedAcademicYearId == $yId ? 'selected' : '' }}>{{ $yName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-3">
                        <label class="form-label fs-8 fw-bolder text-gray-700">{{ __('Classroom') }}</label>
                        <select name="classroom_id" class="form-select form-select-solid form-select-sm" onchange="$('#dailyFilterForm').submit()">
                            <option value="">{{ __('All Classrooms') }}</option>
                            @foreach($classrooms as $cId => $cName)
                                <option value="{{ $cId }}" {{ $selectedClassroomId == $cId ? 'selected' : '' }}>{{ $cName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-3">
                        <label class="form-label fs-8 fw-bolder text-gray-700">{{ __('Status Filter') }}</label>
                        <select name="status_filter" class="form-select form-select-solid form-select-sm" onchange="$('#dailyFilterForm').submit()">
                            <option value="all" {{ $statusFilter == 'all' ? 'selected' : '' }}>{{ __('All Statuses') }}</option>
                            <option value="checked_in_active" {{ $statusFilter == 'checked_in_active' ? 'selected' : '' }}>{{ __('Currently In Center') }}</option>
                            <option value="present" {{ $statusFilter == 'present' ? 'selected' : '' }}>{{ __('Present') }}</option>
                            <option value="late" {{ $statusFilter == 'late' ? 'selected' : '' }}>{{ __('Late') }}</option>
                            <option value="absent" {{ $statusFilter == 'absent' ? 'selected' : '' }}>{{ __('Absent') }}</option>
                            <option value="excused" {{ $statusFilter == 'excused' ? 'selected' : '' }}>{{ __('Excused / Sick') }}</option>
                            <option value="not_recorded" {{ $statusFilter == 'not_recorded' ? 'selected' : '' }}>{{ __('Not Recorded') }}</option>
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fs-8 fw-bolder text-gray-700">{{ __('Search Student') }}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control form-control-solid" value="{{ $searchTerm }}" placeholder="{{ __('Name, student code...') }}" />
                            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i></button>
                        </div>
                    </div>

                    <div class="col-lg-1 col-md-6 d-flex gap-1">
                        <a href="{{ route('system.attendance.daily', ['date' => now()->toDateString()]) }}" class="btn btn-sm btn-light-primary w-100" title="{{ __('Today') }}">
                            <i class="fa fa-calendar-day"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!--end::Filter Bar-->

    <!--begin::Roster Card-->
    <div class="card">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1">
                    <i class="fa fa-clipboard-check text-primary me-2"></i>{{ __('Daily Attendance Roster') }}
                </span>
                <span class="text-muted mt-1 fw-bold fs-7">
                    {{ __('Date') }}: <strong class="text-dark">{{ $selectedDate }}</strong> | {{ __('Showing :count students', ['count' => count($roster)]) }}
                </span>
            </h3>
            <div class="card-toolbar d-flex gap-2">
                @if(!empty($roster))
                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#bulkAttendanceModal">
                        <i class="fa fa-users me-1"></i> {{ __('Bulk Attendance') }}
                    </button>
                @endif
                <a href="{{ route('system.attendance.pickup-history') }}" class="btn btn-sm btn-light-info">
                    <i class="fa fa-handshake me-1"></i> {{ __('Pickup History') }}
                </a>
                <a href="{{ route('system.attendance.reports') }}" class="btn btn-sm btn-light-warning">
                    <i class="fa fa-chart-bar me-1"></i> {{ __('Reports') }}
                </a>
                <a href="{{ route('system.attendance.history') }}" class="btn btn-sm btn-light">
                    <i class="fa fa-history me-1"></i> {{ __('History') }}
                </a>
            </div>
        </div>

        <div class="card-body pt-3">
            @if(empty($roster))
                <div class="text-center py-12">
                    <i class="fa fa-child fs-3x text-muted mb-3 d-block"></i>
                    <h5 class="text-muted">{{ __('No enrolled children found matching the selected date and filter criteria.') }}</h5>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-3">
                        <thead>
                            <tr class="fw-bolder text-muted bg-light">
                                <th class="ps-4 min-w-220px rounded-start">{{ __('Student Name & Code') }}</th>
                                <th class="min-w-140px">{{ __('Classroom / Group') }}</th>
                                <th class="min-w-110px text-center">{{ __('Status') }}</th>
                                <th class="min-w-100px text-center">{{ __('Check-In') }}</th>
                                <th class="min-w-100px text-center">{{ __('Check-Out') }}</th>
                                <th class="min-w-80px text-center">{{ __('Duration') }}</th>
                                <th class="min-w-240px text-end pe-4 rounded-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($roster as $item)
                                @php
                                    $child = $item['child'];
                                    $att = $item['attendance'];
                                    $status = $item['status'];
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-40px symbol-circle me-3">
                                                <img src="{{ $child->photo_asset }}" alt="{{ $child->full_name }}" />
                                            </div>
                                            <div class="d-flex flex-column">
                                                <a href="{{ route('system.child.show', $child->id) }}" class="text-dark fw-bolder text-hover-primary fs-6">
                                                    {{ $child->full_name }}
                                                </a>
                                                <div class="d-flex align-items-center gap-1 mt-1">
                                                    @if($child->student_code)
                                                        <span class="badge badge-light-primary fs-9 font-monospace">{{ $child->student_code }}</span>
                                                    @endif
                                                    <span class="text-muted fs-8">{{ $child->age_formatted }} ({{ __($child->gender) }})</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        @if($item['classroom'])
                                            <a href="{{ route('system.classroom.show', $item['classroom']->id) }}" class="text-dark fw-bold text-hover-primary">
                                                {{ $item['classroom']->full_name }}
                                            </a>
                                            @if($item['classroom']->room_number)
                                                <span class="badge badge-light-dark fs-9 ms-1">{{ $item['classroom']->room_number }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        @switch($status)
                                            @case('present')
                                                <span class="badge badge-light-success fs-7 fw-bolder py-2 px-3">
                                                    <i class="fa fa-check-circle text-success me-1"></i> {{ __('Present') }}
                                                </span>
                                                @break
                                            @case('late')
                                                <span class="badge badge-light-warning fs-7 fw-bolder py-2 px-3">
                                                    <i class="fa fa-clock text-warning me-1"></i> {{ __('Late') }}
                                                </span>
                                                @break
                                            @case('absent')
                                                <span class="badge badge-light-danger fs-7 fw-bolder py-2 px-3">
                                                    <i class="fa fa-times-circle text-danger me-1"></i> {{ __('Absent') }}
                                                </span>
                                                @break
                                            @case('excused')
                                                <span class="badge badge-light-primary fs-7 fw-bolder py-2 px-3">
                                                    <i class="fa fa-calendar-times text-primary me-1"></i> {{ __('Excused') }}
                                                </span>
                                                @break
                                            @case('sick')
                                                <span class="badge badge-light-info fs-7 fw-bolder py-2 px-3">
                                                    <i class="fa fa-thermometer-half text-info me-1"></i> {{ __('Sick') }}
                                                </span>
                                                @break
                                            @default
                                                <span class="badge badge-light-secondary text-muted fs-8 fw-bold py-2 px-3 border border-secondary border-dashed">
                                                    {{ __('Not Recorded') }}
                                                </span>
                                        @endswitch
                                    </td>

                                    <td class="text-center">
                                        @if($item['check_in'])
                                            <span class="fw-bolder text-dark font-monospace">{{ substr($item['check_in'], 0, 5) }}</span>
                                            @if($item['temperature'])
                                                <span class="badge badge-light-info fs-9 d-block mt-1">{{ $item['temperature'] }}°C</span>
                                            @endif
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        @if($item['check_out'])
                                            <span class="fw-bolder text-dark font-monospace">{{ substr($item['check_out'], 0, 5) }}</span>
                                        @elseif($item['is_checked_in_active'])
                                            <span class="badge badge-light-warning fs-9 py-1 px-2">
                                                <i class="fa fa-walking text-warning me-1"></i> {{ __('In Center') }}
                                            </span>
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <span class="text-muted fs-8 font-monospace">{{ $item['duration'] }}</span>
                                    </td>

                                    <td class="text-end pe-4">
                                        @if($status === 'not_recorded')
                                            <!-- Quick Check-in (Present) -->
                                            <button type="button" class="btn btn-icon btn-light-success btn-sm me-1" title="{{ __('Quick Check-In (Present)') }}" onclick="quickCheckIn({{ $child->id }}, 'present')">
                                                <i class="fa fa-check"></i>
                                            </button>
                                            <!-- Quick Check-in (Late) -->
                                            <button type="button" class="btn btn-icon btn-light-warning btn-sm me-1" title="{{ __('Mark Late') }}" onclick="quickCheckIn({{ $child->id }}, 'late')">
                                                <i class="fa fa-clock"></i>
                                            </button>
                                            <!-- Mark Absent -->
                                            <button type="button" class="btn btn-icon btn-light-danger btn-sm me-1" title="{{ __('Mark Absent') }}" onclick="openAbsentModal({{ $child->id }}, {{ json_encode($child->full_name) }})">
                                                <i class="fa fa-times"></i>
                                            </button>
                                            <!-- Detailed check-in modal button -->
                                            <button type="button" class="btn btn-icon btn-light-primary btn-sm" title="{{ __('Detailed Check-In') }}" onclick="openDetailedCheckInModal({{ $child->id }}, {{ json_encode($child->full_name) }})">
                                                <i class="fa fa-ellipsis-h"></i>
                                            </button>
                                        @elseif(in_array($status, ['present', 'late']))
                                            @if(empty($item['check_out']))
                                                <!-- Secure Child Handover Button -->
                                                <button type="button" class="btn btn-sm btn-success me-1 py-1 px-2" title="{{ __('Authorize Child Handover / Pickup') }}" onclick="openHandoverModal({{ $child->id }}, {{ $att->id }}, {{ json_encode($child->full_name) }})">
                                                    <i class="fa fa-handshake me-1"></i> {{ __('Handover') }}
                                                </button>
                                                <!-- Quick Check-Out Button -->
                                                <button type="button" class="btn btn-sm btn-primary me-1 py-1 px-2" onclick="openCheckOutModal({{ $att->id }}, {{ json_encode($child->full_name) }}, '{{ substr($item['check_in'], 0, 5) }}')">
                                                    <i class="fa fa-sign-out-alt me-1"></i> {{ __('Out') }}
                                                </button>
                                            @endif
                                            <!-- Edit/Correction Button -->
                                            <button type="button" class="btn btn-icon btn-light-secondary btn-sm" title="{{ __('Correct Attendance') }}" onclick="openCorrectionModal({{ $att->id }}, {{ json_encode($child->full_name) }}, '{{ $status }}', '{{ substr($item['check_in'], 0, 5) }}', '{{ substr($item['check_out'], 0, 5) }}', '{{ $item['remarks'] }}')">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                        @else
                                            <!-- Was Absent or Excused: Allow Change to Present -->
                                            <button type="button" class="btn btn-sm btn-light-success py-1 px-3 me-1" title="{{ __('Correct to Present') }}" onclick="quickCheckIn({{ $child->id }}, 'present', true)">
                                                <i class="fa fa-user-check me-1"></i> {{ __('Present') }}
                                            </button>
                                            <button type="button" class="btn btn-icon btn-light-secondary btn-sm" title="{{ __('Edit') }}" onclick="openCorrectionModal({{ $att->id }}, {{ json_encode($child->full_name) }}, '{{ $status }}', '', '', '{{ $item['remarks'] }}')">
                                                <i class="fa fa-edit"></i>
                                            </button>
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
    <!--end::Roster Card-->

    <!--begin::Bulk Attendance Modal-->
    <div class="modal fade" id="bulkAttendanceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-800px">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="fw-bolder"><i class="fa fa-users text-success me-2"></i>{{ __('Bulk Attendance Submission') }}</h3>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="fa fa-times"></i></div>
                </div>
                <form id="bulkAttendanceForm">
                    @csrf
                    <input type="hidden" name="attendance_date" value="{{ $selectedDate }}" />
                    <div class="modal-body py-4 px-lg-8">
                        <div id="bulk-modal-alert"></div>
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                            <div>
                                <span class="fw-bold text-gray-700">{{ __('Date') }}: <strong>{{ $selectedDate }}</strong></span>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-light-success" onclick="setAllBulkStatus('present')">{{ __('All Present') }}</button>
                                <button type="button" class="btn btn-xs btn-light-danger" onclick="setAllBulkStatus('absent')">{{ __('All Absent') }}</button>
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-sm table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Student') }}</th>
                                        <th style="width: 150px;">{{ __('Status') }}</th>
                                        <th style="width: 110px;">{{ __('Check-In') }}</th>
                                        <th>{{ __('Remarks') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($roster as $i => $item)
                                        <tr>
                                            <td>
                                                <input type="hidden" name="records[{{ $i }}][child_id]" value="{{ $item['child']->id }}" />
                                                <strong>{{ $item['child']->full_name }}</strong>
                                                @if($item['child']->student_code)
                                                    <span class="badge badge-light-primary fs-9 font-monospace ms-1">{{ $item['child']->student_code }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <select name="records[{{ $i }}][status]" class="form-select form-select-sm bulk-status-select">
                                                    <option value="present" {{ in_array($item['status'], ['present', 'not_recorded']) ? 'selected' : '' }}>{{ __('Present') }}</option>
                                                    <option value="late" {{ $item['status'] == 'late' ? 'selected' : '' }}>{{ __('Late') }}</option>
                                                    <option value="absent" {{ $item['status'] == 'absent' ? 'selected' : '' }}>{{ __('Absent') }}</option>
                                                    <option value="excused" {{ $item['status'] == 'excused' ? 'selected' : '' }}>{{ __('Excused') }}</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="time" name="records[{{ $i }}][check_in_time]" class="form-control form-control-sm" value="{{ $item['check_in'] ? substr($item['check_in'], 0, 5) : '08:00' }}" />
                                            </td>
                                            <td>
                                                <input type="text" name="records[{{ $i }}][remarks]" class="form-control form-control-sm" placeholder="{{ __('Notes...') }}" value="{{ $item['remarks'] }}" />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer flex-center">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success" id="btnSubmitBulk">
                            <i class="fa fa-save me-1"></i> {{ __('Save All Attendance Records') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Bulk Attendance Modal-->

    <!--begin::Child Handover & Pickup Modal-->
    <div class="modal fade" id="handoverModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-600px">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="fw-bolder"><i class="fa fa-handshake text-success me-2"></i>{{ __('Child Handover & Pickup Authorization') }}</h3>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="fa fa-times"></i></div>
                </div>
                <form id="handoverForm">
                    @csrf
                    <input type="hidden" name="child_id" id="handoverChildId" />
                    <input type="hidden" name="attendance_id" id="handoverAttendanceId" />
                    <input type="hidden" name="pickup_date" value="{{ $selectedDate }}" />

                    <div class="modal-body py-6 px-lg-10">
                        <div id="handover-modal-alert"></div>
                        <p class="fs-6 text-gray-800 mb-4">
                            {{ __('Authorizing pickup for') }} <strong id="handoverChildName" class="text-primary"></strong>.
                        </p>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Collector Type') }}</label>
                                <select name="pickup_person_type" id="handoverPersonType" class="form-select form-select-solid" onchange="onPersonTypeChanged()" required>
                                    <option value="guardian">{{ __('Registered Guardian') }}</option>
                                    <option value="authorized_pickup">{{ __('Authorized Pickup Contact') }}</option>
                                    <option value="emergency_contact">{{ __('Emergency Contact') }}</option>
                                    <option value="other">{{ __('Other / Exceptional Collector') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Pickup Time') }}</label>
                                <input type="time" name="pickup_time" class="form-control form-control-solid" value="{{ now()->format('H:i') }}" required />
                            </div>

                            <div class="col-12" id="divGuardianSelect">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Select Registered Guardian') }}</label>
                                <select name="guardian_id" id="handoverGuardianSelect" class="form-select form-select-solid">
                                    <option value="">{{ __('Loading guardians...') }}</option>
                                </select>
                            </div>

                            <div class="col-12 d-none" id="divAuthorizedPickupSelect">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Select Authorized Pickup Contact') }}</label>
                                <select name="authorized_pickup_id" id="handoverAuthorizedPickupSelect" class="form-select form-select-solid" onchange="onAuthorizedPickupChanged()">
                                    <option value="">{{ __('Loading authorized contacts...') }}</option>
                                </select>
                            </div>

                            <div class="col-12 d-none" id="divOtherPersonFields">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required fs-7 fw-bolder">{{ __('Collector Full Name') }}</label>
                                        <input type="text" name="person_name" id="handoverPersonName" class="form-control form-control-solid" placeholder="{{ __('Collector Name') }}" />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-7 fw-bolder">{{ __('Collector Phone') }}</label>
                                        <input type="text" name="person_phone" id="handoverPersonPhone" class="form-control form-control-solid" placeholder="{{ center_profile('phone_placeholder') }}" />
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label fs-7 fw-bolder">{{ center_profile('id_label') }}</label>
                                        <input type="text" name="person_national_id" id="handoverPersonId" class="form-control form-control-solid" placeholder="{{ __('ID Number') }}" />
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Verification Method') }}</label>
                                <select name="verification_method" id="handoverVerificationMethod" class="form-select form-select-solid" onchange="onVerificationMethodChanged()">
                                    <option value="id_card">{{ __('National ID Verification') }}</option>
                                    <option value="pin_code">{{ __('Security PIN Code') }}</option>
                                    <option value="photo_match">{{ __('Photo Identification') }}</option>
                                    <option value="staff_recognition">{{ __('Staff Recognition') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6 d-none" id="divPinCodeInput">
                                <label class="form-label required fs-7 fw-bolder text-danger">{{ __('Enter Security PIN') }}</label>
                                <input type="password" name="pin_code" id="handoverPinCode" class="form-control form-control-solid" placeholder="••••" />
                            </div>

                            <div class="col-12">
                                <label class="form-label fs-7 fw-bolder">{{ __('Handover Notes / Verification Remarks') }}</label>
                                <textarea name="notes" class="form-control form-control-solid" rows="2" placeholder="{{ __('Optional verification notes...') }}"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer flex-center">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success" id="btnSubmitHandover">
                            <i class="fa fa-check me-1"></i> {{ __('Authorize Handover & Check-Out') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Child Handover & Pickup Modal-->

    <!--begin::Detailed Check-In Modal-->
    <div class="modal fade" id="detailedCheckInModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-600px">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="fw-bolder"><i class="fa fa-user-check text-success me-2"></i>{{ __('Child Check-In') }}: <span id="modalChildName" class="text-primary"></span></h3>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="fa fa-times"></i></div>
                </div>
                <form id="detailedCheckInForm">
                    @csrf
                    <input type="hidden" name="child_id" id="modalChildId" />
                    <input type="hidden" name="attendance_date" value="{{ $selectedDate }}" />
                    <div class="modal-body py-6 px-lg-12">
                        <div id="checkin-modal-alert"></div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Status') }}</label>
                                <select name="status" id="modalStatus" class="form-select form-select-solid">
                                    <option value="present">{{ __('Present') }}</option>
                                    <option value="late">{{ __('Late') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Check-In Time') }}</label>
                                <input type="time" name="check_in_time" id="modalCheckInTime" class="form-control form-control-solid" value="{{ now()->format('H:i') }}" required />
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-bolder">{{ __('Body Temperature (°C)') }}</label>
                                <input type="number" step="0.1" name="body_temperature" class="form-control form-control-solid" placeholder="e.g. 36.8" min="34" max="42" />
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fs-7 fw-bolder">{{ __('Health Observations') }}</label>
                                <input type="text" name="health_observations" class="form-control form-control-solid" placeholder="{{ __('e.g. Mild cough, energetic') }}" />
                            </div>

                            <div class="col-12">
                                <label class="form-label fs-7 fw-bolder">{{ __('Remarks / Notes') }}</label>
                                <textarea name="remarks" class="form-control form-control-solid" rows="2" placeholder="{{ __('Optional notes...') }}"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer flex-center">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success" id="btnSubmitCheckIn">
                            <i class="fa fa-check me-1"></i> {{ __('Save Check-In') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Detailed Check-In Modal-->

    <!--begin::Check-Out Modal-->
    <div class="modal fade" id="checkOutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="fw-bolder"><i class="fa fa-sign-out-alt text-primary me-2"></i>{{ __('Record Check-Out') }}</h3>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="fa fa-times"></i></div>
                </div>
                <form id="checkOutForm">
                    @csrf
                    <input type="hidden" id="checkOutAttendanceId" />
                    <div class="modal-body py-6 px-lg-10">
                        <div id="checkout-modal-alert"></div>
                        <p class="fs-6 text-gray-800 mb-4">
                            {{ __('Recording check-out for') }} <strong id="checkOutChildName" class="text-primary"></strong>.
                            <br/>
                            <span class="text-muted fs-7">{{ __('Check-In recorded at') }}: <span id="checkOutInTime" class="badge badge-light-success font-monospace"></span></span>
                        </p>

                        <div class="mb-4">
                            <label class="form-label required fs-7 fw-bolder">{{ __('Check-Out Time') }}</label>
                            <input type="time" name="check_out_time" id="checkOutTimeInput" class="form-control form-control-solid" value="{{ now()->format('H:i') }}" required />
                        </div>

                        <div class="mb-4">
                            <label class="form-label fs-7 fw-bolder">{{ __('Remarks / Pickup Notes') }}</label>
                            <textarea name="remarks" class="form-control form-control-solid" rows="2" placeholder="{{ __('e.g. Picked up by mother on time...') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer flex-center">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary" id="btnSubmitCheckOut">
                            <i class="fa fa-check me-1"></i> {{ __('Confirm Check-Out') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Check-Out Modal-->

    <!--begin::Mark Absent Modal-->
    <div class="modal fade" id="absentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="fw-bolder text-danger"><i class="fa fa-calendar-times text-danger me-2"></i>{{ __('Mark Absent / Excused') }}</h3>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="fa fa-times"></i></div>
                </div>
                <form id="absentForm">
                    @csrf
                    <input type="hidden" name="child_id" id="absentChildId" />
                    <input type="hidden" name="attendance_date" value="{{ $selectedDate }}" />
                    <div class="modal-body py-6 px-lg-10">
                        <div id="absent-modal-alert"></div>
                        <p class="fs-6 text-gray-800 mb-4">
                            {{ __('Mark absence for child') }}: <strong id="absentChildName" class="text-dark"></strong>
                        </p>

                        <div class="mb-4">
                            <label class="form-label required fs-7 fw-bolder">{{ __('Absence Type') }}</label>
                            <select name="status" class="form-select form-select-solid" required>
                                <option value="absent">{{ __('Absent') }}</option>
                                <option value="excused">{{ __('Excused (Parent Notified)') }}</option>
                                <option value="sick">{{ __('Sick Leave') }}</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fs-7 fw-bolder">{{ __('Reason / Remarks') }}</label>
                            <textarea name="remarks" class="form-control form-control-solid" rows="3" placeholder="{{ __('e.g. Family trip, Fever, etc.') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer flex-center">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-danger" id="btnSubmitAbsent">
                            <i class="fa fa-check me-1"></i> {{ __('Save Absence') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Mark Absent Modal-->

    <!--begin::Correction Modal-->
    <div class="modal fade" id="correctionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-600px">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="fw-bolder"><i class="fa fa-edit text-primary me-2"></i>{{ __('Correct Attendance Record') }}</h3>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="fa fa-times"></i></div>
                </div>
                <form id="correctionForm">
                    @csrf
                    <input type="hidden" id="correctionAttendanceId" />
                    <div class="modal-body py-6 px-lg-12">
                        <div id="correction-modal-alert"></div>
                        <div class="row g-4 mb-4">
                            <div class="col-12">
                                <label class="form-label fs-7 fw-bold">{{ __('Child') }}:</label>
                                <div id="correctionChildName" class="fw-bolder text-dark fs-6"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required fs-7 fw-bolder">{{ __('Status') }}</label>
                                <select name="status" id="corrStatus" class="form-select form-select-solid" required>
                                    <option value="present">{{ __('Present') }}</option>
                                    <option value="late">{{ __('Late') }}</option>
                                    <option value="absent">{{ __('Absent') }}</option>
                                    <option value="excused">{{ __('Excused') }}</option>
                                    <option value="sick">{{ __('Sick') }}</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-bolder">{{ __('Check-In Time') }}</label>
                                <input type="time" name="check_in_time" id="corrCheckIn" class="form-control form-control-solid" />
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-7 fw-bolder">{{ __('Check-Out Time') }}</label>
                                <input type="time" name="check_out_time" id="corrCheckOut" class="form-control form-control-solid" />
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-7 fw-bolder">{{ __('Remarks / Correction Notes') }}</label>
                                <textarea name="remarks" id="corrRemarks" class="form-control form-control-solid" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer flex-center">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary" id="btnSubmitCorrection">
                            <i class="fa fa-save me-1"></i> {{ __('Save Correction') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--end::Correction Modal-->

@endsection

@section('footer')
<script>
    var currentChildContacts = {};

    function setAllBulkStatus(status) {
        $('.bulk-status-select').val(status);
    }

    function quickCheckIn(childId, status, forceUpdate) {
        var now = new Date();
        var hours = String(now.getHours()).padStart(2, '0');
        var minutes = String(now.getMinutes()).padStart(2, '0');
        var currentTime = hours + ':' + minutes;

        $.ajax({
            url: '{{ route("system.attendance.check-in") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                child_id: childId,
                attendance_date: '{{ $selectedDate }}',
                status: status,
                check_in_time: currentTime,
                force_update: forceUpdate ? 1 : 0
            },
            success: function(resp) {
                if (resp.status) {
                    toastr.success(resp.message);
                    setTimeout(function(){ location.reload(); }, 600);
                } else {
                    toastr.error(resp.message);
                }
            },
            error: function(xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("Error occurred.") }}';
                toastr.error(msg);
            }
        });
    }

    function openDetailedCheckInModal(childId, childName) {
        $('#modalChildId').val(childId);
        $('#modalChildName').text(childName);
        $('#checkin-modal-alert').html('');
        $('#detailedCheckInModal').modal('show');
    }

    $('#detailedCheckInForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSubmitCheckIn');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ route("system.attendance.check-in") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function(resp) {
                if (resp.status) {
                    toastr.success(resp.message);
                    $('#detailedCheckInModal').modal('hide');
                    setTimeout(function(){ location.reload(); }, 600);
                } else {
                    $('#checkin-modal-alert').html('<div class="alert alert-danger">' + resp.message + '</div>');
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("Error occurred.") }}';
                $('#checkin-modal-alert').html('<div class="alert alert-danger">' + msg + '</div>');
            }
        });
    });

    function openCheckOutModal(attId, childName, inTime) {
        $('#checkOutAttendanceId').val(attId);
        $('#checkOutChildName').text(childName);
        $('#checkOutInTime').text(inTime);
        $('#checkout-modal-alert').html('');
        $('#checkOutModal').modal('show');
    }

    $('#checkOutForm').on('submit', function(e) {
        e.preventDefault();
        var attId = $('#checkOutAttendanceId').val();
        var $btn = $('#btnSubmitCheckOut');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ url("system/attendance") }}/' + attId + '/check-out',
            type: 'POST',
            data: $(this).serialize(),
            success: function(resp) {
                if (resp.status) {
                    toastr.success(resp.message);
                    $('#checkOutModal').modal('hide');
                    setTimeout(function(){ location.reload(); }, 600);
                } else {
                    $('#checkout-modal-alert').html('<div class="alert alert-danger">' + resp.message + '</div>');
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("Error occurred.") }}';
                $('#checkout-modal-alert').html('<div class="alert alert-danger">' + msg + '</div>');
            }
        });
    });

    function openHandoverModal(childId, attendanceId, childName) {
        $('#handoverChildId').val(childId);
        $('#handoverAttendanceId').val(attendanceId);
        $('#handoverChildName').text(childName);
        $('#handover-modal-alert').html('');
        $('#handoverGuardianSelect').html('<option value="">{{ __("Loading guardians...") }}</option>');
        $('#handoverAuthorizedPickupSelect').html('<option value="">{{ __("Loading authorized contacts...") }}</option>');

        // Fetch contacts via AJAX
        $.get('{{ url("system/child") }}/' + childId + '/pickup-contacts', function(resp) {
            if (resp.status) {
                currentChildContacts = resp.data;
                var gHtml = '<option value="">{{ __("-- Select Guardian --") }}</option>';
                resp.data.guardians.forEach(function(g) {
                    var primaryBadge = g.is_primary ? ' ({{ __("Primary") }})' : '';
                    gHtml += '<option value="' + g.id + '">' + g.name + ' - ' + g.relationship + primaryBadge + ' (' + g.mobile + ')</option>';
                });
                $('#handoverGuardianSelect').html(gHtml);

                var aHtml = '<option value="">{{ __("-- Select Authorized Contact --") }}</option>';
                resp.data.authorized_pickups.forEach(function(a) {
                    var pinBadge = a.has_pin ? ' [PIN Protected]' : '';
                    aHtml += '<option value="' + a.id + '" data-has-pin="' + (a.has_pin ? '1' : '0') + '">' + a.name + ' (' + a.relationship + ')' + pinBadge + '</option>';
                });
                $('#handoverAuthorizedPickupSelect').html(aHtml);
            }
        });

        $('#handoverPersonType').val('guardian');
        onPersonTypeChanged();
        $('#handoverModal').modal('show');
    }

    function onPersonTypeChanged() {
        var type = $('#handoverPersonType').val();
        if (type === 'guardian') {
            $('#divGuardianSelect').removeClass('d-none');
            $('#divAuthorizedPickupSelect').addClass('d-none');
            $('#divOtherPersonFields').addClass('d-none');
        } else if (type === 'authorized_pickup') {
            $('#divGuardianSelect').addClass('d-none');
            $('#divAuthorizedPickupSelect').removeClass('d-none');
            $('#divOtherPersonFields').addClass('d-none');
        } else if (type === 'emergency_contact') {
            $('#divGuardianSelect').addClass('d-none');
            $('#divAuthorizedPickupSelect').addClass('d-none');
            $('#divOtherPersonFields').addClass('d-none');
        } else {
            $('#divGuardianSelect').addClass('d-none');
            $('#divAuthorizedPickupSelect').addClass('d-none');
            $('#divOtherPersonFields').removeClass('d-none');
        }
    }

    function onAuthorizedPickupChanged() {
        var hasPin = $('#handoverAuthorizedPickupSelect option:selected').data('has-pin');
        if (hasPin === '1' || hasPin === 1) {
            $('#handoverVerificationMethod').val('pin_code');
            $('#divPinCodeInput').removeClass('d-none');
        }
    }

    function onVerificationMethodChanged() {
        var method = $('#handoverVerificationMethod').val();
        if (method === 'pin_code') {
            $('#divPinCodeInput').removeClass('d-none');
        } else {
            $('#divPinCodeInput').addClass('d-none');
        }
    }

    $('#handoverForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSubmitHandover');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ route("system.attendance.handover") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function(resp) {
                if (resp.status) {
                    toastr.success(resp.message);
                    $('#handoverModal').modal('hide');
                    setTimeout(function(){ location.reload(); }, 600);
                } else {
                    $('#handover-modal-alert').html('<div class="alert alert-danger">' + resp.message + '</div>');
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("Error occurred.") }}';
                $('#handover-modal-alert').html('<div class="alert alert-danger">' + msg + '</div>');
            }
        });
    });

    $('#bulkAttendanceForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSubmitBulk');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ route("system.attendance.bulk-store") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function(resp) {
                if (resp.status) {
                    toastr.success(resp.message);
                    $('#bulkAttendanceModal').modal('hide');
                    setTimeout(function(){ location.reload(); }, 600);
                } else {
                    $('#bulk-modal-alert').html('<div class="alert alert-danger">' + resp.message + '</div>');
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("Error occurred.") }}';
                $('#bulk-modal-alert').html('<div class="alert alert-danger">' + msg + '</div>');
            }
        });
    });

    function openAbsentModal(childId, childName) {
        $('#absentChildId').val(childId);
        $('#absentChildName').text(childName);
        $('#absent-modal-alert').html('');
        $('#absentModal').modal('show');
    }

    $('#absentForm').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btnSubmitAbsent');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ route("system.attendance.mark-absent") }}',
            type: 'POST',
            data: $(this).serialize(),
            success: function(resp) {
                if (resp.status) {
                    toastr.success(resp.message);
                    $('#absentModal').modal('hide');
                    setTimeout(function(){ location.reload(); }, 600);
                } else {
                    $('#absent-modal-alert').html('<div class="alert alert-danger">' + resp.message + '</div>');
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("Error occurred.") }}';
                $('#absent-modal-alert').html('<div class="alert alert-danger">' + msg + '</div>');
            }
        });
    });

    function openCorrectionModal(attId, childName, status, inTime, outTime, remarks) {
        $('#correctionAttendanceId').val(attId);
        $('#correctionChildName').text(childName);
        $('#corrStatus').val(status);
        $('#corrCheckIn').val(inTime);
        $('#corrCheckOut').val(outTime);
        $('#corrRemarks').val(remarks || '');
        $('#correction-modal-alert').html('');
        $('#correctionModal').modal('show');
    }

    $('#correctionForm').on('submit', function(e) {
        e.preventDefault();
        var attId = $('#correctionAttendanceId').val();
        var $btn = $('#btnSubmitCorrection');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ url("system/attendance") }}/' + attId,
            type: 'PATCH',
            data: $(this).serialize(),
            success: function(resp) {
                if (resp.status) {
                    toastr.success(resp.message);
                    $('#correctionModal').modal('hide');
                    setTimeout(function(){ location.reload(); }, 600);
                } else {
                    $('#correction-modal-alert').html('<div class="alert alert-danger">' + resp.message + '</div>');
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("Error occurred.") }}';
                $('#correction-modal-alert').html('<div class="alert alert-danger">' + msg + '</div>');
            }
        });
    });
</script>
@endsection
