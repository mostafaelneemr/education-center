@extends('system.layout')

@section('content')

    {!! Form::open([
        'id' => 'main-form',
        'onsubmit' => isset($result)
            ? 'FormSubmit("'.route('system.guardian.update', $result->id).'");return false;'
            : 'FormSubmit("'.route('system.guardian.store').'");return false;',
        'method' => isset($result) ? 'PATCH' : 'POST'
    ]) !!}

    <div id="form-alert-message"></div>
    @if($errors->any())
        <div class="alert alert-danger mb-5">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!--begin::Card 1: Guardian Personal Information-->
    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-user-circle text-primary me-2"></i>{{ __('Guardian Information') }}</span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Fill in guardian personal and contact details') }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="row gx-10">
                <!-- Names in Arabic -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('First Name (Arabic)'), 'required') !!}
                    {!! Form::text('first_name_ar', isset($result) ? $result->first_name_ar : old('first_name_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'first_name_ar-form-input',
                        'placeholder' => __('First Name in Arabic')
                    ]) !!}
                    <div class="invalid-feedback" id="first_name_ar-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Last Name (Arabic)'), 'required') !!}
                    {!! Form::text('last_name_ar', isset($result) ? $result->last_name_ar : old('last_name_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'last_name_ar-form-input',
                        'placeholder' => __('Last Name in Arabic')
                    ]) !!}
                    <div class="invalid-feedback" id="last_name_ar-form-error"></div>
                </div>

                <!-- Names in English -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('First Name (English)')) !!}
                    {!! Form::text('first_name_en', isset($result) ? $result->first_name_en : old('first_name_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'first_name_en-form-input',
                        'placeholder' => __('First Name in English')
                    ]) !!}
                    <div class="invalid-feedback" id="first_name_en-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Last Name (English)')) !!}
                    {!! Form::text('last_name_en', isset($result) ? $result->last_name_en : old('last_name_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'last_name_en-form-input',
                        'placeholder' => __('Last Name in English')
                    ]) !!}
                    <div class="invalid-feedback" id="last_name_en-form-error"></div>
                </div>

                <!-- Contact Info -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Primary Phone'), 'required') !!}
                    {!! Form::text('phone_primary', isset($result) ? $result->phone_primary : old('phone_primary'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'phone_primary-form-input',
                        'placeholder' => center_profile('phone_placeholder')
                    ]) !!}
                    <div class="invalid-feedback" id="phone_primary-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Secondary Phone')) !!}
                    {!! Form::text('phone_secondary', isset($result) ? $result->phone_secondary : old('phone_secondary'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'phone_secondary-form-input',
                        'placeholder' => __('Optional backup phone')
                    ]) !!}
                    <div class="invalid-feedback" id="phone_secondary-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Email Address')) !!}
                    {!! Form::email('email', isset($result) ? $result->email : old('email'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'email-form-input',
                        'placeholder' => __('name@example.com')
                    ]) !!}
                    <div class="invalid-feedback" id="email-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(center_profile('id_label')) !!}
                    {!! Form::text('national_id_or_iqama', isset($result) ? $result->national_id_or_iqama : old('national_id_or_iqama'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'national_id_or_iqama-form-input',
                        'placeholder' => center_profile('id_placeholder')
                    ]) !!}
                    <div class="invalid-feedback" id="national_id_or_iqama-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Preferred Language'), 'required') !!}
                    {!! Form::select('preferred_language', $languages, isset($result) ? $result->preferred_language : old('preferred_language', 'ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'preferred_language-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="preferred_language-form-error"></div>
                </div>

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
            </div>
        </div>
    </div>
    <!--end::Card 1-->

    <!--begin::Card 2: Professional & Location Details-->
    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-briefcase text-primary me-2"></i>{{ __('Workplace & Address') }}</span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Occupation, workplace info, and home address') }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="row gx-10">
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Occupation (Arabic)')) !!}
                    {!! Form::text('occupation_ar', isset($result) ? $result->occupation_ar : old('occupation_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'occupation_ar-form-input',
                        'placeholder' => __('e.g. مهندس, طبيب, معلم')
                    ]) !!}
                    <div class="invalid-feedback" id="occupation_ar-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Occupation (English)')) !!}
                    {!! Form::text('occupation_en', isset($result) ? $result->occupation_en : old('occupation_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'occupation_en-form-input',
                        'placeholder' => __('e.g. Engineer, Doctor, Teacher')
                    ]) !!}
                    <div class="invalid-feedback" id="occupation_en-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Workplace / Employer (Arabic)')) !!}
                    {!! Form::text('workplace_ar', isset($result) ? $result->workplace_ar : old('workplace_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'workplace_ar-form-input',
                        'placeholder' => __('Company or ministry name in Arabic')
                    ]) !!}
                    <div class="invalid-feedback" id="workplace_ar-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Workplace / Employer (English)')) !!}
                    {!! Form::text('workplace_en', isset($result) ? $result->workplace_en : old('workplace_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'workplace_en-form-input',
                        'placeholder' => __('Company or ministry name in English')
                    ]) !!}
                    <div class="invalid-feedback" id="workplace_en-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Home Address (Arabic)')) !!}
                    {!! Form::text('address_ar', isset($result) ? $result->address_ar : old('address_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'address_ar-form-input',
                        'placeholder' => __('City, District, Street')
                    ]) !!}
                    <div class="invalid-feedback" id="address_ar-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Home Address (English)')) !!}
                    {!! Form::text('address_en', isset($result) ? $result->address_en : old('address_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'address_en-form-input',
                        'placeholder' => __('City, District, Street in English')
                    ]) !!}
                    <div class="invalid-feedback" id="address_en-form-error"></div>
                </div>

                <div class="col-12 mb-5">
                    {!! label(__('Additional Notes')) !!}
                    {!! Form::textarea('notes', isset($result) ? $result->notes : old('notes'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'notes-form-input',
                        'rows' => 3,
                        'placeholder' => __('Any extra details, special communication preferences, etc.')
                    ]) !!}
                    <div class="invalid-feedback" id="notes-form-error"></div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Card 2-->

    <!--begin::Actions-->
    <div class="card mb-5">
        <div class="card-body d-flex justify-content-end py-4">
            <a href="{{ route('system.guardian.index') }}" class="btn btn-light me-3">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-check me-1"></i> {{ isset($result) ? __('Update Guardian') : __('Save Guardian') }}
            </button>
        </div>
    </div>
    <!--end::Actions-->

    {!! Form::close() !!}

@endsection
