{{--
    شاشة إعدادات وتفضيلات الإشعارات (Notification Settings & Preferences)
    - تمكين وتعطيل أنواع الإشعارات التلقائية في النظام (حضور، اشتراكات، فواتير).
    - حفظ التفضيلات لتتحكم الإدارة المركزية في مسارات وسيناريوهات الإرسال التلقائي.
--}}
@extends('system.layout')

@section('content')
<div class="card mb-5 mb-xl-10">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title align-items-start flex-column">
            <span class="card-label fw-bold fs-3 mb-1">{{ __('إعدادات وتفضيلات الإشعارات التلقائية') }}</span>
            <span class="text-muted mt-1 fw-semibold fs-7">{{ __('التحكم في إرسال الإشعارات والتنبيهات التلقائية لأولياء الأمور وفريق العمل بناءً على أحداث النظام') }}</span>
        </h3>
    </div>

    <form action="{{ route('system.notification-settings.update') }}" method="POST">
        @csrf

        <div class="card-body border-top p-9">
            <!-- قسم أحداث الحضور والانصراف -->
            <div class="mb-8">
                <div class="d-flex align-items-center mb-4">
                    <div class="symbol symbol-40px symbol-circle me-3">
                        <span class="symbol-label bg-light-primary text-primary">
                            <i class="fa fa-calendar-check fs-4"></i>
                        </span>
                    </div>
                    <div>
                        <h4 class="fw-bold m-0 text-dark">{{ __('إشعارات الحضور وحركة الطلاب') }}</h4>
                        <span class="text-muted fs-8">{{ __('التحكم في إشعار أولياء الأمور بحالات الحضور والغياب والانصراف اليومي') }}</span>
                    </div>
                </div>

                <div class="row g-4">
                    @foreach(['notify_on_absence', 'notify_on_late', 'notify_on_checkin', 'notify_on_checkout'] as $key)
                        @if(isset($settings[$key]))
                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between p-4 bg-light rounded border">
                                    <div class="d-flex flex-column me-3">
                                        <span class="fw-bold text-dark fs-6">{{ $settings[$key]['desc'] }}</span>
                                    </div>
                                    <div class="form-check form-switch form-check-custom form-check-solid">
                                        <input class="form-check-input h-20px w-35px" type="checkbox" name="{{ $key }}" value="1" id="switch_{{ $key }}" {{ $settings[$key]['value'] ? 'checked' : '' }}>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="separator separator-dashed my-6"></div>

            <!-- قسم الاشتراكات والباقات -->
            <div class="mb-8">
                <div class="d-flex align-items-center mb-4">
                    <div class="symbol symbol-40px symbol-circle me-3">
                        <span class="symbol-label bg-light-info text-info">
                            <i class="fa fa-cubes fs-4"></i>
                        </span>
                    </div>
                    <div>
                        <h4 class="fw-bold m-0 text-dark">{{ __('إشعارات الاشتراكات والباقات') }}</h4>
                        <span class="text-muted fs-8">{{ __('التنبيهات الاستباقية لتجديد الاشتراكات ومتابعة الرصيد المتبقي للباقات') }}</span>
                    </div>
                </div>

                <div class="row g-4">
                    @foreach(['notify_on_subscription_expiry', 'notify_on_low_balance'] as $key)
                        @if(isset($settings[$key]))
                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between p-4 bg-light rounded border">
                                    <div class="d-flex flex-column me-3">
                                        <span class="fw-bold text-dark fs-6">{{ $settings[$key]['desc'] }}</span>
                                    </div>
                                    <div class="form-check form-switch form-check-custom form-check-solid">
                                        <input class="form-check-input h-20px w-35px" type="checkbox" name="{{ $key }}" value="1" id="switch_{{ $key }}" {{ $settings[$key]['value'] ? 'checked' : '' }}>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="separator separator-dashed my-6"></div>

            <!-- قسم العمليات المالية والفواتير -->
            <div class="mb-8">
                <div class="d-flex align-items-center mb-4">
                    <div class="symbol symbol-40px symbol-circle me-3">
                        <span class="symbol-label bg-light-success text-success">
                            <i class="fa fa-file-invoice-dollar fs-4"></i>
                        </span>
                    </div>
                    <div>
                        <h4 class="fw-bold m-0 text-dark">{{ __('إشعارات الفواتير والمدفوعات') }}</h4>
                        <span class="text-muted fs-8">{{ __('إشعار أولياء الأمور بالفواتير الجديدة وسندات القبض المعتمدة فقط') }}</span>
                    </div>
                </div>

                <div class="row g-4">
                    @foreach(['notify_on_invoice_issued', 'notify_on_payment_confirmed'] as $key)
                        @if(isset($settings[$key]))
                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between p-4 bg-light rounded border">
                                    <div class="d-flex flex-column me-3">
                                        <span class="fw-bold text-dark fs-6">{{ $settings[$key]['desc'] }}</span>
                                    </div>
                                    <div class="form-check form-switch form-check-custom form-check-solid">
                                        <input class="form-check-input h-20px w-35px" type="checkbox" name="{{ $key }}" value="1" id="switch_{{ $key }}" {{ $settings[$key]['value'] ? 'checked' : '' }}>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="d-flex justify-content-end gap-3 pt-5">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save me-1"></i> {{ __('حفظ الإعدادات والتفضيلات') }}
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
