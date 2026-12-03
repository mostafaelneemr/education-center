@extends('system.layout')

@section('content')

@php
    $isEdit = isset($result);
    $fee = $isEdit ? $result : null;
@endphp

<div class="card mb-5 mb-xl-10">
    <div class="card-header border-0">
        <div class="card-title m-0">
            <h3 class="fw-bolder m-0">{{ $isEdit ? __('تعديل بيانات الرسم أو الخدمة') : __('إضافة رسم / خدمة جديدة') }}</h3>
        </div>
    </div>

    @if($isEdit)
        {!! Form::model($fee, ['route' => ['system.fee.update', $fee->id], 'method' => 'PATCH', 'class' => 'form']) !!}
    @else
        {!! Form::open(['route' => 'system.fee.store', 'method' => 'POST', 'class' => 'form']) !!}
    @endif

    <div class="card-body border-top p-9">
        @if($errors->any())
            <div class="alert alert-danger mb-6">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="row mb-6">
            <div class="col-lg-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('الاسم بالعربية') }}</label>
                {!! Form::text('name_ar', null, ['class' => 'form-control form-control-solid', 'placeholder' => __('مثال: مذكرة أحياء / رسوم تسجيل'), 'required']) !!}
            </div>

            <div class="col-lg-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('الاسم بالإنجليزية') }}</label>
                {!! Form::text('name_en', null, ['class' => 'form-control form-control-solid', 'placeholder' => __('مثال: Biology Booklet / Registration Fee'), 'required']) !!}
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label fw-bold fs-6">{{ __('الكود التعريفي (اختياري)') }}</label>
                {!! Form::text('code', null, ['class' => 'form-control form-control-solid', 'placeholder' => __('مثال: BUS-01')]) !!}
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('طبيعة وتكرار الرسم') }}</label>
                {!! Form::select('fee_type', [
                    'recurring_monthly' => __('شهري متكرر'),
                    'one_time' => __('لمرة واحدة (تسجيل / قبول / زي)'),
                    'per_hour' => __('بالساعة / وقت إضافي'),
                    'per_use' => __('بالاستخدام / بالنشاط'),
                ], null, ['class' => 'form-select form-select-solid', 'required']) !!}
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('المبلغ الافتراضي') }}</label>
                {!! Form::number('default_amount', null, ['class' => 'form-control form-control-solid', 'step' => '0.01', 'min' => '0', 'required']) !!}
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label fw-bold fs-6">{{ __('خاضع لضريبة القيمة المضافة') }}</label>
                {!! Form::select('is_taxable', [
                    0 => __('لا (غير خاضع)'),
                    1 => __('نعم (خاضع للضريبة)'),
                ], null, ['class' => 'form-select form-select-solid', 'id' => 'is_taxable_select']) !!}
            </div>

            <div class="col-lg-4 mb-4" id="tax_rate_div">
                <label class="col-form-label fw-bold fs-6">{{ __('نسبة الضريبة %') }}</label>
                {!! Form::number('tax_rate', $isEdit ? $fee->tax_rate : 0, ['class' => 'form-control form-control-solid', 'id' => 'tax_rate_input', 'step' => '0.01', 'min' => '0', 'max' => '100']) !!}
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('حالة التفعيل') }}</label>
                {!! Form::select('status', [
                    'active' => __('نشط ومتاح للاستخدام'),
                    'inactive' => __('معطل مؤقتاً'),
                ], null, ['class' => 'form-select form-select-solid', 'required']) !!}
            </div>

            <div class="col-lg-6 mb-4">
                <label class="col-form-label fw-bold fs-6">{{ __('الوصف بالعربية') }}</label>
                {!! Form::textarea('description_ar', null, ['class' => 'form-control form-control-solid', 'rows' => '3']) !!}
            </div>

            <div class="col-lg-6 mb-4">
                <label class="col-form-label fw-bold fs-6">{{ __('الوصف بالإنجليزية') }}</label>
                {!! Form::textarea('description_en', null, ['class' => 'form-control form-control-solid', 'rows' => '3']) !!}
            </div>
        </div>
    </div>

    <div class="card-footer d-flex justify-content-end py-6 px-9">
        <a href="{{ route('system.fee.index') }}" class="btn btn-light me-3">{{ __('إلغاء') }}</a>
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save me-1"></i> {{ $isEdit ? __('تحديث البيانات') : __('حفظ الرسم') }}
        </button>
    </div>
    {!! Form::close() !!}
</div>

@endsection
