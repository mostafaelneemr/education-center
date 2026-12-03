{{--
    شاشة إرسال رسالة جديدة لأولياء الأمور (Send Parent Message)
    - تدعم الإرسال الفردي والإرسال الجماعي المصرح به.
    - التحقق الصارم من علاقة ولي الأمر بالطالب المختار.
    - معاينة القوالب النصية الحية وتعبئة المتغيرات المعتمدة قبل الإرسال.
    - دعم اختيار قنوات التسليم المتعددة (In-App, Email, SMS, WhatsApp).
--}}
@extends('system.layout')

@section('content')
<div class="card mb-5 mb-xl-10">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title align-items-start flex-column">
            <span class="card-label fw-bold fs-3 mb-1">{{ __('إرسال رسالة إلى أولياء الأمور') }}</span>
            <span class="text-muted mt-1 fw-semibold fs-7">{{ __('إرسال إشعارات وتنبيهات مباشرة لولي الأمر مع دعم القوالب والمعاينة الحية') }}</span>
        </h3>
        <div class="card-toolbar">
            <ul class="nav nav-pills nav-pills-sm nav-light">
                <li class="nav-item">
                    <a class="nav-link btn btn-active-light btn-color-muted py-2 px-4 active fw-bold" data-bs-toggle="tab" href="#kt_tab_single" id="tab-single-link">{{ __('إرسال فردي لولي أمر') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link btn btn-active-light btn-color-muted py-2 px-4 fw-bold" data-bs-toggle="tab" href="#kt_tab_bulk" id="tab-bulk-link">{{ __('إرسال جماعي محدد') }}</a>
                </li>
            </ul>
        </div>
    </div>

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
        <div class="tab-content" id="myTabContent">
            <!-- تبويب الإرسال الفردي -->
            <div class="tab-pane fade show active" id="kt_tab_single" role="tabpanel">
                <form action="{{ route('system.communication.store') }}" method="POST" id="single-comm-form">
                    @csrf

                    <div class="row mb-5">
                        <div class="col-md-6 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('ولي الأمر المستلم') }}</label>
                            <select name="guardian_id" id="guardian_select" class="form-select form-select-solid" required data-control="select2" data-placeholder="{{ __('اختر ولي الأمر...') }}">
                                <option value="">{{ __('اختر ولي الأمر...') }}</option>
                                @foreach($guardians as $g)
                                    @php $gPhone = $g->phone_primary ?: $g->mobile_number; @endphp
                                    <option value="{{ $g->id }}" data-email="{{ $g->email }}" data-phone="{{ $gPhone }}">
                                        {{ $g->full_name }}{{ $gPhone ? ' (' . $gPhone . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label class="fw-bold fs-6 mb-2">{{ __('الطالب المعني (اختياري)') }}</label>
                            <select name="child_id" id="child_select" class="form-select form-select-solid" data-control="select2" data-placeholder="{{ __('اختر الطالب...') }}">
                                <option value="">{{ __('بدون تحديد طالب محدد') }}</option>
                                @foreach($children as $c)
                                    @php $cCode = $c->student_code ?: $c->admission_number; @endphp
                                    <option value="{{ $c->id }}">{{ $c->full_name }}{{ $cCode ? ' (' . $cCode . ')' : '' }}</option>
                                @endforeach
                            </select>
                            <span class="text-muted fs-8">{{ __('في حال اختيار طالب، سيتم التحقق من ربط ولي الأمر به أمنياً.') }}</span>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-md-4 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('قناة التسليم') }}</label>
                            <select name="channel" id="channel_select" class="form-select form-select-solid" required>
                                <option value="in_app">{{ __('إشعار داخلي (In-App)') }}</option>
                                <option value="email">{{ __('بريد إلكتروني (Email)') }}</option>
                                <option value="sms">{{ __('رسالة نصية (SMS)') }}</option>
                                <option value="whatsapp">{{ __('واتساب (WhatsApp)') }}</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('تصنيف الرسالة') }}</label>
                            <select name="category" class="form-select form-select-solid" required>
                                <option value="general">{{ __('عام') }}</option>
                                <option value="attendance">{{ __('حضور وغياب') }}</option>
                                <option value="subscription">{{ __('اشتراكات وباقات') }}</option>
                                <option value="invoice">{{ __('مالي وفواتير') }}</option>
                                <option value="emergency">{{ __('طوارئ وتنبيه عاجل') }}</option>
                                <option value="announcement">{{ __('إعلان نشاط أو فعالية') }}</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-4">
                            <label class="fw-bold fs-6 mb-2">{{ __('اختيار قالب جاهز (اختياري)') }}</label>
                            <select name="template_id" id="template_select" class="form-select form-select-solid">
                                <option value="">{{ __('كتابة رسالة مخصصة مباشرة...') }}</option>
                                @foreach($templates as $tmpl)
                                    <option value="{{ $tmpl->id }}" data-category="{{ $tmpl->category }}" data-channel="{{ $tmpl->channel }}">
                                        {{ $tmpl->name }} ({{ $tmpl->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-12 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('عنوان / موضوع الرسالة') }}</label>
                            <input type="text" name="subject" id="subject_input" class="form-control form-control-solid" placeholder="{{ __('أدخل موضوع الرسالة...') }}" required maxlength="255">
                        </div>

                        <div class="col-12 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('نص الرسالة') }}</label>
                            <textarea name="message_body" id="body_input" class="form-control form-control-solid" rows="5" placeholder="{{ __('أدخل نص الرسالة المراد إرسالها...') }}" required></textarea>
                            <span class="text-muted fs-8">{{ __('يتم التحقق الصارم من المتغيرات وتطهير النصوص لمنع أي حقن أو تعليمات غير مصرح بها.') }}</span>
                        </div>
                    </div>

                    <!-- صندوق المعاينة الحية -->
                    <div class="card bg-light-info border border-info border-dashed p-5 mb-6" id="preview-box">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fa fa-eye text-info fs-3 me-2"></i>
                            <h5 class="fw-bold text-dark m-0">{{ __('معاينة الرسالة قبل الإرسال') }}</h5>
                        </div>
                        <div class="mb-2">
                            <strong>{{ __('الموضوع:') }}</strong> <span id="preview-subject" class="text-primary">-</span>
                        </div>
                        <div>
                            <strong>{{ __('المحتوى:') }}</strong>
                            <div id="preview-body" class="p-3 bg-white rounded border mt-1 text-gray-800" style="white-space: pre-wrap;">-</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3">
                        <a href="{{ route('system.communication.index') }}" class="btn btn-light">{{ __('إلغاء') }}</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-paper-plane me-1"></i> {{ __('إرسال الرسالة الآن') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- تبويب الإرسال الجماعي -->
            <div class="tab-pane fade" id="kt_tab_bulk" role="tabpanel">
                <form action="{{ route('system.communication.bulk') }}" method="POST" id="bulk-comm-form">
                    @csrf

                    <div class="alert alert-primary d-flex align-items-center p-5 mb-5">
                        <i class="fa fa-info-circle fs-2 text-primary me-4"></i>
                        <div class="d-flex flex-column">
                            <h4 class="mb-1 text-dark">{{ __('إرسال رسائل جماعية مصرح بها') }}</h4>
                            <span>{{ __('يتيح لك هذا الخيار تحديد عدة أولياء أمور أو إرسال إعلان عام لهم دفعة واحدة مع تسجيل تدقيق كامل لعملية الإرسال.') }}</span>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-12 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('أولياء الأمور المستهدفون') }}</label>
                            <select name="guardian_ids[]" id="bulk_guardians_select" class="form-select form-select-solid" multiple required data-control="select2" data-placeholder="{{ __('اختر أولياء الأمور المستهدفين...') }}">
                                @foreach($guardians as $g)
                                    @php $gPhone = $g->phone_primary ?: $g->mobile_number; @endphp
                                    <option value="{{ $g->id }}">{{ $g->full_name }}{{ $gPhone ? ' (' . $gPhone . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-md-4 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('قناة التسليم') }}</label>
                            <select name="channel" class="form-select form-select-solid" required>
                                <option value="in_app">{{ __('إشعار داخلي (In-App)') }}</option>
                                <option value="email">{{ __('بريد إلكتروني (Email)') }}</option>
                                <option value="sms">{{ __('رسالة نصية (SMS)') }}</option>
                                <option value="whatsapp">{{ __('واتساب (WhatsApp)') }}</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('تصنيف الرسالة') }}</label>
                            <select name="category" class="form-select form-select-solid" required>
                                <option value="announcement">{{ __('إعلان عام') }}</option>
                                <option value="general">{{ __('عام') }}</option>
                                <option value="emergency">{{ __('تنبيه عاجل') }}</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-4">
                            <label class="fw-bold fs-6 mb-2">{{ __('اختيار قالب (اختياري)') }}</label>
                            <select name="template_id" id="bulk_template_select" class="form-select form-select-solid">
                                <option value="">{{ __('نص مباشر...') }}</option>
                                @foreach($templates as $tmpl)
                                    <option value="{{ $tmpl->id }}">{{ $tmpl->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-12 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('موضوع الرسالة') }}</label>
                            <input type="text" name="subject" id="bulk_subject_input" class="form-control form-control-solid" placeholder="{{ __('عنوان الرسالة الجماعية...') }}" required maxlength="255">
                        </div>

                        <div class="col-12 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('نص الرسالة الجماعية') }}</label>
                            <textarea name="message_body" id="bulk_body_input" class="form-control form-control-solid" rows="5" placeholder="{{ __('أدخل نص الرسالة الجماعية...') }}" required></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3">
                        <a href="{{ route('system.communication.index') }}" class="btn btn-light">{{ __('إلغاء') }}</a>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-users me-1"></i> {{ __('إرسال الرسائل للمحددين') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('footer')
<script>
$(document).ready(function() {
    function updateLivePreview() {
        var sub = $('#subject_input').val();
        var body = $('#body_input').val();
        $('#preview-subject').text(sub ? sub : '-');
        $('#preview-body').text(body ? body : '-');
    }

    $('#subject_input, #body_input').on('input', updateLivePreview);

    // عند اختيار قالب، جلب محتواه عبر معاينة القالب
    $('#template_select').on('change', function() {
        var templateId = $(this).val();
        if (!templateId) return;

        var guardianText = $('#guardian_select option:selected').text();
        var childText = $('#child_select option:selected').text();

        $.ajax({
            url: '{{ route("system.communication.preview-template") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                template_id: templateId,
                guardian_name: guardianText !== '{{ __("اختر ولي الأمر...") }}' ? guardianText : '',
                student_name: childText !== '{{ __("بدون تحديد طالب محدد") }}' ? childText : ''
            },
            success: function(res) {
                if (res.subject) {
                    $('#subject_input').val(res.subject);
                }
                if (res.body) {
                    $('#body_input').val(res.body);
                }
                updateLivePreview();
            }
        });
    });

    $('#bulk_template_select').on('change', function() {
        var templateId = $(this).val();
        if (!templateId) return;

        $.ajax({
            url: '{{ route("system.communication.preview-template") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                template_id: templateId
            },
            success: function(res) {
                if (res.subject) {
                    $('#bulk_subject_input').val(res.subject);
                }
                if (res.body) {
                    $('#bulk_body_input').val(res.body);
                }
            }
        });
    });
});
</script>
@endsection
