{{--
    إعدادات المنشأة: دولة المنشأة (مصر / السعودية) وبيانات تظهر على الفواتير
--}}
@extends('system.layout')

@section('content')
<form action="{{ route('system.center-settings.update') }}" method="POST" id="center-settings-form">
    @csrf

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <div class="card mb-5">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bold fs-3 mb-1">{{ __('دولة المنشأة') }}</span>
                <span class="text-muted mt-1 fw-semibold fs-7">{{ __('اختيار الدولة يضبط العملة والضريبة وصيغة الجوال ورقم الهوية وأيام العطلة تلقائياً') }}</span>
            </h3>
        </div>
        <div class="card-body border-top p-9">
            <div class="row g-5">
                @foreach ($countries as $code => $profile)
                    <div class="col-md-6">
                        <label class="btn btn-outline btn-outline-dashed btn-active-light-primary d-flex text-start p-6 h-100 {{ $country === $code ? 'active' : '' }}" for="country_{{ $code }}">
                            <input class="form-check-input me-4 mt-1" type="radio" name="country" value="{{ $code }}" id="country_{{ $code }}" data-vat="{{ $profile['vat_rate'] }}" {{ $country === $code ? 'checked' : '' }}>
                            <span class="d-block">
                                <span class="fw-bolder fs-3 d-block mb-3">{{ $profile['name'] }}</span>
                                <span class="text-gray-700 fs-7 d-block">{{ __('العملة') }}: <strong>{{ __($profile['currency']) }}</strong></span>
                                <span class="text-gray-700 fs-7 d-block">{{ __('ضريبة القيمة المضافة الافتراضية') }}: <strong>{{ rtrim(rtrim(number_format($profile['vat_rate'], 2), '0'), '.') }}%</strong></span>
                                <span class="text-gray-700 fs-7 d-block">{{ __('رقم الهوية') }}: <strong>{{ $profile['id_label'] }}</strong></span>
                                <span class="text-gray-700 fs-7 d-block">{{ __('صيغة الجوال') }}: <strong dir="ltr">{{ $profile['phone_placeholder'] }}</strong></span>
                                <span class="text-gray-700 fs-7 d-block">{{ __('العطلة الأسبوعية') }}: <strong>{{ count($profile['weekend']) > 1 ? __('الجمعة والسبت') : __('الجمعة') }}</strong></span>
                            </span>
                        </label>
                    </div>
                @endforeach
            </div>
            <div class="notice d-flex bg-light-warning rounded border-warning border border-dashed p-4 mt-6">
                <i class="fa fa-info-circle text-warning fs-2 me-3"></i>
                <div class="fs-7 text-gray-700">{{ __('تغيير الدولة لا يغيّر عملة الباقات أو الفواتير المسجلة سابقاً؛ يُطبَّق على الباقات والفواتير الجديدة فقط.') }}</div>
            </div>
        </div>
    </div>

    <div class="card mb-5">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="card-label fw-bold fs-3 mb-1">{{ __('بيانات المنشأة على الفواتير') }}</span>
                <span class="text-muted mt-1 fw-semibold fs-7">{{ __('تظهر في رأس الفاتورة وسند القبض المطبوع') }}</span>
            </h3>
        </div>
        <div class="card-body border-top p-9">
            <div class="row g-5">
                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('اسم المنشأة') }}</label>
                    <input type="text" name="center_name" class="form-control form-control-solid" value="{{ old('center_name', $centerName) }}" placeholder="{{ __('مثال: مركز براعم المستقبل لضيافة الأطفال') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('هاتف المنشأة') }}</label>
                    <input type="text" name="phone" class="form-control form-control-solid" value="{{ old('phone', $phone) }}" dir="ltr">
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-bold">{{ __('العنوان') }}</label>
                    <input type="text" name="address" class="form-control form-control-solid" value="{{ old('address', $address) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('الرقم الضريبي') }}</label>
                    <input type="text" name="vat_number" class="form-control form-control-solid" value="{{ old('vat_number', $vatNumber) }}" dir="ltr" placeholder="3xxxxxxxxxxxxx3">
                    <div class="form-text">{{ __('اختياري. في السعودية يتكون من 15 رقماً ويظهر على الفاتورة الضريبية.') }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('نسبة ضريبة القيمة المضافة على الاشتراكات (%)') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="vat_rate" id="vat_rate" class="form-control form-control-solid" value="{{ old('vat_rate', $vatRate) }}" dir="ltr">
                    <input type="hidden" name="vat_rate_touched" id="vat_rate_touched" value="">
                    <div class="form-text">{{ __('تُضاف على فواتير الاشتراكات الجديدة. راجع النسبة المطبقة على منشأتك مع محاسبك.') }}</div>
                </div>
            </div>

            <div class="d-flex justify-content-end pt-8">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save me-1"></i> {{ __('حفظ الإعدادات') }}
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@section('footer')
<script>
    // عند اختيار دولة تُقترح ضريبتها الافتراضية، ما لم يعدّل المستخدم النسبة يدوياً
    document.querySelectorAll('input[name=country]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('label[for^=country_]').forEach(l => l.classList.remove('active'));
            this.closest('label').classList.add('active');
            if (!document.getElementById('vat_rate_touched').value) {
                document.getElementById('vat_rate').value = this.dataset.vat;
            }
        });
    });
    document.getElementById('vat_rate').addEventListener('input', function () {
        document.getElementById('vat_rate_touched').value = '1';
    });
</script>
@endsection
