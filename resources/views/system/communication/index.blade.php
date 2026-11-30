{{--
    شاشة سجل مراسلات أولياء الأمور (Parent Communications History)
    - استعراض كافة الرسائل المرسلة لأولياء الأمور وقنوات التسليم وحالاتها.
    - تتيح الوصول المباشر لشاشة الإرسال الجديد وزر عرض تفاصيل كل رسالة.
--}}
@extends('system.layout')

@section('content')
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold">{{ __('سجل التواصل مع أولياء الأمور') }}</h3>
                <span class="text-muted">{{ __('متابعة كافة الرسائل والإشعارات الموجهة لأولياء الأمور وحالات تسليمها') }}</span>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('system.communication-template.index') }}" class="btn btn-light-info">
                    <i class="fa fa-layer-group me-1"></i> {{ __('قوالب الرسائل') }}
                </a>
                <a href="{{ route('system.communication.create') }}" class="btn btn-primary">
                    <i class="fa fa-paper-plane me-1"></i> {{ __('إرسال رسالة جديدة') }}
                </a>
            </div>
        </div>
    </div>

    @include('system.datatable')
@endsection
