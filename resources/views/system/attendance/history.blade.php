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
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Child') }}</label>
                            {!! Form::select('child_id', ['' => __('All Children')] + $children, null, [
                                'id' => 'child_id',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Children'),
                                'onchange' => 'submitForm()',
                                'data-allow-clear' => 'true'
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

@endsection

@section('footer')
    <script>
        function submitForm() {
            $('#filterForm').submit();
        }

        function resetForm() {
            $('#status').val('').trigger('change');
            $('#classroom_id').val('').trigger('change');
            $('#child_id').val('').trigger('change');
            var form = $('#filterForm');
            form[0].reset();
            submitForm();
        }
    </script>
@endsection
