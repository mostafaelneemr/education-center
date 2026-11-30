@extends('system.layout')

@section('content')

    {!! Form::open([
        'id' => 'main-form',
        'onsubmit' => isset($result)
            ? 'FormSubmit("'.route('system.subscription-plan.update', $result->id).'");return false;'
            : 'FormSubmit("'.route('system.subscription-plan.store').'");return false;',
        'method' => isset($result) ? 'PATCH' : 'POST'
    ]) !!}

    <div id="form-alert-message"></div>

    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1">
                    <i class="fa fa-cubes text-primary me-2"></i>
                    {{ isset($result) ? __('Edit Subscription Plan') : __('New Subscription Plan / Package') }}
                </span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Define pricing terms, package units, and validity') }}</span>
            </h3>
        </div>

        <div class="card-body pt-3">
            <div class="row gx-10">
                <!-- Arabic Name -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Plan Name (Arabic)'), 'required') !!}
                    {!! Form::text('name_ar', isset($result) ? $result->name_ar : old('name_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'name_ar-form-input',
                        'placeholder' => __('e.g. باقة 20 يوم حضور')
                    ]) !!}
                    <div class="invalid-feedback" id="name_ar-form-error"></div>
                </div>

                <!-- English Name -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Plan Name (English)'), 'required') !!}
                    {!! Form::text('name_en', isset($result) ? $result->name_en : old('name_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'name_en-form-input',
                        'placeholder' => __('e.g. 20-Day Attendance Package')
                    ]) !!}
                    <div class="invalid-feedback" id="name_en-form-error"></div>
                </div>

                <!-- Code -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Plan Code'), 'required') !!}
                    {!! Form::text('code', isset($result) ? $result->code : old('code', $code ?? ''), [
                        'class' => 'form-control form-control-solid font-monospace',
                        'id' => 'code-form-input',
                        'placeholder' => __('e.g. PACK-2026-001')
                    ]) !!}
                    <div class="invalid-feedback" id="code-form-error"></div>
                </div>

                <!-- Plan Type -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Plan Type'), 'required') !!}
                    {!! Form::select('plan_type', $types, isset($result) ? $result->plan_type : old('plan_type', 'monthly'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'plan_type-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true',
                        'onchange' => 'togglePackageFields()'
                    ]) !!}
                    <div class="invalid-feedback" id="plan_type-form-error"></div>
                </div>

                <!-- Price (Base Fee) -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Price / Fee'), 'required') !!}
                    <div class="input-group input-group-solid">
                        {!! Form::number('base_fee', isset($result) ? $result->base_fee : old('base_fee', 0), [
                            'class' => 'form-control form-control-solid',
                            'id' => 'base_fee-form-input',
                            'step' => '0.01',
                            'min' => '0',
                        ]) !!}
                        <span class="input-group-text">{{ __(center_currency()) }}</span>
                    </div>
                    <div class="invalid-feedback" id="base_fee-form-error"></div>
                </div>

                <!-- Day Package: Included Days -->
                <div class="col-lg-4 col-md-6 mb-5" id="field_included_days">
                    {!! label(__('Included Days (Day Package)'), 'required') !!}
                    {!! Form::number('included_days', isset($result) ? $result->included_days : old('included_days'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'included_days-form-input',
                        'min' => '1',
                        'placeholder' => __('e.g. 10 or 20 days')
                    ]) !!}
                    <div class="invalid-feedback" id="included_days-form-error"></div>
                </div>

                <!-- Hour Package: Included Hours -->
                <div class="col-lg-4 col-md-6 mb-5" id="field_included_hours">
                    {!! label(__('Included Hours (Hour Package)'), 'required') !!}
                    {!! Form::number('included_hours', isset($result) ? $result->included_hours : old('included_hours'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'included_hours-form-input',
                        'step' => '0.5',
                        'min' => '0.5',
                        'placeholder' => __('e.g. 50 hours')
                    ]) !!}
                    <div class="invalid-feedback" id="included_hours-form-error"></div>
                </div>

                <!-- Validity Days -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Validity Duration (Days)')) !!}
                    {!! Form::number('validity_days', isset($result) ? $result->validity_days : old('validity_days'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'validity_days-form-input',
                        'min' => '1',
                        'placeholder' => __('Leave blank for default monthly / no limit')
                    ]) !!}
                    <div class="invalid-feedback" id="validity_days-form-error"></div>
                </div>

                <!-- Registration Fee -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Optional Registration Fee')) !!}
                    <div class="input-group input-group-solid">
                        {!! Form::number('registration_fee', isset($result) ? $result->registration_fee : old('registration_fee', 0), [
                            'class' => 'form-control form-control-solid',
                            'id' => 'registration_fee-form-input',
                            'step' => '0.01',
                            'min' => '0',
                        ]) !!}
                        <span class="input-group-text">{{ __(center_currency()) }}</span>
                    </div>
                </div>

                <!-- Status -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Status'), 'required') !!}
                    {!! Form::select('is_active', ['1' => __('Active'), '0' => __('Inactive')], isset($result) ? ($result->is_active ? '1' : '0') : '1', [
                        'class' => 'form-control form-control-solid',
                        'id' => 'is_active-form-input',
                        'data-control' => 'select2',
                        'data-hide-search' => 'true'
                    ]) !!}
                </div>

                <!-- Description Arabic -->
                <div class="col-lg-6 mb-5">
                    {!! label(__('Description & Terms (Arabic)')) !!}
                    {!! Form::textarea('description_ar', isset($result) ? $result->description_ar : old('description_ar'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'description_ar-form-input',
                        'rows' => 3,
                        'placeholder' => __('شروط وأحكام الباقة...')
                    ]) !!}
                </div>

                <!-- Description English -->
                <div class="col-lg-6 mb-5">
                    {!! label(__('Description & Terms (English)')) !!}
                    {!! Form::textarea('description_en', isset($result) ? $result->description_en : old('description_en'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'description_en-form-input',
                        'rows' => 3,
                        'placeholder' => __('Package terms and conditions...')
                    ]) !!}
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end py-6 px-9">
            <a href="{{ route('system.subscription-plan.index') }}" class="btn btn-light me-2">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary" id="main_form_submit_btn">
                <i class="fa fa-save me-1"></i> {{ isset($result) ? __('Update Plan') : __('Save Plan') }}
            </button>
        </div>
    </div>

    {!! Form::close() !!}

@endsection

@section('footer')
    <script>
        function togglePackageFields() {
            var type = $('#plan_type-form-input').val();
            if (type === 'day_pack') {
                $('#field_included_days').show();
                $('#field_included_hours').hide();
            } else if (type === 'hour_pack' || type === 'hourly_pack') {
                $('#field_included_days').hide();
                $('#field_included_hours').show();
            } else {
                $('#field_included_days').hide();
                $('#field_included_hours').hide();
            }
        }
        $(document).ready(function() {
            togglePackageFields();
        });
    </script>
@endsection
