@extends('system.layout')

@section('content')

    {!! Form::open([
        'id' => 'main-form',
        'onsubmit' => isset($result)
            ? 'FormSubmit("'.route('system.enrollment.update', $result->id).'");return false;'
            : 'FormSubmit("'.route('system.enrollment.store').'");return false;',
        'method' => isset($result) ? 'PATCH' : 'POST'
    ]) !!}

    <div id="form-alert-message"></div>

    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1">
                    <i class="fa fa-user-graduate text-primary me-2"></i>
                    {{ isset($result) ? __('Edit Child Enrollment') : __('Enroll Child in Classroom') }}
                </span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Register child placement into an active classroom') }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="row gx-10">
                <!-- Child Selection -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Select Child'), 'required') !!}
                    {!! Form::select('child_id', ['' => __('Select Child to Enroll')] + $children, isset($result) ? $result->child_id : old('child_id', $preselectedChildId), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'child_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Search child name...')
                    ]) !!}
                    <div class="invalid-feedback" id="child_id-form-error"></div>
                </div>

                <!-- Classroom Selection -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Assigned Classroom'), 'required') !!}
                    {!! Form::select('classroom_id', ['' => __('Select Classroom')] + $classrooms, isset($result) ? $result->classroom_id : old('classroom_id'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'classroom_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Select Classroom')
                    ]) !!}
                    <div class="invalid-feedback" id="classroom_id-form-error"></div>
                </div>

                <!-- Academic Year -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Academic Year')) !!}
                    {!! Form::select('academic_year_id', ['' => __('None / General')] + $academicYears, isset($result) ? $result->academic_year_id : old('academic_year_id', $currentYearId ?? null), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'academic_year_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Select Academic Year')
                    ]) !!}
                    <div class="invalid-feedback" id="academic_year_id-form-error"></div>
                </div>

                <!-- Grade Level -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Educational Grade Level')) !!}
                    {!! Form::select('grade_level_id', ['' => __('None / Not Specified')] + ($gradeLevels ?? []), isset($result) ? $result->grade_level_id : old('grade_level_id'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'grade_level_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Select Grade Level')
                    ]) !!}
                    <div class="invalid-feedback" id="grade_level_id-form-error"></div>
                </div>

                <!-- Curriculum Track -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Curriculum Track')) !!}
                    {!! Form::select('curriculum_track_id', ['' => __('None / General Track')] + ($curriculumTracks ?? []), isset($result) ? $result->curriculum_track_id : old('curriculum_track_id'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'curriculum_track_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Select Curriculum Track')
                    ]) !!}
                    <div class="invalid-feedback" id="curriculum_track_id-form-error"></div>
                </div>

                <!-- Enrollment Date -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Enrollment Date'), 'required') !!}
                    {!! Form::date('enrollment_date', isset($result) && $result->enrollment_date ? $result->enrollment_date->format('Y-m-d') : old('enrollment_date', date('Y-m-d')), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'enrollment_date-form-input',
                    ]) !!}
                    <div class="invalid-feedback" id="enrollment_date-form-error"></div>
                </div>

                <!-- Expected End Date -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Expected End Date')) !!}
                    {!! Form::date('end_date', isset($result) && $result->end_date ? $result->end_date->format('Y-m-d') : old('end_date'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'end_date-form-input',
                    ]) !!}
                    <div class="invalid-feedback" id="end_date-form-error"></div>
                </div>

                <!-- Status -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Enrollment Status'), 'required') !!}
                    {!! Form::select('status', $statuses, isset($result) ? $result->status : old('status', 'active'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'status-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="status-form-error"></div>
                </div>

                <!-- Notes -->
                <div class="col-lg-8 mb-5">
                    {!! label(__('Notes & Observations')) !!}
                    {!! Form::textarea('notes', isset($result) ? $result->notes : old('notes'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'notes-form-input',
                        'rows' => 3,
                        'placeholder' => __('Any remarks regarding child admission or classroom requirements...')
                    ]) !!}
                    <div class="invalid-feedback" id="notes-form-error"></div>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end py-6 px-9">
            <a href="{{ route('system.enrollment.index') }}" class="btn btn-light btn-active-light-primary me-2">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary" id="main_form_submit_btn">
                <span class="indicator-label"><i class="fa fa-save me-1"></i> {{ isset($result) ? __('Update Enrollment') : __('Enroll Child') }}</span>
                <span class="indicator-progress">{{ __('Please wait...') }}
                    <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                </span>
            </button>
        </div>
    </div>

    {!! Form::close() !!}

@endsection
