{{--
    شاشة تفاصيل مراسلة ولي الأمر (Parent Communication Details & Audit Trail)
    - استعراض كامل للرسالة المرسلة لولي الأمر.
    - تفاصيل المستلم، الطالب المرتبط، القناة وحالة التسليم الفعلية.
    - سجل التدقيق الزمني (تاريخ الإنشاء، الإرسال، التسليم) وهوية الموظف المرسل أو النظام التلقائي.
--}}
@extends('system.layout')

@section('content')
<div class="row">
    <div class="col-lg-8">
        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title align-items-start flex-column">
                    <span class="card-label fw-bold fs-3 mb-1">{{ $result->subject }}</span>
                    <span class="text-muted mt-1 fw-semibold fs-7">{{ __('معرف الرسالة:') }} #{{ $result->id }}</span>
                </h3>
                <div class="card-toolbar">
                    @php
                        $statusClass = [
                            'draft'     => 'badge-light-warning',
                            'queued'    => 'badge-light-info',
                            'sent'      => 'badge-light-primary',
                            'delivered' => 'badge-light-success',
                            'failed'    => 'badge-light-danger',
                            'read'      => 'badge-success',
                        ][$result->status] ?? 'badge-light-secondary';
                    @endphp
                    <span class="badge {{ $statusClass }} fs-7 p-2">{{ __($result->status) }}</span>
                </div>
            </div>

            <div class="card-body border-top p-9">
                <div class="mb-6">
                    <label class="fw-bold fs-6 text-muted mb-2">{{ __('نص الرسالة المرسلة:') }}</label>
                    <div class="p-5 bg-light rounded border text-gray-800 fs-5" style="white-space: pre-wrap; line-height: 1.8;">{{ $result->message_body }}</div>
                </div>

                @if($result->delivery_notes)
                    <div class="alert alert-light-danger p-4 mb-4">
                        <i class="fa fa-exclamation-triangle text-danger me-2"></i>
                        <strong>{{ __('ملاحظات التسليم / الخطأ:') }}</strong>
                        <span class="text-danger">{{ $result->delivery_notes }}</span>
                    </div>
                @endif

                @if($result->idempotency_key)
                    <div class="text-muted fs-8">
                        <i class="fa fa-fingerprint me-1"></i> {{ __('مفتاح التفرد الأمني:') }} <code>{{ $result->idempotency_key }}</code>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- بيانات المستلم والارتباط -->
        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title fw-bold fs-4">{{ __('بيانات المستلم والتوصيل') }}</h3>
            </div>
            <div class="card-body border-top p-6">
                <div class="d-flex align-items-center mb-4">
                    <div class="symbol symbol-45px symbol-circle me-3">
                        <span class="symbol-label bg-light-primary text-primary fw-bold">
                            <i class="fa fa-user fs-4"></i>
                        </span>
                    </div>
                    <div>
                        <span class="text-muted fs-8 d-block">{{ __('ولي الأمر المستلم') }}</span>
                        @if($result->guardian)
                            <a href="{{ route('system.guardian.show', $result->guardian->id) }}" class="fw-bold text-dark text-hover-primary fs-6">
                                {{ $result->guardian->full_name }}
                            </a>
                        @else
                            <span class="text-muted">{{ __('غير محدد') }}</span>
                        @endif
                    </div>
                </div>

                @if($result->child)
                    <div class="d-flex align-items-center mb-4">
                        <div class="symbol symbol-45px symbol-circle me-3">
                            <span class="symbol-label bg-light-info text-info fw-bold">
                                <i class="fa fa-baby fs-4"></i>
                            </span>
                        </div>
                        <div>
                            <span class="text-muted fs-8 d-block">{{ __('الطالب المرتبط') }}</span>
                            <a href="{{ route('system.center.students.show', $result->child->id) }}" class="fw-bold text-dark text-hover-info fs-6">
                                {{ $result->child->full_name }}
                            </a>
                        </div>
                    </div>
                @endif

                <div class="separator my-4"></div>

                <div class="mb-3">
                    <span class="text-muted fs-8 d-block">{{ __('قناة التسليم') }}</span>
                    <span class="badge badge-light-primary fs-7 mt-1">{{ strtoupper($result->channel) }}</span>
                </div>

                <div class="mb-3">
                    <span class="text-muted fs-8 d-block">{{ __('جهة الاتصال المستخدمة') }}</span>
                    <span class="fw-bold text-dark">{{ $result->recipient_contact ?: '-' }}</span>
                </div>

                <div class="mb-3">
                    <span class="text-muted fs-8 d-block">{{ __('التصنيف') }}</span>
                    <span class="badge badge-light-dark fs-8">{{ $result->category }}</span>
                </div>

                @if($result->template)
                    <div class="mb-3">
                        <span class="text-muted fs-8 d-block">{{ __('القالب المستخدم') }}</span>
                        <span class="fw-bold text-info">{{ $result->template->name }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- سجل التدقيق الزمني -->
        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title fw-bold fs-4">{{ __('سجل التدقيق والتتبع') }}</h3>
            </div>
            <div class="card-body border-top p-6">
                <div class="mb-3">
                    <span class="text-muted fs-8 d-block">{{ __('جهة الإرسال') }}</span>
                    <span class="fw-bold text-dark">
                        {{ $result->sender ? $result->sender->name : __('نظام المركز التلقائي') }}
                    </span>
                </div>

                <div class="mb-3">
                    <span class="text-muted fs-8 d-block">{{ __('تاريخ الإنشاء') }}</span>
                    <span class="fw-bold text-dark">{{ $result->created_at ? $result->created_at->format('Y-m-d H:i:s') : '-' }}</span>
                </div>

                <div class="mb-3">
                    <span class="text-muted fs-8 d-block">{{ __('تاريخ الإرسال') }}</span>
                    <span class="fw-bold text-dark">{{ $result->sent_at ? $result->sent_at->format('Y-m-d H:i:s') : '-' }}</span>
                </div>

                @if($result->delivered_at)
                    <div class="mb-3">
                        <span class="text-muted fs-8 d-block">{{ __('تاريخ تأكيد التسليم') }}</span>
                        <span class="fw-bold text-success">{{ $result->delivered_at->format('Y-m-d H:i:s') }}</span>
                    </div>
                @endif

                <div class="d-grid mt-4">
                    <a href="{{ route('system.communication.index') }}" class="btn btn-light">
                        <i class="fa fa-arrow-right me-1"></i> {{ __('العودة إلى سجل المراسلات') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
