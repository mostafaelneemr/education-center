@extends('system.layout')

@section('content')

    {!! Form::open(['id' => 'filterForm', 'onsubmit' => 'filterFunction("'.$datatableURL.'","'.$datatableVar.'",$(this));return false;']) !!}
    <div class="d-flex align-items-center col-12 p-0 parent">
        <div class="d-flex align-items-center mb-2 filter-btn-div">
            <a id="kt_horizontal_search_advanced_link" class="btn btn-primary filter-btn" data-bs-toggle="collapse"
               href="#kt_advanced_search_form" aria-expanded="true">
                <i class="fas fa-filter p-0"></i> {{ __('Filter') }}
            </a>
        </div>
    </div>

    <div class="card mb-7">
        <div class="card-body d-flex flex-wrap p-0">
            <div class="collapse show col-12 mt-4 p-5" id="kt_advanced_search_form">
                <div class="row g-4 gx-6">
                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Child Name / Reference Code') }}</label>
                            {!! Form::text('search_term', null, [
                                'class' => 'form-control form-control-solid',
                                'autocomplete' => 'off',
                                'placeholder' => __('Search by child name or ENR code...'),
                                'oninput' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Classroom') }}</label>
                            {!! Form::select('classroom_id', ['' => __('All Classrooms')] + $classrooms, null, [
                                'id' => 'classroom_id',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Classrooms'),
                                'onchange' => 'submitForm()',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Status') }}</label>
                            {!! Form::select('status', ['' => __('All Statuses')] + $statuses, null, [
                                'id' => 'status',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Statuses'),
                                'onchange' => 'submitForm()',
                                'data-hide-search' => 'true',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Date From') }}</label>
                            {!! Form::date('date_from', null, [
                                'class' => 'form-control form-control-solid',
                                'id' => 'date_from',
                                'onchange' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Date To') }}</label>
                            {!! Form::date('date_to', null, [
                                'class' => 'form-control form-control-solid',
                                'id' => 'date_to',
                                'onchange' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-12 d-flex justify-content-end">
                        <button type="button" class="btn btn-warning" onclick="resetForm()">
                            <i class="fas fa-undo me-1"></i> {{ __('Reset') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {!! Form::close() !!}

    @include('system.datatable')

    <!--begin::Transfer Classroom Modal-->
    <div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-650px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bolder"><i class="fa fa-exchange-alt text-primary me-2"></i>{{ __('Transfer Classroom') }}</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="fa fa-times"></i>
                    </div>
                </div>
                {!! Form::open(['id' => 'transferForm', 'method' => 'POST']) !!}
                <div class="modal-body py-10 px-lg-17">
                    <div id="transfer-modal-alert"></div>

                    <div class="mb-5">
                        <label class="form-label fw-bold">{{ __('Current Classroom') }}:</label>
                        <div id="currentClassroomName" class="badge badge-light-dark fs-6 py-2 px-3 fw-bold"></div>
                    </div>

                    <div class="mb-5">
                        {!! label(__('Destination Classroom'), 'required') !!}
                        {!! Form::select('new_classroom_id', ['' => __('Select Destination Classroom')] + $classrooms, null, [
                            'id' => 'new_classroom_id-form-input',
                            'class' => 'form-select form-select-solid',
                            'required' => true,
                        ]) !!}
                        <div class="invalid-feedback" id="new_classroom_id-form-error"></div>
                    </div>

                    <div class="mb-5">
                        {!! label(__('Transfer Effective Date'), 'required') !!}
                        {!! Form::date('transfer_date', date('Y-m-d'), [
                            'id' => 'transfer_date-form-input',
                            'class' => 'form-control form-control-solid',
                            'required' => true,
                        ]) !!}
                        <div class="invalid-feedback" id="transfer_date-form-error"></div>
                    </div>

                    <div class="mb-5">
                        {!! label(__('Transfer Reason / Notes')) !!}
                        {!! Form::textarea('notes', null, [
                            'id' => 'notes-form-input',
                            'class' => 'form-control form-control-solid',
                            'rows' => 3,
                            'placeholder' => __('Optional reason or remarks for transfer...')
                        ]) !!}
                    </div>
                </div>
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="transfer_submit_btn">
                        <span class="indicator-label"><i class="fa fa-check me-1"></i> {{ __('Confirm Transfer') }}</span>
                    </button>
                </div>
                {!! Form::close() !!}
            </div>
        </div>
    </div>
    <!--end::Transfer Classroom Modal-->

    <!--begin::Cancel Enrollment Modal-->
    <div class="modal fade" id="cancelEnrollmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bolder text-danger"><i class="fa fa-ban text-danger me-2"></i>{{ __('Cancel Enrollment') }}</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="fa fa-times"></i>
                    </div>
                </div>
                {!! Form::open(['id' => 'cancelEnrollmentForm', 'method' => 'POST']) !!}
                <div class="modal-body py-10 px-lg-12">
                    <p class="fs-6 text-gray-700 mb-4">
                        {{ __('Are you sure you want to cancel enrollment') }} <span id="cancelEnrollmentCode" class="badge badge-light-danger fw-bolder font-monospace"></span>?
                        <br/>
                        <span class="text-muted fs-7">{{ __('This will free up the seat in the classroom while retaining the full historical record.') }}</span>
                    </p>

                    <div class="mb-5">
                        {!! label(__('Cancellation Reason / Notes')) !!}
                        {!! Form::textarea('reason', null, [
                            'id' => 'cancel_reason_input',
                            'class' => 'form-control form-control-solid',
                            'rows' => 3,
                            'placeholder' => __('e.g. Relocated, Parent requested withdrawal, etc.')
                        ]) !!}
                    </div>
                </div>
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-times-circle me-1"></i> {{ __('Confirm Cancellation') }}
                    </button>
                </div>
                {!! Form::close() !!}
            </div>
        </div>
    </div>
    <!--end::Cancel Enrollment Modal-->

@endsection

@section('footer')
    <script>
        function submitForm() {
            $('#filterForm').submit();
        }

        function resetForm() {
            $('#status').val('').trigger('change');
            $('#classroom_id').val('').trigger('change');
            var form = $('#filterForm');
            form[0].reset();
            submitForm();
        }

        var activeEnrollmentId = null;

        function openTransferModal(enrollmentId, currentClassroom, currentClassroomId) {
            activeEnrollmentId = enrollmentId;
            $('#currentClassroomName').text(currentClassroom);
            $('#transfer-modal-alert').html('');
            $('#new_classroom_id-form-input').val('');
            $('#transferModal').modal('show');
        }

        $('#transferForm').on('submit', function(e) {
            e.preventDefault();
            if (!activeEnrollmentId) return;

            var form = $(this);
            var btn = $('#transfer_submit_btn');
            btn.attr('disabled', true);

            $.ajax({
                url: "{{ url('system/enrollment') }}/" + activeEnrollmentId + "/transfer",
                type: 'POST',
                data: form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.attr('disabled', false);
                    if (response.status) {
                        $('#transferModal').modal('hide');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: response.message,
                                timer: 1800,
                                showConfirmButton: false
                            });
                        }
                        if (typeof {{$datatableVar}} !== 'undefined') {
                            {{$datatableVar}}.ajax.reload(null, false);
                        } else {
                            location.reload();
                        }
                    } else {
                        $('#transfer-modal-alert').html('<div class="alert alert-danger py-3 px-4">' + response.message + '</div>');
                    }
                },
                error: function(xhr) {
                    btn.attr('disabled', false);
                    var msg = '{{ __("An error occurred during transfer.") }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    $('#transfer-modal-alert').html('<div class="alert alert-danger py-3 px-4">' + msg + '</div>');
                }
            });
        });

        var cancelTargetId = null;

        function cancelEnrollment(enrollmentId, code) {
            cancelTargetId = enrollmentId;
            $('#cancelEnrollmentCode').text(code);
            $('#cancel_reason_input').val('');
            $('#cancelEnrollmentModal').modal('show');
        }

        $('#cancelEnrollmentForm').on('submit', function(e) {
            e.preventDefault();
            if (!cancelTargetId) return;

            $.ajax({
                url: "{{ url('system/enrollment') }}/" + cancelTargetId + "/cancel",
                type: 'POST',
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#cancelEnrollmentModal').modal('hide');
                    if (response.status) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: response.message,
                                timer: 1800,
                                showConfirmButton: false
                            });
                        }
                        if (typeof {{$datatableVar}} !== 'undefined') {
                            {{$datatableVar}}.ajax.reload(null, false);
                        } else {
                            location.reload();
                        }
                    } else {
                        alert(response.message);
                    }
                },
                error: function(xhr) {
                    alert('{{ __("Failed to cancel enrollment.") }}');
                }
            });
        });
    </script>
@endsection
