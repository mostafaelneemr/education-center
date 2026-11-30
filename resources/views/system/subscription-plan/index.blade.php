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
                    <div class="col-lg-4 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Plan Name / Code') }}</label>
                            {!! Form::text('name', null, [
                                'class' => 'form-control form-control-solid',
                                'autocomplete' => 'off',
                                'placeholder' => __('Search by name or code...'),
                                'oninput' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Plan Type') }}</label>
                            {!! Form::select('plan_type', ['' => __('All Plan Types')] + $types, null, [
                                'id' => 'plan_type',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Plan Types'),
                                'onchange' => 'submitForm()',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Status') }}</label>
                            {!! Form::select('is_active', ['' => __('All Statuses'), '1' => __('Active'), '0' => __('Inactive')], null, [
                                'id' => 'is_active',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Statuses'),
                                'onchange' => 'submitForm()',
                                'data-hide-search' => 'true',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4 d-flex align-items-end">
                        <div class="mb-3">
                            <button type="button" class="btn btn-warning" onclick="resetForm()">
                                <i class="fas fa-undo me-1"></i> {{ __('Reset') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {!! Form::close() !!}

    @include('system.datatable')

@endsection

@section('footer')
    <script>
        function submitForm() {
            $('#filterForm').submit();
        }

        function resetForm() {
            $('#plan_type').val('').trigger('change');
            $('#is_active').val('').trigger('change');
            var form = $('#filterForm');
            form[0].reset();
            submitForm();
        }
    </script>
@endsection
