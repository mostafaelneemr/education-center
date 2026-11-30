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
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Child Name') }}</label>
                            {!! Form::text('name', null, [
                                'class' => 'form-control form-control-solid',
                                'autocomplete' => 'off',
                                'placeholder' => __('Search by child name...'),
                                'oninput' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Guardian Name / Phone') }}</label>
                            {!! Form::text('guardian_search', null, [
                                'class' => 'form-control form-control-solid',
                                'autocomplete' => 'off',
                                'placeholder' => __('Search by guardian or phone...'),
                                'oninput' => 'submitForm()'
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
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Gender') }}</label>
                            {!! Form::select('gender', ['' => __('All Genders')] + $genders, null, [
                                'id' => 'gender',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Genders'),
                                'onchange' => 'submitForm()',
                                'data-hide-search' => 'true',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Blood Type') }}</label>
                            {!! Form::select('blood_type', ['' => __('All Blood Types')] + $bloodTypes, null, [
                                'id' => 'blood_type',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Blood Types'),
                                'onchange' => 'submitForm()',
                                'data-hide-search' => 'true',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Admission Date From') }}</label>
                            {!! Form::date('admission_date_from', null, [
                                'class' => 'form-control form-control-solid',
                                'id' => 'admission_date_from',
                                'onchange' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Admission Date To') }}</label>
                            {!! Form::date('admission_date_to', null, [
                                'class' => 'form-control form-control-solid',
                                'id' => 'admission_date_to',
                                'onchange' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Student Code') }}</label>
                            {!! Form::text('student_code', null, [
                                'class' => 'form-control form-control-solid',
                                'autocomplete' => 'off',
                                'placeholder' => __('Search by student code (e.g. STU-)...'),
                                'oninput' => 'submitForm()'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Grade Level') }}</label>
                            {!! Form::select('grade_level_id', ['' => __('All Grades')] + ($gradeLevels ?? []), null, [
                                'id' => 'grade_level_id',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Grades'),
                                'onchange' => 'submitForm()',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Academic Year') }}</label>
                            {!! Form::select('academic_year_id', ['' => __('All Years')] + ($academicYears ?? []), null, [
                                'id' => 'academic_year_id',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Years'),
                                'onchange' => 'submitForm()',
                                'data-allow-clear' => 'true'
                            ]) !!}
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fs-7 fw-bolder">{{ __('Classroom / Hall') }}</label>
                            {!! Form::select('classroom_id', ['' => __('All Classrooms')] + ($classrooms ?? []), null, [
                                'id' => 'classroom_id',
                                'class' => 'form-control form-control-solid',
                                'data-control' => 'select2',
                                'data-placeholder' => __('All Classrooms'),
                                'onchange' => 'submitForm()',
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
            $('#status').val('').trigger('change');
            $('#gender').val('').trigger('change');
            $('#blood_type').val('').trigger('change');
            $('#grade_level_id').val('').trigger('change');
            $('#academic_year_id').val('').trigger('change');
            $('#classroom_id').val('').trigger('change');
            var form = $('#filterForm');
            form[0].reset();
            submitForm();
        }
    </script>
@endsection
