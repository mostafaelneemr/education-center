@extends('system.layout')

@section('content')

    {!! Form::open([
        'id' => 'main-form',
        'onsubmit' => isset($result)
            ? 'FormSubmit("'.route('system.child-subscription.update', $result->id).'");return false;'
            : 'FormSubmit("'.route('system.child-subscription.store').'");return false;',
        'method' => isset($result) ? 'PATCH' : 'POST'
    ]) !!}

    <div id="form-alert-message"></div>

    <div class="card mb-5 mb-xl-8">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bolder fs-3 mb-1">
                    <i class="fa fa-id-badge text-primary me-2"></i>
                    {{ isset($result) ? __('Edit Child Subscription') : __('Assign Subscription / Package to Child') }}
                </span>
                <span class="text-muted mt-1 fw-bold fs-7">{{ __('Enroll child into a monthly subscription or attendance package') }}</span>
            </h3>
        </div>

        <div class="card-body pt-3">
            <div class="row gx-10">
                <!-- Child Selection -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Select Child'), 'required') !!}
                    {!! Form::select('child_id', ['' => __('Select Child')] + $children, isset($result) ? $result->child_id : old('child_id', $preselectedChildId), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'child_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Search child name...')
                    ]) !!}
                    <div class="invalid-feedback" id="child_id-form-error"></div>
                </div>

                <!-- Plan Selection -->
                <div class="col-lg-6 col-md-6 mb-5">
                    {!! label(__('Subscription Plan / Package'), 'required') !!}
                    {!! Form::select('fee_plan_id', ['' => __('Select Subscription Plan')] + $plans, isset($result) ? $result->fee_plan_id : old('fee_plan_id'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'fee_plan_id-form-input',
                        'data-control' => 'select2',
                        'data-placeholder' => __('Select Plan'),
                        'onchange' => 'onPlanChange()'
                    ]) !!}
                    <div class="invalid-feedback" id="fee_plan_id-form-error"></div>
                </div>

                <!-- Agreed Price -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Contractual Agreed Price'), 'required') !!}
                    <div class="input-group input-group-solid">
                        {!! Form::number('agreed_price', isset($result) ? ($result->agreed_price ?: $result->custom_monthly_fee) : old('agreed_price'), [
                            'class' => 'form-control form-control-solid font-monospace',
                            'id' => 'agreed_price-form-input',
                            'step' => '0.01',
                            'min' => '0',
                        ]) !!}
                        <span class="input-group-text">{{ __(center_currency()) }}</span>
                    </div>
                    <span class="text-muted fs-8">{{ __('Locked at purchase time; future plan changes will not affect this.') }}</span>
                    <div class="invalid-feedback" id="agreed_price-form-error"></div>
                </div>

                <!-- Start Date -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Start Date'), 'required') !!}
                    {!! Form::date('start_date', isset($result) && $result->start_date ? $result->start_date->format('Y-m-d') : old('start_date', date('Y-m-d')), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'start_date-form-input',
                        'onchange' => 'calculateExpiry()'
                    ]) !!}
                    <div class="invalid-feedback" id="start_date-form-error"></div>
                </div>

                <!-- Expiration Date -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Expiration Date')) !!}
                    {!! Form::date('end_date', isset($result) && $result->end_date ? $result->end_date->format('Y-m-d') : old('end_date'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'end_date-form-input',
                    ]) !!}
                    <span class="text-muted fs-8">{{ __('Auto-calculated based on plan validity; can be manually overridden.') }}</span>
                    <div class="invalid-feedback" id="end_date-form-error"></div>
                </div>

                <!-- Status -->
                <div class="col-lg-4 col-md-6 mb-5">
                    {!! label(__('Subscription Status'), 'required') !!}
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
                    {!! label(__('Notes & Contractual Terms')) !!}
                    {!! Form::textarea('notes', isset($result) ? $result->notes : old('notes'), [
                        'class' => 'form-control form-control-solid',
                        'id' => 'notes-form-input',
                        'rows' => 3,
                        'placeholder' => __('Any remarks or agreement conditions...')
                    ]) !!}
                    <div class="invalid-feedback" id="notes-form-error"></div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end py-6 px-9">
            <a href="{{ route('system.child-subscription.index') }}" class="btn btn-light me-2">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary" id="main_form_submit_btn">
                <i class="fa fa-save me-1"></i> {{ isset($result) ? __('Update Subscription') : __('Confirm & Assign') }}
            </button>
        </div>
    </div>

    {!! Form::close() !!}

@endsection

@section('footer')
    <script>
        var planMeta = @json($planMeta ?? []);

        function onPlanChange() {
            var planId = $('#fee_plan_id-form-input').val();
            if (planMeta && planMeta[planId]) {
                var meta = planMeta[planId];
                if (!$('#agreed_price-form-input').val() || $('#agreed_price-form-input').val() == 0) {
                    $('#agreed_price-form-input').val(meta.price);
                }
                calculateExpiry();
            }
        }

        function calculateExpiry() {
            var planId = $('#fee_plan_id-form-input').val();
            var startDateVal = $('#start_date-form-input').val();
            if (!planId || !startDateVal || !planMeta || !planMeta[planId]) return;

            var meta = planMeta[planId];
            var d = new Date(startDateVal);

            if (meta.validity_days && meta.validity_days > 0) {
                d.setDate(d.getDate() + parseInt(meta.validity_days));
                $('#end_date-form-input').val(d.toISOString().slice(0, 10));
            } else if (meta.type === 'monthly' || meta.type === 'full_time') {
                d.setMonth(d.getMonth() + 1);
                d.setDate(d.getDate() - 1);
                $('#end_date-form-input').val(d.toISOString().slice(0, 10));
            }
        }
    </script>
@endsection
