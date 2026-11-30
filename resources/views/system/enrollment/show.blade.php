@extends('system.layout')

@section('content')

    <div class="row g-5 g-xl-8">
        <!--begin::Enrollment Summary Card-->
        <div class="col-xl-4">
            <div class="card card-flush h-xl-100">
                <div class="card-body pt-9 text-center">
                    <!-- Icon / Badge -->
                    <div class="symbol symbol-80px symbol-circle mb-4 border border-3 border-white shadow bg-light-primary d-inline-flex align-items-center justify-content-center">
                        <i class="fa fa-id-card fs-1 text-primary"></i>
                    </div>

                    <!-- Enrollment Code -->
                    <h3 class="fs-2 text-gray-900 fw-bolder mb-1 font-monospace">{{ $result->enrollment_code }}</h3>
                    <div class="fs-7 text-muted mb-4">{{ __('Enrollment Reference') }}</div>

                    <!-- Status Badge -->
                    <div class="mb-5">
                        @switch($result->status)
                            @case('active')
                                <span class="badge badge-light-success fs-7 fw-bolder py-2 px-4"><i class="fa fa-check-circle text-success me-1"></i>{{ __('Active') }}</span>
                                @break
                            @case('pending')
                                <span class="badge badge-light-warning fs-7 fw-bolder py-2 px-4"><i class="fa fa-clock text-warning me-1"></i>{{ __('Pending') }}</span>
                                @break
                            @case('completed')
                                <span class="badge badge-light-primary fs-7 fw-bolder py-2 px-4"><i class="fa fa-flag-checkered text-primary me-1"></i>{{ __('Completed') }}</span>
                                @break
                            @case('transferred')
                                <span class="badge badge-light-secondary fs-7 fw-bolder py-2 px-4"><i class="fa fa-exchange-alt text-secondary me-1"></i>{{ __('Transferred') }}</span>
                                @break
                            @case('cancelled')
                                <span class="badge badge-light-danger fs-7 fw-bolder py-2 px-4"><i class="fa fa-times-circle text-danger me-1"></i>{{ __('Cancelled') }}</span>
                                @break
                            @case('withdrawn')
                                <span class="badge badge-light-dark fs-7 fw-bolder py-2 px-4">{{ __('Withdrawn') }}</span>
                                @break
                            @default
                                <span class="badge badge-light fs-7 fw-bolder">{{ $result->status }}</span>
                        @endswitch
                    </div>

                    <!-- Details Table -->
                    <div class="d-flex flex-column text-start mt-6 border-top pt-4">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Child') }}:</span>
                            @if($result->child)
                                <a href="{{ route('system.child.show', $result->child_id) }}" class="text-primary fw-bolder">
                                    {{ $result->child->full_name }}
                                </a>
                            @else
                                <span class="text-gray-900 fw-bolder">--</span>
                            @endif
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Classroom') }}:</span>
                            @if($result->classroom)
                                <a href="{{ route('system.classroom.show', $result->classroom_id) }}" class="text-primary fw-bolder">
                                    {{ $result->classroom->full_name }}
                                </a>
                            @else
                                <span class="text-gray-900 fw-bolder">--</span>
                            @endif
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Enrollment Date') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->enrollment_date ? $result->enrollment_date->format('Y-m-d') : '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Expected End Date') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->end_date ? $result->end_date->format('Y-m-d') : '--' }}</span>
                        </div>

                        @if($result->academicYear)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Academic Year') }}:</span>
                                <span class="text-gray-900 fw-bolder">{{ $result->academicYear->full_name }}</span>
                            </div>
                        @endif

                        @if($result->gradeLevel)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Grade Level') }}:</span>
                                <span class="badge badge-light-success fw-bolder">{{ $result->gradeLevel->full_name }}</span>
                            </div>
                        @endif

                        @if($result->curriculumTrack)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Curriculum Track') }}:</span>
                                <span class="badge badge-light-info fw-bolder">{{ $result->curriculumTrack->full_name }}</span>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Registered By') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->createdBy ? $result->createdBy->name : '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Created At') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->created_at ? $result->created_at->format('Y-m-d H:i') : '--' }}</span>
                        </div>
                    </div>

                    @if($result->notes)
                        <div class="text-start mt-4 p-3 bg-light rounded">
                            <span class="fs-8 fw-bold text-muted d-block mb-1">{{ __('Notes / Remarks') }}:</span>
                            <p class="fs-7 text-gray-700 mb-0">{{ $result->notes }}</p>
                        </div>
                    @endif

                    <!-- Action Buttons -->
                    <div class="d-flex flex-column gap-2 mt-6">
                        @if(userCan('system.enrollment.transfer') && $result->status === 'active')
                            <button type="button" class="btn btn-warning btn-sm" onclick="openTransferModal()">
                                <i class="fa fa-exchange-alt me-1"></i> {{ __('Transfer to Another Classroom') }}
                            </button>
                        @endif

                        @if(userCan('system.enrollment.cancel') && in_array($result->status, ['active', 'pending']))
                            <button type="button" class="btn btn-light-danger btn-sm" onclick="cancelEnrollment()">
                                <i class="fa fa-ban me-1"></i> {{ __('Cancel Enrollment') }}
                            </button>
                        @endif

                        @if(userCan('system.enrollment.edit'))
                            <a href="{{ route('system.enrollment.edit', $result->id) }}" class="btn btn-light btn-sm">
                                <i class="fa fa-edit me-1"></i> {{ __('Edit Enrollment') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <!--end::Enrollment Summary Card-->

        <!--begin::Right Detail Cards-->
        <div class="col-xl-8">
            <!-- Child & Classroom details -->
            <div class="row g-5 mb-5">
                <!-- Child Card -->
                <div class="col-md-6">
                    <div class="card card-flush h-100">
                        <div class="card-header border-0 pt-5">
                            <h4 class="card-title fw-bolder text-gray-800">
                                <i class="fa fa-baby text-primary me-2"></i>{{ __('Enrolled Child Information') }}
                            </h4>
                        </div>
                        <div class="card-body pt-2">
                            @if($result->child)
                                <div class="d-flex align-items-center mb-4">
                                    <div class="symbol symbol-50px symbol-circle me-4">
                                        <img src="{{ $result->child->photo_asset }}" alt="{{ $result->child->full_name }}" />
                                    </div>
                                    <div class="d-flex flex-column">
                                        <a href="{{ route('system.child.show', $result->child_id) }}" class="text-dark fw-bolder fs-6 text-hover-primary">
                                            {{ $result->child->full_name }}
                                        </a>
                                        <span class="text-muted fs-7">{{ $result->child->age_formatted }} ({{ __($result->child->gender) }})</span>
                                    </div>
                                </div>
                                <div class="fs-7 text-gray-600 mb-2">
                                    <strong>{{ __('Blood Type') }}:</strong> <span class="badge badge-light-danger">{{ __($result->child->blood_type) }}</span>
                                </div>
                                <div class="fs-7 text-gray-600 mb-2">
                                    <strong>{{ __('Admission Date') }}:</strong> {{ $result->child->admission_date ? $result->child->admission_date->format('Y-m-d') : '--' }}
                                </div>
                                <div class="mt-3">
                                    <a href="{{ route('system.child.show', $result->child_id) }}" class="btn btn-sm btn-light-primary">
                                        <i class="fa fa-external-link-alt me-1"></i>{{ __('View Child Full Profile') }}
                                    </a>
                                </div>
                            @else
                                <p class="text-muted">{{ __('No child record linked.') }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Classroom Card -->
                <div class="col-md-6">
                    <div class="card card-flush h-100">
                        <div class="card-header border-0 pt-5">
                            <h4 class="card-title fw-bolder text-gray-800">
                                <i class="fa fa-school text-primary me-2"></i>{{ __('Classroom Information') }}
                            </h4>
                        </div>
                        <div class="card-body pt-2">
                            @if($result->classroom)
                                <div class="d-flex flex-column mb-3">
                                    <a href="{{ route('system.classroom.show', $result->classroom_id) }}" class="text-dark fw-bolder fs-6 text-hover-primary">
                                        {{ $result->classroom->full_name }}
                                    </a>
                                    @if($result->classroom->room_number)
                                        <span class="text-muted fs-7">{{ __('Room') }}: {{ $result->classroom->room_number }}</span>
                                    @endif
                                </div>

                                <div class="d-flex justify-content-between py-1 border-bottom fs-7">
                                    <span class="text-gray-600">{{ __('Total Capacity') }}:</span>
                                    <span class="fw-bolder">{{ $result->classroom->capacity }} {{ __('seats') }}</span>
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom fs-7">
                                    <span class="text-gray-600">{{ __('Currently Enrolled') }}:</span>
                                    <span class="fw-bolder text-primary">{{ $result->classroom->current_enrolled_count }} {{ __('Children') }}</span>
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom fs-7">
                                    <span class="text-gray-600">{{ __('Available Seats') }}:</span>
                                    <span class="fw-bolder text-success">{{ $result->classroom->available_seats }} {{ __('seats') }}</span>
                                </div>

                                <div class="mt-4">
                                    <a href="{{ route('system.classroom.show', $result->classroom_id) }}" class="btn btn-sm btn-light-primary">
                                        <i class="fa fa-external-link-alt me-1"></i>{{ __('View Classroom Details') }}
                                    </a>
                                </div>
                            @else
                                <p class="text-muted">{{ __('No classroom record linked.') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Child Other Enrollment History Card -->
            <div class="card card-flush">
                <div class="card-header border-0 pt-5">
                    <h4 class="card-title fw-bolder text-gray-800">
                        <i class="fa fa-history text-primary me-2"></i>{{ __('Other Enrollments for this Child') }}
                    </h4>
                </div>
                <div class="card-body pt-2">
                    @if($childHistory->isEmpty())
                        <div class="text-center py-6">
                            <span class="text-muted fs-7">{{ __('This is the only enrollment record for this child.') }}</span>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle table-row-dashed fs-7 gy-3">
                                <thead>
                                    <tr class="text-start text-muted fw-bolder text-uppercase gs-0">
                                        <th>{{ __('Reference Code') }}</th>
                                        <th>{{ __('Classroom') }}</th>
                                        <th>{{ __('Dates') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-600 fw-bold">
                                    @foreach($childHistory as $history)
                                        <tr>
                                            <td><span class="badge badge-light-primary font-monospace">{{ $history->enrollment_code }}</span></td>
                                            <td>{{ $history->classroom ? $history->classroom->full_name : '--' }}</td>
                                            <td>
                                                {{ $history->enrollment_date ? $history->enrollment_date->format('Y-m-d') : '--' }}
                                                @if($history->end_date)
                                                    <span class="text-muted">&rarr; {{ $history->end_date->format('Y-m-d') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                @switch($history->status)
                                                    @case('active')
                                                        <span class="badge badge-light-success">{{ __('Active') }}</span>
                                                        @break
                                                    @case('transferred')
                                                        <span class="badge badge-light-secondary">{{ __('Transferred') }}</span>
                                                        @break
                                                    @case('completed')
                                                        <span class="badge badge-light-primary">{{ __('Completed') }}</span>
                                                        @break
                                                    @case('cancelled')
                                                        <span class="badge badge-light-danger">{{ __('Cancelled') }}</span>
                                                        @break
                                                    @default
                                                        <span class="badge badge-light">{{ $history->status }}</span>
                                                @endswitch
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('system.enrollment.show', $history->id) }}" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm">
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
        <!--end::Right Detail Cards-->
    </div>

    <!--begin::Transfer Modal-->
    <div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-600px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bolder"><i class="fa fa-exchange-alt text-primary me-2"></i>{{ __('Transfer Child to Another Classroom') }}</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="fa fa-times"></i>
                    </div>
                </div>
                {!! Form::open(['url' => route('system.enrollment.transfer', $result->id), 'id' => 'transferForm', 'method' => 'POST']) !!}
                <div class="modal-body py-8 px-lg-12">
                    <div id="transfer-modal-alert"></div>

                    <div class="mb-5">
                        <label class="form-label fw-bold">{{ __('Current Classroom') }}:</label>
                        <div class="badge badge-light-dark fs-6 py-2 px-3 fw-bold">{{ $result->classroom ? $result->classroom->full_name : '#' . $result->classroom_id }}</div>
                    </div>

                    <div class="mb-5">
                        {!! label(__('Destination Classroom'), 'required') !!}
                        <select name="new_classroom_id" id="new_classroom_id" class="form-select form-select-solid" required>
                            <option value="">{{ __('Select Destination Classroom') }}</option>
                            @foreach($activeClassrooms as $c)
                                @php
                                    $avail = $c->available_seats;
                                @endphp
                                <option value="{{ $c->id }}" {{ $avail <= 0 ? 'disabled' : '' }}>
                                    {{ $c->full_name }} ({{ $avail }} {{ __('seats available') }}) {{ $avail <= 0 ? '[' . __('Full') . ']' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-5">
                        {!! label(__('Transfer Effective Date'), 'required') !!}
                        {!! Form::date('transfer_date', date('Y-m-d'), ['class' => 'form-control form-control-solid', 'required' => true]) !!}
                    </div>

                    <div class="mb-5">
                        {!! label(__('Transfer Reason / Notes')) !!}
                        {!! Form::textarea('notes', null, ['class' => 'form-control form-control-solid', 'rows' => 3, 'placeholder' => __('Reason for transferring child between classrooms...')]) !!}
                    </div>
                </div>
                <div class="modal-footer flex-center">
                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="transfer_submit_btn">
                        <i class="fa fa-check me-1"></i> {{ __('Execute Transfer') }}
                    </button>
                </div>
                {!! Form::close() !!}
            </div>
        </div>
    </div>
    <!--end::Transfer Modal-->

    <!--begin::Cancel Modal-->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bolder text-danger"><i class="fa fa-ban text-danger me-2"></i>{{ __('Cancel Enrollment') }}</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="fa fa-times"></i>
                    </div>
                </div>
                {!! Form::open(['url' => route('system.enrollment.cancel', $result->id), 'id' => 'cancelForm', 'method' => 'POST']) !!}
                <div class="modal-body py-8 px-lg-12">
                    <p class="fs-6 text-gray-700 mb-4">
                        {{ __('Are you sure you want to cancel this enrollment') }} ({{ $result->enrollment_code }})?
                        <br/>
                        <span class="text-muted fs-7">{{ __('The child will be removed from the active classroom list, freeing up 1 seat.') }}</span>
                    </p>

                    <div class="mb-5">
                        {!! label(__('Cancellation Reason')) !!}
                        {!! Form::textarea('reason', null, ['class' => 'form-control form-control-solid', 'rows' => 3, 'placeholder' => __('Enter reason for cancelling enrollment...')]) !!}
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
    <!--end::Cancel Modal-->

@endsection

@section('footer')
    <script>
        function openTransferModal() {
            $('#transfer-modal-alert').html('');
            $('#transferModal').modal('show');
        }

        function cancelEnrollment() {
            $('#cancelModal').modal('show');
        }

        $('#transferForm').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = $('#transfer_submit_btn');
            btn.attr('disabled', true);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.attr('disabled', false);
                    if (response.status) {
                        $('#transferModal').modal('hide');
                        if (response.data && response.data.url) {
                            window.location.href = response.data.url;
                        } else {
                            location.reload();
                        }
                    } else {
                        $('#transfer-modal-alert').html('<div class="alert alert-danger py-3 px-4">' + response.message + '</div>');
                    }
                },
                error: function(xhr) {
                    btn.attr('disabled', false);
                    var msg = '{{ __("Transfer failed.") }}';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    $('#transfer-modal-alert').html('<div class="alert alert-danger py-3 px-4">' + msg + '</div>');
                }
            });
        });

        $('#cancelForm').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#cancelModal').modal('hide');
                    if (response.status) {
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('{{ __("Cancellation failed.") }}');
                }
            });
        });
    </script>
@endsection
