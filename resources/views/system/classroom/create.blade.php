@extends('system.layout')

@section('content')

    {!! Form::open([
        'id' => 'main-form',
        'onsubmit' => isset($result)
            ? 'FormSubmit("'.route('system.classroom.update', $result->id).'");return false;'
            : 'FormSubmit("'.route('system.classroom.store').'");return false;',
        'method' => isset($result) ? 'PATCH' : 'POST'
    ]) !!}

    <div id="form-alert-message"></div>

    @if(isset($result) && $result->current_enrolled_count > 0)
        <div class="alert alert-dismissible bg-light-info border border-info border-dashed d-flex flex-column flex-sm-row p-5 mb-6">
            <i class="fa fa-info-circle fs-2hx text-info me-4 mb-5 mb-sm-0"></i>
            <div class="d-flex flex-column pe-0 pe-sm-10">
                <h5 class="mb-1 text-info">{{ __('Active Enrolled Children Notice') }}</h5>
                <span>{{ __('This classroom currently has :count active enrolled children. Classroom capacity cannot be set lower than this count.', ['count' => $result->current_enrolled_count]) }}</span>
            </div>
        </div>
    @endif

    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1">
                    <i class="fa fa-school text-primary me-2"></i>
                    {{ isset($result) ? __('Edit Classroom') : __('New Classroom Information') }}
                </span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Fill in classroom specifications, capacity, and settings') }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="row gx-10">
                <!-- Arabic Name -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Classroom Name (Arabic)'), 'required') !!}
                    {!! Form::text('name_ar', isset($result) ? $result->name_ar : old('name_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'name_ar-form-input',
                        'placeholder' => __('e.g. فصل الفراشات')
                    ]) !!}
                    <div class="invalid-feedback" id="name_ar-form-error"></div>
                </div>

                <!-- English Name -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Classroom Name (English)'), 'required') !!}
                    {!! Form::text('name_en', isset($result) ? $result->name_en : old('name_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'name_en-form-input',
                        'placeholder' => __('e.g. Butterflies Class')
                    ]) !!}
                    <div class="invalid-feedback" id="name_en-form-error"></div>
                </div>

                <!-- Room Number / Code -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Room Number / Code')) !!}
                    {!! Form::text('room_number', isset($result) ? $result->room_number : old('room_number'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'room_number-form-input',
                        'placeholder' => __('e.g. RM-101 / A-1')
                    ]) !!}
                    <div class="invalid-feedback" id="room_number-form-error"></div>
                </div>

                <!-- Capacity -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Capacity (Number of Seats)'), 'required') !!}
                    {!! Form::number('capacity', isset($result) ? $result->capacity : old('capacity', 15), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'capacity-form-input',
                        'min' => isset($result) ? max(1, $result->current_enrolled_count) : 1,
                        'placeholder' => __('Capacity must be greater than 0')
                    ]) !!}
                    <div class="invalid-feedback" id="capacity-form-error"></div>
                </div>

                <!-- Status -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Status'), 'required') !!}
                    {!! Form::select('status', $statuses, isset($result) ? $result->status : old('status', 'active'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'status-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="status-form-error"></div>
                </div>

                <!-- Age Group -->
                <div class="col-lg-12 mb-5">
                    {!! label(__('Target Age Group')) !!}
                    {!! Form::select('age_group_id', ['' => __('None / General')] + $ageGroups, isset($result) ? $result->age_group_id : old('age_group_id'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'age_group_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Select suitable age group')
                    ]) !!}
                    <div class="invalid-feedback" id="age_group_id-form-error"></div>
                </div>

                <!-- Description Arabic -->
                <div class="col-lg-6 mb-5">
                    {!! label(__('Description (Arabic)')) !!}
                    {!! Form::textarea('description_ar', isset($result) ? $result->description_ar : old('description_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'description_ar-form-input',
                        'rows' => 3,
                        'placeholder' => __('وصف الفصل الدراسي والأنشطة المقامة فيه...')
                    ]) !!}
                    <div class="invalid-feedback" id="description_ar-form-error"></div>
                </div>

                <!-- Description English -->
                <div class="col-lg-6 mb-5">
                    {!! label(__('Description (English)')) !!}
                    {!! Form::textarea('description_en', isset($result) ? $result->description_en : old('description_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'description_en-form-input',
                        'rows' => 3,
                        'placeholder' => __('Classroom description and learning environment...')
                    ]) !!}
                    <div class="invalid-feedback" id="description_en-form-error"></div>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end py-6 px-9">
            <a href="{{ route('system.classroom.index') }}" class="btn btn-light btn-active-light-primary me-2">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary" id="main_form_submit_btn">
                <span class="indicator-label"><i class="fa fa-save me-1"></i> {{ isset($result) ? __('Update Classroom') : __('Save Classroom') }}</span>
                <span class="indicator-progress">{{ __('Please wait...') }}
                    <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                </span>
            </button>
        </div>
    </div>

    {!! Form::close() !!}

@endsection
