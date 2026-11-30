@extends('system.layout')

@section('content')

    <!--begin::Filter Bar-->
    <div class="card mb-6">
        <div class="card-body py-4">
            <form method="GET" action="{{ route('system.attendance.pickup-history') }}" id="filterForm">
                <div class="row g-4 align-items-end">
                    <div class="col-lg-3 col-md-4">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Student') }}</label>
                        {!! Form::select('child_id', ['' => __('All Students')] + $children, request('child_id'), ['class' => 'form-select form-select-solid', 'id' => 'filter_child_id']) !!}
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Collector Type') }}</label>
                        <select name="pickup_person_type" class="form-select form-select-solid" id="filter_pickup_person_type">
                            <option value="">{{ __('All Types') }}</option>
                            <option value="guardian">{{ __('Guardian') }}</option>
                            <option value="authorized_pickup">{{ __('Authorized Pickup') }}</option>
                            <option value="emergency_contact">{{ __('Emergency Contact') }}</option>
                            <option value="other">{{ __('Other') }}</option>
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Verification Method') }}</label>
                        <select name="verification_method" class="form-select form-select-solid" id="filter_verification_method">
                            <option value="">{{ __('All Methods') }}</option>
                            <option value="id_card">{{ __('National ID') }}</option>
                            <option value="pin_code">{{ __('PIN Code') }}</option>
                            <option value="photo_match">{{ __('Photo Match') }}</option>
                            <option value="staff_recognition">{{ __('Staff Recognition') }}</option>
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-3">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Date From') }}</label>
                        <input type="date" name="date_from" class="form-control form-control-solid" id="filter_date_from" value="{{ request('date_from') }}" />
                    </div>

                    <div class="col-lg-2 col-md-3">
                        <label class="form-label fs-7 fw-bolder text-gray-700">{{ __('Date To') }}</label>
                        <input type="date" name="date_to" class="form-control form-control-solid" id="filter_date_to" value="{{ request('date_to') }}" />
                    </div>

                    <div class="col-lg-1 col-md-6 d-flex gap-2">
                        <button type="button" class="btn btn-primary w-100" onclick="applyFilter()"><i class="fa fa-filter"></i></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!--end::Filter Bar-->

    <!--begin::Card-->
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <h2><i class="fa fa-handshake text-primary me-2"></i> {{ __('Child Handover & Pickup History') }}</h2>
            </div>
            <div class="card-toolbar">
                <a href="{{ route('system.attendance.daily') }}" class="btn btn-light-primary btn-sm me-2">
                    <i class="fa fa-clipboard-check me-1"></i> {{ __('Daily Attendance') }}
                </a>
                <a href="{{ route('system.attendance.reports') }}" class="btn btn-light-info btn-sm">
                    <i class="fa fa-chart-bar me-1"></i> {{ __('Reports') }}
                </a>
            </div>
        </div>

        <div class="card-body pt-0">
            @include('system.datatable')
        </div>
    </div>
    <!--end::Card-->

@endsection

@section('footer')
    <script>
        function applyFilter() {
            var url = '{{ route("system.attendance.pickup-history") }}?isDataTable=true' +
                '&child_id=' + $('#filter_child_id').val() +
                '&pickup_person_type=' + $('#filter_pickup_person_type').val() +
                '&verification_method=' + $('#filter_verification_method').val() +
                '&date_from=' + $('#filter_date_from').val() +
                '&date_to=' + $('#filter_date_to').val();

            if (typeof table !== 'undefined') {
                table.ajax.url(url).load();
            }
        }
    </script>
@endsection
