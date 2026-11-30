@extends('system.layout')

@section('content')

    <div class="row g-5 g-xl-8">
        <!--begin::Classroom Summary Card-->
        <div class="col-xl-4">
            <div class="card card-flush h-xl-100">
                <div class="card-body pt-9 text-center">
                    <!-- Icon / Badge -->
                    <div class="symbol symbol-100px symbol-circle mb-5 border border-3 border-white shadow bg-light-primary d-inline-flex align-items-center justify-content-center">
                        <i class="fa fa-chalkboard-teacher fs-1 text-primary"></i>
                    </div>

                    <!-- Names -->
                    <h3 class="fs-2 text-gray-900 fw-bolder mb-1">{{ $result->name_ar }}</h3>
                    @if($result->name_en && $result->name_en !== $result->name_ar)
                        <div class="fs-6 fw-bold text-gray-500 mb-3">{{ $result->name_en }}</div>
                    @endif

                    <!-- Status & Room Badges -->
                    <div class="mb-5 d-flex justify-content-center gap-2 flex-wrap">
                        @if($result->status === 'active')
                            <span class="badge badge-light-success fs-7 fw-bolder">{{ __('Active') }}</span>
                        @else
                            <span class="badge badge-light-danger fs-7 fw-bolder">{{ __('Inactive') }}</span>
                        @endif

                        @if($result->room_number)
                            <span class="badge badge-light-dark fs-7 fw-bolder">
                                <i class="fa fa-door-open me-1"></i>{{ $result->room_number }}
                            </span>
                        @endif

                        @if($result->ageGroup)
                            <span class="badge badge-light-info fs-7 fw-bolder">
                                <i class="fa fa-layer-group me-1"></i>{{ $result->ageGroup->name }}
                            </span>
                        @endif
                    </div>

                    <!-- Capacity Utilization Bar -->
                    @php
                        $enrolled = $result->current_enrolled_count;
                        $capacity = max(1, $result->capacity);
                        $percent = min(100, round(($enrolled / $capacity) * 100));
                        $barColor = $percent >= 100 ? 'bg-danger' : ($percent >= 80 ? 'bg-warning' : 'bg-success');
                    @endphp
                    <div class="my-4 px-3 text-start">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fs-7 fw-bold text-gray-700">{{ __('Capacity Utilization') }}:</span>
                            <span class="fs-7 fw-bolder text-gray-900">{{ $enrolled }} / {{ $result->capacity }} ({{ $percent }}%)</span>
                        </div>
                        <div class="progress h-8px bg-light-secondary rounded">
                            <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $percent }}%;" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    <!-- Details List -->
                    <div class="d-flex flex-column text-start mt-6 border-top pt-4">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Classroom ID') }}:</span>
                            <span class="text-gray-900 fw-bolder">#{{ $result->id }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Total Capacity') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->capacity }} {{ __('seats') }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Active Enrolled') }}:</span>
                            <span class="text-primary fw-bolder fs-6">{{ $enrolled }} {{ __('Children') }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Available Seats') }}:</span>
                            <span class="fw-bolder fs-6 {{ $result->available_seats > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $result->available_seats }} {{ __('seats') }}
                            </span>
                        </div>
                        @if($result->ageGroup)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Age Range') }}:</span>
                                <span class="text-gray-900 fw-bolder">{{ $result->ageGroup->full_name }}</span>
                            </div>
                        @endif
                    </div>

                    @if($result->description)
                        <div class="text-start mt-4 p-3 bg-light rounded">
                            <span class="fs-8 fw-bold text-muted d-block mb-1">{{ __('Description') }}:</span>
                            <p class="fs-7 text-gray-700 mb-0">{{ $result->description }}</p>
                        </div>
                    @endif

                    <!-- Actions -->
                    <div class="d-flex gap-2 justify-content-center mt-6">
                        @if(userCan('system.classroom.edit'))
                            <a href="{{ route('system.classroom.edit', $result->id) }}" class="btn btn-sm btn-light-primary">
                                <i class="fa fa-edit me-1"></i> {{ __('Edit Classroom') }}
                            </a>
                        @endif
                        @if(userCan('system.enrollment.create') && $result->available_seats > 0 && $result->status === 'active')
                            <a href="{{ route('system.enrollment.create') }}" class="btn btn-sm btn-primary">
                                <i class="fa fa-user-plus me-1"></i> {{ __('Enroll Child') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <!--end::Classroom Summary Card-->

        <!--begin::Enrollments Tab Section-->
        <div class="col-xl-8">
            <div class="card card-flush h-xl-100">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-users text-primary me-2"></i>{{ __('Classroom Children & Enrollments') }}</span>
                        <span class="text-muted mt-1 fw-bold fs-7">{{ __('Overview of all children enrolled in this classroom') }}</span>
                    </h3>
                    <div class="card-toolbar">
                        <ul class="nav nav-tabs nav-line-tabs nav-stretch fs-6 border-0">
                            <li class="nav-item">
                                <a class="nav-link active fw-bolder" data-bs-toggle="tab" href="#kt_tab_active_enrolled">
                                    <i class="fa fa-user-check me-1"></i>{{ __('Current Enrolled Children') }} ({{ $activeEnrollments->count() }})
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-bolder" data-bs-toggle="tab" href="#kt_tab_all_history">
                                    <i class="fa fa-history me-1"></i>{{ __('All Enrollment History') }} ({{ $allEnrollments->count() }})
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="card-body pt-3">
                    <div class="tab-content">
                        <!--begin::Tab 1: Active Enrolled-->
                        <div class="tab-pane fade show active" id="kt_tab_active_enrolled" role="tabpanel">
                            @if($activeEnrollments->isEmpty())
                                <div class="text-center py-10">
                                    <i class="fa fa-user-graduate fs-3x text-muted mb-3 d-block"></i>
                                    <h5 class="text-muted">{{ __('No children currently enrolled in this classroom.') }}</h5>
                                    @if(userCan('system.enrollment.create') && $result->status === 'active')
                                        <a href="{{ route('system.enrollment.create') }}" class="btn btn-sm btn-primary mt-3">
                                            <i class="fa fa-plus me-1"></i>{{ __('Enroll First Child') }}
                                        </a>
                                    @endif
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table align-middle table-row-dashed fs-6 gy-3">
                                        <thead>
                                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0">
                                                <th>{{ __('Child') }}</th>
                                                <th>{{ __('Reference Code') }}</th>
                                                <th>{{ __('Enrollment Date') }}</th>
                                                <th>{{ __('Academic Year') }}</th>
                                                <th class="text-end">{{ __('Actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-gray-600 fw-bold">
                                            @foreach($activeEnrollments as $enr)
                                                <tr>
                                                    <td>
                                                        @if($enr->child)
                                                            <div class="d-flex align-items-center">
                                                                <div class="symbol symbol-40px symbol-circle me-3">
                                                                    <img src="{{ $enr->child->photo_asset }}" alt="{{ $enr->child->full_name }}" />
                                                                </div>
                                                                <div class="d-flex flex-column">
                                                                    <a href="{{ route('system.child.show', $enr->child_id) }}" class="text-dark fw-bolder text-hover-primary fs-6">
                                                                        {{ $enr->child->full_name }}
                                                                    </a>
                                                                    <span class="text-muted fs-8">{{ $enr->child->age_formatted }}</span>
                                                                </div>
                                                            </div>
                                                        @else
                                                            <span class="text-muted">--</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-light-primary fw-bolder fs-8 font-monospace">{{ $enr->enrollment_code }}</span>
                                                    </td>
                                                    <td>{{ $enr->enrollment_date ? $enr->enrollment_date->format('Y-m-d') : '--' }}</td>
                                                    <td>{{ $enr->academicYear ? $enr->academicYear->full_name : '--' }}</td>
                                                    <td class="text-end">
                                                        <a href="{{ route('system.enrollment.show', $enr->id) }}" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1" title="{{ __('View Details') }}">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                        <a href="{{ route('system.enrollment.edit', $enr->id) }}" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm" title="{{ __('Edit') }}">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                        <!--end::Tab 1-->

                        <!--begin::Tab 2: All History-->
                        <div class="tab-pane fade" id="kt_tab_all_history" role="tabpanel">
                            @if($allEnrollments->isEmpty())
                                <div class="text-center py-10">
                                    <span class="text-muted">{{ __('No history records found.') }}</span>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table align-middle table-row-dashed fs-6 gy-3">
                                        <thead>
                                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0">
                                                <th>{{ __('Child') }}</th>
                                                <th>{{ __('Code') }}</th>
                                                <th>{{ __('Dates') }}</th>
                                                <th>{{ __('Status') }}</th>
                                                <th class="text-end">{{ __('Actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-gray-600 fw-bold">
                                            @foreach($allEnrollments as $enr)
                                                <tr>
                                                    <td>
                                                        @if($enr->child)
                                                            <a href="{{ route('system.child.show', $enr->child_id) }}" class="text-dark fw-bolder text-hover-primary">
                                                                {{ $enr->child->full_name }}
                                                            </a>
                                                        @else
                                                            --
                                                        @endif
                                                    </td>
                                                    <td><span class="badge badge-light fw-bolder font-monospace">{{ $enr->enrollment_code }}</span></td>
                                                    <td>
                                                        <div class="d-flex flex-column fs-8">
                                                            <span>{{ __('From') }}: {{ $enr->enrollment_date ? $enr->enrollment_date->format('Y-m-d') : '--' }}</span>
                                                            @if($enr->end_date)
                                                                <span>{{ __('To') }}: {{ $enr->end_date->format('Y-m-d') }}</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td>
                                                        @switch($enr->status)
                                                            @case('active')
                                                                <span class="badge badge-light-success fw-bold">{{ __('Active') }}</span>
                                                                @break
                                                            @case('pending')
                                                                <span class="badge badge-light-warning fw-bold">{{ __('Pending') }}</span>
                                                                @break
                                                            @case('completed')
                                                                <span class="badge badge-light-primary fw-bold">{{ __('Completed') }}</span>
                                                                @break
                                                            @case('transferred')
                                                                <span class="badge badge-light-secondary fw-bold">{{ __('Transferred') }}</span>
                                                                @break
                                                            @case('cancelled')
                                                                <span class="badge badge-light-danger fw-bold">{{ __('Cancelled') }}</span>
                                                                @break
                                                            @case('withdrawn')
                                                                <span class="badge badge-light-dark fw-bold">{{ __('Withdrawn') }}</span>
                                                                @break
                                                            @default
                                                                <span class="badge badge-light fw-bold">{{ $enr->status }}</span>
                                                        @endswitch
                                                    </td>
                                                    <td class="text-end">
                                                        <a href="{{ route('system.enrollment.show', $enr->id) }}" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm">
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
                        <!--end::Tab 2-->
                    </div>
                </div>
            </div>
        </div>
        <!--end::Enrollments Tab Section-->
    </div>

@endsection
