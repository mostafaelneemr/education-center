@extends('system.layout')

@section('content')

    <div class="row g-5 g-xl-8">
        <!--begin::Guardian Profile Summary Card-->
        <div class="col-xl-4">
            <div class="card card-flush h-xl-100">
                <div class="card-body pt-9 text-center">
                    <!-- Icon Avatar -->
                    <div class="symbol symbol-100px symbol-circle mb-5 border border-3 border-white shadow bg-light-primary d-inline-flex align-items-center justify-content-center">
                        <i class="fa fa-user-tie fs-1 text-primary"></i>
                    </div>

                    <!-- Name & Subtitle -->
                    <h3 class="fs-2 text-gray-900 fw-bolder mb-1">{{ $result->full_name_ar }}</h3>
                    @if($result->full_name_en && $result->full_name_en !== $result->full_name_ar)
                        <div class="fs-6 fw-bold text-gray-500 mb-3">{{ $result->full_name_en }}</div>
                    @endif

                    <!-- Status Badge -->
                    <div class="mb-5 d-flex justify-content-center gap-2">
                        @if($result->status === 'active')
                            <span class="badge badge-light-success fs-7 fw-bolder">{{ __('Active') }}</span>
                        @else
                            <span class="badge badge-light-danger fs-7 fw-bolder">{{ __('Inactive') }}</span>
                        @endif

                        <span class="badge badge-light-info fs-7 fw-bolder">
                            <i class="fa fa-language me-1"></i>{{ $result->preferred_language === 'en' ? __('English') : __('Arabic') }}
                        </span>
                    </div>

                    <!-- Details List -->
                    <div class="d-flex flex-column text-start mt-6 border-top pt-4">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Guardian ID') }}:</span>
                            <span class="text-gray-900 fw-bolder">#{{ $result->id }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Primary Phone') }}:</span>
                            <a href="tel:{{ $result->phone_primary }}" class="text-primary fw-bolder" dir="ltr">
                                <i class="fa fa-phone me-1"></i>{{ $result->phone_primary }}
                            </a>
                        </div>

                        @if($result->phone_secondary)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Secondary Phone') }}:</span>
                                <a href="tel:{{ $result->phone_secondary }}" class="text-muted" dir="ltr">
                                    {{ $result->phone_secondary }}
                                </a>
                            </div>
                        @endif

                        @if($result->email)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Email') }}:</span>
                                <a href="mailto:{{ $result->email }}" class="text-primary fs-7">
                                    {{ $result->email }}
                                </a>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ center_profile('id_label') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->national_id_or_iqama ?: '--' }}</span>
                        </div>

                        @if($result->occupation_ar || $result->occupation_en)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Occupation') }}:</span>
                                <span class="text-gray-900">{{ $result->occupation_ar ?: $result->occupation_en }}</span>
                            </div>
                        @endif

                        @if($result->workplace_ar || $result->workplace_en)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-gray-600 fw-bold">{{ __('Workplace') }}:</span>
                                <span class="text-gray-900">{{ $result->workplace_ar ?: $result->workplace_en }}</span>
                            </div>
                        @endif

                        @if($result->address_ar || $result->address_en)
                            <div class="py-2 border-bottom">
                                <span class="text-gray-600 fw-bold d-block mb-1">{{ __('Address') }}:</span>
                                <span class="text-gray-800 fs-7">{{ $result->address_ar ?: $result->address_en }}</span>
                            </div>
                        @endif

                        @if($result->notes)
                            <div class="py-2">
                                <span class="text-gray-600 fw-bold d-block mb-1">{{ __('Notes') }}:</span>
                                <div class="p-3 bg-light rounded text-gray-800 fs-7">{{ $result->notes }}</div>
                            </div>
                        @endif
                    </div>

                    <!-- Quick Actions -->
                    <div class="d-flex justify-content-center gap-2 mt-6">
                        @if(userCan('system.guardian.edit'))
                            <a href="{{ route('system.guardian.edit', $result->id) }}" class="btn btn-sm btn-primary">
                                <i class="fa fa-edit me-1"></i> {{ __('Edit Guardian') }}
                            </a>
                        @endif
                        <a href="{{ route('system.guardian.index') }}" class="btn btn-sm btn-light">
                            <i class="fa fa-arrow-left me-1"></i> {{ __('Back to List') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Guardian Profile Summary Card-->

        <!--begin::Right Column: Associated Children-->
        <div class="col-xl-8">
            <div class="card mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">
                            <i class="fa fa-child text-primary me-2"></i>{{ __('Associated Children') }}
                            <span class="badge badge-light-primary ms-2">{{ $children->count() }}</span>
                        </span>
                        <span class="text-muted mt-1 fw-bold fs-7">{{ __('Children linked to this guardian') }}</span>
                    </h3>
                    @if(userCan('system.guardian.assign-child'))
                        <div class="card-toolbar">
                            <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="modal" data-bs-target="#assignChildModal">
                                <i class="fa fa-plus me-1"></i> {{ __('Assign Child') }}
                            </button>
                        </div>
                    @endif
                </div>

                <div class="card-body py-3">
                    @if($children->isEmpty())
                        <div class="alert alert-dismissible bg-light-warning border border-warning border-dashed d-flex flex-column flex-sm-row p-5 mb-0">
                            <i class="fa fa-exclamation-triangle fs-2hx text-warning me-4 mb-5 mb-sm-0"></i>
                            <div class="d-flex flex-column pe-0 pe-sm-10">
                                <h5 class="mb-1 text-warning">{{ __('No Children Associated Yet') }}</h5>
                                <span>{{ __('This guardian does not have any children linked. Click "Assign Child" to associate a registered child.') }}</span>
                            </div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                                <thead>
                                    <tr class="fw-bolder text-muted bg-light">
                                        <th class="ps-4 min-w-150px rounded-start">{{ __('Child Name') }}</th>
                                        <th class="min-w-100px">{{ __('Relationship') }}</th>
                                        <th class="min-w-100px">{{ __('Age') }}</th>
                                        <th class="min-w-140px">{{ __('Permissions') }}</th>
                                        <th class="min-w-100px text-end pe-4 rounded-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($children as $child)
                                        <tr id="child_row_{{ $child->id }}">
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="symbol symbol-40 symbol-circle me-3">
                                                        <img src="{{ $child->photo_asset }}" alt="{{ $child->full_name }}" style="object-fit:cover; width:40px; height:40px; border-radius:50%;" />
                                                    </div>
                                                    <div class="d-flex flex-column">
                                                        <a href="{{ route('system.center.students.show', $child->id) }}" class="text-gray-900 fw-bolder text-hover-primary fs-6">
                                                            {{ $child->full_name }}
                                                        </a>
                                                        <span class="text-muted fs-8">{{ __('DOB') }}: {{ $child->dob ? $child->dob->format('Y-m-d') : '--' }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-light-info fw-bold">
                                                    {{ $relationships[$child->pivot->relationship] ?? ucfirst($child->pivot->relationship) }}
                                                </span>
                                                @if($child->pivot->is_primary)
                                                    <span class="badge badge-success ms-1">{{ __('Primary') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-light-secondary">{{ $child->age_formatted }}</span>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @if($child->pivot->can_pickup)
                                                        <span class="badge badge-light-success fs-8" title="{{ __('Authorized for Pickup') }}">
                                                            <i class="fa fa-car me-1 text-success"></i>{{ __('Pickup') }}
                                                        </span>
                                                    @endif
                                                    @if($child->pivot->is_financial_sponsor)
                                                        <span class="badge badge-light-primary fs-8" title="{{ __('Financial Sponsor') }}">
                                                            <i class="fa fa-money-bill me-1 text-primary"></i>{{ __('Sponsor') }}
                                                        </span>
                                                    @endif
                                                    @if($child->pivot->can_access_portal)
                                                        <span class="badge badge-light-info fs-8" title="{{ __('Portal Access') }}">
                                                            <i class="fa fa-globe me-1 text-info"></i>{{ __('Portal') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                @if(userCan('system.guardian.remove-child'))
                                                    <button type="button" class="btn btn-icon btn-light-danger btn-sm"
                                                            title="{{ __('Remove association') }}"
                                                            onclick="removeChildAssociation('{{ route('system.guardian.remove-child', ['guardian' => $result->id, 'child' => $child->id]) }}', 'child_row_{{ $child->id }}')">
                                                        <i class="fa fa-unlink"></i>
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
        </div>
        <!--end::Right Column-->
    </div>

    <!--begin::Modal: Assign Child-->
    @if(userCan('system.guardian.assign-child'))
    <div class="modal fade" id="assignChildModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-650px">
            <div class="modal-content">
                {!! Form::open([
                    'id' => 'assign-child-form',
                    'onsubmit' => 'FormSubmit("'.route('system.guardian.assign-child', $result->id).'", "assign-child-form");return false;',
                    'method' => 'POST'
                ]) !!}
                <input type="hidden" name="guardian_id" value="{{ $result->id }}" />

                <div class="modal-header">
                    <h2 class="fw-bolder"><i class="fa fa-child text-primary me-2"></i>{{ __('Assign Child to Guardian') }}</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="fa fa-times"></i>
                    </button>
                </div>

                <div class="modal-body py-6 px-lg-9">
                    <div id="assign-child-form-alert-message"></div>

                    <div class="mb-5">
                        {!! label(__('Select Child'), 'required') !!}
                        {!! Form::select('child_id', ['' => __('Select Child')] + $availableChildren, null, [
                            'class' => 'form-control form-control-solid',
                            'id' => 'child_id-form-input',
                            'data-control' => 'select2',
                            'data-placeholder' => __('Search child by name...'),
                            'data-dropdown-parent' => '#assignChildModal'
                        ]) !!}
                        <div class="invalid-feedback" id="child_id-form-error"></div>
                    </div>

                    <div class="mb-5">
                        {!! label(__('Relationship to Child'), 'required') !!}
                        {!! Form::select('relationship', $relationships, 'father', [
                            'class' => 'form-control form-control-solid',
                            'id' => 'relationship-form-input',
                            'data-control' => 'select2',
                            'data-hide-search' => 'true',
                            'data-dropdown-parent' => '#assignChildModal'
                        ]) !!}
                        <div class="invalid-feedback" id="relationship-form-error"></div>
                    </div>

                    <div class="row g-4 mb-3">
                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="assign_child_is_primary" />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_child_is_primary">
                                    {{ __('Primary Guardian for this Child') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_financial_sponsor" value="1" id="assign_child_is_financial" checked />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_child_is_financial">
                                    {{ __('Financial Sponsor') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="can_pickup" value="1" id="assign_child_can_pickup" checked />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_child_can_pickup">
                                    {{ __('Authorized to Pick Up') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="can_access_portal" value="1" id="assign_child_can_portal" checked />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_child_can_portal">
                                    {{ __('Access Parent Portal') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Assign Child') }}</button>
                </div>

                {!! Form::close() !!}
            </div>
        </div>
    </div>
    @endif
    <!--end::Modal-->

@endsection

@section('footer')
    <script>
        function removeChildAssociation(url, rowId) {
            Swal.fire({
                text: "{{ __('Are you sure you want to remove this child association?') }}",
                icon: "warning",
                showCancelButton: true,
                buttonsStyling: false,
                confirmButtonText: "{{ __('Yes, remove') }}",
                cancelButtonText: "{{ __('Cancel') }}",
                customClass: {
                    confirmButton: "btn btn-danger",
                    cancelButton: "btn btn-light"
                }
            }).then(function (result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (res) {
                            if (res.status) {
                                notify(res.message, 'success');
                                $('#' + rowId).fadeOut(300, function () { $(this).remove(); });
                            } else {
                                notify(res.message, 'error');
                            }
                        },
                        error: function () {
                            notify("{{ __('Failed to remove association') }}", 'error');
                        }
                    });
                }
            });
        }
    </script>
@endsection
