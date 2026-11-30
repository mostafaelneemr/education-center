{{--
    شاشة إنشاء وتعديل قالب رسائل (Create / Edit Communication Template)
    - إعداد قوالب الرسائل ثنائية اللغة (عربي / إنجليزي).
    - دليل المتغيرات المعتمدة (Approved Placeholders) مع إمكانية النقر للإدراج السريع.
    - حظر تام لأي أكواد برمجية أو Blade لضمان الأمان والخصوصية.
--}}
@extends('system.layout')

@section('content')

@php
    $isEdit = isset($result);
    $template = $isEdit ? $result : null;
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-5 mb-xl-10">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title fw-bold fs-3">
                    {{ $isEdit ? __('تعديل قالب الرسائل:') . ' ' . $template->name : __('إضافة قالب رسائل جديد') }}
                </h3>
            </div>

            <form action="{{ $isEdit ? route('system.communication-template.update', $template->id) : route('system.communication-template.store') }}" method="POST" class="form">
                @csrf
                @if($isEdit)
                    @method('PATCH')
                @endif

                <div class="card-body border-top p-9">
                    <div class="row mb-5">
                        <div class="col-md-6 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('اسم القالب') }}</label>
                            <input type="text" name="name" class="form-control form-control-solid" value="{{ old('name', $template->name ?? '') }}" placeholder="{{ __('مثال: إشعار غياب طالب') }}" required>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('الكود التعريفي المميز (Code)') }}</label>
                            <input type="text" name="code" class="form-control form-control-solid" value="{{ old('code', $template->code ?? '') }}" placeholder="{{ __('مثال: attendance_absence') }}" required>
                            <span class="text-muted fs-8">{{ __('كود برمجى فريد يُستخدم في الربط التلقائي مع أحداث النظام.') }}</span>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-md-4 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('التصنيف') }}</label>
                            <select name="category" class="form-select form-select-solid" required>
                                @foreach([
                                    'general' => __('عام'),
                                    'attendance' => __('حضور وغياب'),
                                    'subscription' => __('اشتراكات وباقات'),
                                    'invoice' => __('فواتير وماليات'),
                                    'emergency' => __('طوارئ وتنبيهات'),
                                    'announcement' => __('إعلانات وفعاليات'),
                                ] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('category', $template->category ?? '') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('القناة المستهدفة') }}</label>
                            <select name="channel" class="form-select form-select-solid" required>
                                @foreach([
                                    'in_app' => __('إشعار داخلي (In-App)'),
                                    'email' => __('بريد إلكتروني (Email)'),
                                    'sms' => __('رسالة نصية (SMS)'),
                                    'whatsapp' => __('واتساب (WhatsApp)'),
                                ] as $val => $lbl)
                                    <option value="{{ $val }}" {{ old('channel', $template->channel ?? '') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('لغة القالب') }}</label>
                            <select name="language" class="form-select form-select-solid" required>
                                <option value="ar" {{ old('language', $template->language ?? 'ar') === 'ar' ? 'selected' : '' }}>العربية</option>
                                <option value="en" {{ old('language', $template->language ?? '') === 'en' ? 'selected' : '' }}>English</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-12 mb-4">
                            <label class="fw-bold fs-6 mb-2">{{ __('عنوان / موضوع الرسالة (اختياري للرسائل النصية)') }}</label>
                            <input type="text" name="subject" id="template_subject" class="form-control form-control-solid" value="{{ old('subject', $template->subject ?? '') }}" placeholder="{{ __('مثال: تنبيه بشأن غياب الطالب {student_name}') }}">
                        </div>

                        <div class="col-12 mb-4">
                            <label class="required fw-bold fs-6 mb-2">{{ __('نص القالب') }}</label>
                            <textarea name="body" id="template_body" class="form-control form-control-solid" rows="6" placeholder="{{ __('اكتب نص الرسالة واستعن بالمتغيرات المعتمدة مثل {student_name}...') }}" required>{{ old('body', $template->body ?? '') }}</textarea>
                            <span class="text-muted fs-8">{{ __('الأمان: يتم تطهير المتغيرات ولا يُسمح بتنفيذ أي كود برمجي داخل القوالب.') }}</span>
                        </div>
                    </div>

                    <div class="row mb-5">
                        <div class="col-md-6 mb-4">
                            <label class="fw-bold fs-6 mb-2">{{ __('حالة القالب') }}</label>
                            <select name="is_active" class="form-select form-select-solid">
                                <option value="1" {{ old('is_active', $template->is_active ?? 1) == 1 ? 'selected' : '' }}>{{ __('نشط ومتاح للاستخدام') }}</option>
                                <option value="0" {{ old('is_active', $template->is_active ?? 1) == 0 ? 'selected' : '' }}>{{ __('معطل مؤقتاً') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3">
                        <a href="{{ route('system.communication-template.index') }}" class="btn btn-light">{{ __('إلغاء') }}</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save me-1"></i> {{ $isEdit ? __('حفظ التعديلات') : __('إنشاء القالب') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- دليل المتغيرات المعتمدة -->
    <div class="col-lg-4">
        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title fw-bold fs-4">
                    <i class="fa fa-tags text-primary me-2"></i> {{ __('المتغيرات المعتمدة') }}
                </h3>
            </div>
            <div class="card-body border-top p-6">
                <p class="text-muted fs-7 mb-4">
                    {{ __('يمكنك النقر على أي متغير أدناه لنسخه وإدراجه في موضع مؤشر الماوس داخل نص القالب:') }}
                </p>

                <div class="d-flex flex-column gap-2">
                    @foreach($placeholders as $token => $desc)
                        <div class="p-3 bg-light rounded d-flex justify-content-between align-items-center placeholder-tag cursor-pointer border border-transparent hover-border-primary"
                             data-token="{{ $token }}"
                             title="{{ __('انقر للإدراج في نص الرسالة') }}">
                            <div>
                                <code class="text-primary fw-bold fs-7">{{ $token }}</code>
                                <div class="text-muted fs-8 mt-1">{{ $desc }}</div>
                            </div>
                            <i class="fa fa-plus-circle text-primary fs-5"></i>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('footer')
<script>
$(document).ready(function() {
    $('.placeholder-tag').on('click', function() {
        var token = $(this).data('token');
        var textarea = document.getElementById('template_body');
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;
        var text = textarea.value;

        textarea.value = text.substring(0, start) + token + text.substring(end);
        textarea.selectionStart = textarea.selectionEnd = start + token.length;
        textarea.focus();
    });
});
</script>
@endsection
