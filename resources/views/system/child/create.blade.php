@extends('system.layout')

@section('content')

    {!! Form::open([
        'id' => 'main-form',
        'onsubmit' => isset($result)
            ? 'FormSubmit("'.route('system.child.update', $result->id).'");return false;'
            : 'FormSubmit("'.route('system.child.store').'");return false;',
        'method' => isset($result) ? 'PATCH' : 'POST',
        'files' => true,
        'enctype' => 'multipart/form-data'
    ]) !!}

    <div id="form-alert-message"></div>

    <!--begin::Card 1: Basic Information-->
    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-user-circle text-primary me-2"></i>{{ __('Child Information') }}</span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Fill in child personal and administrative information') }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="row gx-10">
                <!-- Arabic Names -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('First Name (Arabic)'), 'required') !!}
                    {!! Form::text('first_name_ar', isset($result) ? $result->first_name_ar : old('first_name_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'first_name_ar-form-input',
                        'placeholder' => __('First Name in Arabic')
                    ]) !!}
                    <div class="invalid-feedback" id="first_name_ar-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Second Name (Arabic)')) !!}
                    {!! Form::text('second_name_ar', isset($result) ? $result->second_name_ar : old('second_name_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'second_name_ar-form-input',
                        'placeholder' => __('Second Name in Arabic')
                    ]) !!}
                    <div class="invalid-feedback" id="second_name_ar-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Last Name (Arabic)'), 'required') !!}
                    {!! Form::text('last_name_ar', isset($result) ? $result->last_name_ar : old('last_name_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'last_name_ar-form-input',
                        'placeholder' => __('Last Name in Arabic')
                    ]) !!}
                    <div class="invalid-feedback" id="last_name_ar-form-error"></div>
                </div>

                <!-- English Names -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('First Name (English)'), 'required') !!}
                    {!! Form::text('first_name_en', isset($result) ? $result->first_name_en : old('first_name_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'first_name_en-form-input',
                        'placeholder' => __('First Name in English')
                    ]) !!}
                    <div class="invalid-feedback" id="first_name_en-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Second Name (English)')) !!}
                    {!! Form::text('second_name_en', isset($result) ? $result->second_name_en : old('second_name_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'second_name_en-form-input',
                        'placeholder' => __('Second Name in English')
                    ]) !!}
                    <div class="invalid-feedback" id="second_name_en-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Last Name (English)'), 'required') !!}
                    {!! Form::text('last_name_en', isset($result) ? $result->last_name_en : old('last_name_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'last_name_en-form-input',
                        'placeholder' => __('Last Name in English')
                    ]) !!}
                    <div class="invalid-feedback" id="last_name_en-form-error"></div>
                </div>

                <!-- Gender and DOB -->
                <div class="col-lg-3 col-md-6 mb-5">
                    {!! label(__('Gender'), 'required') !!}
                    {!! Form::select('gender', $genders, isset($result) ? $result->gender : old('gender', 'male'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'gender-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="gender-form-error"></div>
                </div>

                <div class="col-lg-3 col-md-6 mb-5">
                    {!! label(__('Date of Birth'), 'required') !!}
                    {!! Form::date('dob', isset($result) && $result->dob ? $result->dob->format('Y-m-d') : old('dob'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'dob-form-input',
                        'max' => date('Y-m-d')
                    ]) !!}
                    <div class="invalid-feedback" id="dob-form-error"></div>
                </div>

                <div class="col-lg-3 col-md-6 mb-5">
                    {!! label(__('Blood Type'), 'required') !!}
                    {!! Form::select('blood_type', $bloodTypes, isset($result) ? $result->blood_type : old('blood_type', 'unknown'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'blood_type-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="blood_type-form-error"></div>
                </div>

                <div class="col-lg-3 col-md-6 mb-5">
                    {!! label(__('Nationality')) !!}
                    {!! Form::text('nationality', isset($result) ? $result->nationality : old('nationality', 'Saudi'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'nationality-form-input',
                        'placeholder' => __('Saudi')
                    ]) !!}
                    <div class="invalid-feedback" id="nationality-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('National ID / Birth Certificate No.')) !!}
                    {!! Form::text('national_id_or_birth_cert_no', isset($result) ? $result->national_id_or_birth_cert_no : old('national_id_or_birth_cert_no'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'national_id_or_birth_cert_no-form-input',
                        'placeholder' => __('Enter National ID or Birth Certificate number')
                    ]) !!}
                    <div class="invalid-feedback" id="national_id_or_birth_cert_no-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Status'), 'required') !!}
                    {!! Form::select('status', $statuses, isset($result) ? $result->status : old('status', 'registered'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'status-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="status-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Admission Date'), 'required') !!}
                    {!! Form::date('admission_date', isset($result) && $result->admission_date ? $result->admission_date->format('Y-m-d') : old('admission_date', date('Y-m-d')), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'admission_date-form-input'
                    ]) !!}
                    <div class="invalid-feedback" id="admission_date-form-error"></div>
                </div>

                <!-- Educational Center Fields -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Student Code')) !!}
                    {!! Form::text('student_code', isset($result) ? $result->student_code : old('student_code'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'student_code-form-input',
                        'placeholder' => __('Leave blank to auto-generate (e.g. STU-2026-00001)')
                    ]) !!}
                    <div class="invalid-feedback" id="student_code-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('School Name')) !!}
                    {!! Form::text('school_name', isset($result) ? $result->school_name : old('school_name'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'school_name-form-input',
                        'placeholder' => __('Current School / Institute')
                    ]) !!}
                    <div class="invalid-feedback" id="school_name-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Embassy / Exam Seating Number')) !!}
                    {!! Form::text('embassy_seating_number', isset($result) ? $result->embassy_seating_number : old('embassy_seating_number'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'embassy_seating_number-form-input',
                        'placeholder' => __('e.g. EGY-CAI-12345')
                    ]) !!}
                    <div class="invalid-feedback" id="embassy_seating_number-form-error"></div>
                </div>

                <!-- Photo Upload -->
                <div class="col-lg-6 col-md-12 mb-5">
                    {!! label(__('Profile Photo')) !!}
                    <input type="file" name="photo" id="photo-form-input" class="form-control form-control-solid" accept="image/jpeg,image/png,image/jpg,image/webp" />
                    <div class="form-text">{{ __('Accepted formats: JPEG, PNG, JPG, WebP. Max size: 2MB') }}</div>
                    <div class="invalid-feedback" id="photo-form-error"></div>

                    @if(isset($result) && $result->photo_url)
                        <div class="mt-3 d-flex align-items-center">
                            <img src="{{ $result->photo_asset }}" alt="Photo" class="rounded" style="width: 70px; height: 70px; object-fit: cover; border: 2px solid #e4e6ef;" />
                            <span class="ms-3 text-muted fs-7">{{ __('Current photo uploaded') }}</span>
                        </div>
                    @endif
                </div>

                <div class="col-lg-6 col-md-12 mb-5">
                    {!! label(__('General Notes')) !!}
                    {!! Form::textarea('notes', isset($result) ? $result->notes : old('notes'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'notes-form-input',
                        'rows' => 3,
                        'placeholder' => __('Enter any additional notes about the child...')
                    ]) !!}
                    <div class="invalid-feedback" id="notes-form-error"></div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Card 1-->

    @if(!isset($result))
    <!--begin::Card: Initial Guardian Assignment (Only on creation)-->
    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-user-friends text-success me-2"></i>{{ __('Assign Initial Guardian (Optional)') }}</span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('You can link a primary guardian right away or manage guardians later') }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="row gx-10">
                <div class="col-lg-5 col-md-6 mb-5">
                    {!! label(__('Select Existing Guardian')) !!}
                    {!! Form::select('guardian_id', ['' => __('Select Guardian (Optional)')] + $guardians, old('guardian_id'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'guardian_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Search and select guardian...'),
                        'data-allow-clear' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="guardian_id-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Relationship to Child')) !!}
                    {!! Form::select('relationship', $relationships, old('relationship', 'father'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'relationship-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                    <div class="invalid-feedback" id="relationship-form-error"></div>
                </div>

                <div class="col-lg-3 col-md-12 mb-5 d-flex align-items-center mt-lg-6">
                    <div class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="is_primary" checked />
                        <label class="form-check-label fw-bold text-gray-700 ms-3" for="is_primary">
                            {{ __('Mark as Primary Guardian') }}
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Card: Initial Guardian-->
    @endif

    <!--begin::Card 2: Medical & Health Record-->
    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-heartbeat text-danger me-2"></i>{{ __('Medical & Health Record') }}</span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Health information, allergies, and emergency medical contacts') }}</span>
            </h3>
        </div>
        <div class="card-body pt-3">
            <div class="row gx-10">
                <div class="col-12 mb-5">
                    <div class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="has_allergies" value="1" id="has_allergies"
                            {{ (isset($healthRecord) && $healthRecord->has_allergies) || old('has_allergies') ? 'checked' : '' }}
                            onchange="$('#allergies_wrapper').toggle(this.checked);" />
                        <label class="form-check-label fw-bolder text-gray-800 ms-3" for="has_allergies">
                            <span class="text-danger fw-bolder">{{ __('Child has known allergies') }}</span>
                        </label>
                    </div>
                </div>

                <div class="col-12 mb-5" id="allergies_wrapper" style="{{ (isset($healthRecord) && $healthRecord->has_allergies) || old('has_allergies') ? '' : 'display:none;' }}">
                    {!! label(__('Allergy Details & Triggers')) !!}
                    {!! Form::textarea('allergies', isset($healthRecord) ? $healthRecord->allergies : old('allergies'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'allergies-form-input',
                        'rows' => 2,
                        'placeholder' => __('Specify allergens (food, medications, insect bites) and reaction severity...')
                    ]) !!}
                    <div class="invalid-feedback" id="allergies-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-12 mb-5">
                    {!! label(__('Medical Conditions')) !!}
                    {!! Form::textarea('medical_conditions', isset($healthRecord) ? $healthRecord->medical_conditions : old('medical_conditions'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'medical_conditions-form-input',
                        'rows' => 2,
                        'placeholder' => __('Asthma, epilepsy, speech delay, etc.')
                    ]) !!}
                    <div class="invalid-feedback" id="medical_conditions-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-12 mb-5">
                    {!! label(__('Chronic Diseases')) !!}
                    {!! Form::textarea('chronic_diseases', isset($healthRecord) ? $healthRecord->chronic_diseases : old('chronic_diseases'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'chronic_diseases-form-input',
                        'rows' => 2,
                        'placeholder' => __('Enter any diagnosed chronic diseases...')
                    ]) !!}
                    <div class="invalid-feedback" id="chronic_diseases-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-12 mb-5">
                    {!! label(__('Regular Medications')) !!}
                    {!! Form::textarea('regular_medications', isset($healthRecord) ? $healthRecord->regular_medications : old('regular_medications'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'regular_medications-form-input',
                        'rows' => 2,
                        'placeholder' => __('Medications taken regularly and administration schedule...')
                    ]) !!}
                    <div class="invalid-feedback" id="regular_medications-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-12 mb-5">
                    {!! label(__('Dietary Requirements')) !!}
                    {!! Form::textarea('dietary_requirements', isset($healthRecord) ? $healthRecord->dietary_requirements : old('dietary_requirements'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'dietary_requirements-form-input',
                        'rows' => 2,
                        'placeholder' => __('Gluten-free, lactose-free, vegetarian, religious dietary rules...')
                    ]) !!}
                    <div class="invalid-feedback" id="dietary_requirements-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Pediatrician Name')) !!}
                    {!! Form::text('pediatrician_name', isset($healthRecord) ? $healthRecord->pediatrician_name : old('pediatrician_name'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'pediatrician_name-form-input',
                        'placeholder' => __('Doctor name')
                    ]) !!}
                    <div class="invalid-feedback" id="pediatrician_name-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Pediatrician Phone')) !!}
                    {!! Form::text('pediatrician_phone', isset($healthRecord) ? $healthRecord->pediatrician_phone : old('pediatrician_phone'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'pediatrician_phone-form-input',
                        'placeholder' => center_profile('phone_placeholder')
                    ]) !!}
                    <div class="invalid-feedback" id="pediatrician_phone-form-error"></div>
                </div>

                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Preferred Hospital')) !!}
                    {!! Form::text('preferred_hospital', isset($healthRecord) ? $healthRecord->preferred_hospital : old('preferred_hospital'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'preferred_hospital-form-input',
                        'placeholder' => __('Hospital name')
                    ]) !!}
                    <div class="invalid-feedback" id="preferred_hospital-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Insurance Carrier')) !!}
                    {!! Form::text('insurance_carrier', isset($healthRecord) ? $healthRecord->insurance_carrier : old('insurance_carrier'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'insurance_carrier-form-input',
                        'placeholder' => __('e.g. Bupa, Tawuniya')
                    ]) !!}
                    <div class="invalid-feedback" id="insurance_carrier-form-error"></div>
                </div>

                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Insurance Policy Number')) !!}
                    {!! Form::text('insurance_policy_number', isset($healthRecord) ? $healthRecord->insurance_policy_number : old('insurance_policy_number'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'insurance_policy_number-form-input',
                        'placeholder' => __('Policy / Membership number')
                    ]) !!}
                    <div class="invalid-feedback" id="insurance_policy_number-form-error"></div>
                </div>

                <div class="col-12 mb-5">
                    {!! label(__('Special Care Instructions')) !!}
                    {!! Form::textarea('special_care_instructions', isset($healthRecord) ? $healthRecord->special_care_instructions : old('special_care_instructions'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'special_care_instructions-form-input',
                        'rows' => 2,
                        'placeholder' => __('Immediate action steps in case of emergency or special handling needs...')
                    ]) !!}
                    <div class="invalid-feedback" id="special_care_instructions-form-error"></div>
                </div>
            </div>
        </div>
    </div>
    <!--end::Card 2-->

    <!--begin::Actions-->
    <div class="card mb-5">
        <div class="card-body d-flex justify-content-end py-4">
            <a href="{{ route('system.child.index') }}" class="btn btn-light me-3">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-check me-1"></i> {{ isset($result) ? __('Update Child') : __('Save Child') }}
            </button>
        </div>
    </div>
    <!--end::Actions-->

    {!! Form::close() !!}

@endsection
