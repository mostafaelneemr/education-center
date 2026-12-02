@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
<form method="POST" action="{{ isset($teacher) ? route('system.center.teachers.update', $teacher->id) : route('system.center.teachers.store') }}">
    @csrf
    @isset($teacher) @method('PUT') @endisset
    <div class="card mb-5">
        <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold">{{ isset($teacher) ? 'تعديل بيانات المدرس' : 'بيانات المدرس' }}</h3></div>
        <div class="card-body row g-5">
            <div class="col-md-6">
                <label class="form-label required">الاسم</label>
                <input name="name" class="form-control form-control-solid" placeholder="مثال: أ. أحمد محمود" value="{{ old('name', $teacher->name ?? '') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">التخصص / المواد</label>
                <input name="specialization" class="form-control form-control-solid" placeholder="مثال: فيزياء ثانوي" value="{{ old('specialization', $teacher->specialization ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label required">الهاتف</label>
                <input name="phone" dir="ltr" class="form-control form-control-solid" placeholder="{{ center_profile('phone_placeholder') }}" value="{{ old('phone', $teacher->phone ?? '') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">هاتف إضافي</label>
                <input name="phone_secondary" dir="ltr" class="form-control form-control-solid" value="{{ old('phone_secondary', $teacher->phone_secondary ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">البريد الإلكتروني</label>
                <input name="email" type="email" dir="ltr" class="form-control form-control-solid" value="{{ old('email', $teacher->email ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ center_profile('id_label') }}</label>
                <input name="national_id" dir="ltr" class="form-control form-control-solid" value="{{ old('national_id', $teacher->national_id ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label required">الحالة</label>
                <select name="status" class="form-select form-select-solid">
                    <option value="active" {{ old('status', $teacher->status ?? 'active') === 'active' ? 'selected' : '' }}>نشط</option>
                    <option value="inactive" {{ old('status', $teacher->status ?? '') === 'inactive' ? 'selected' : '' }}>غير نشط</option>
                </select>
            </div>
            <div class="col-md-12">
                <label class="form-label">ملاحظات</label>
                <textarea name="notes" rows="2" class="form-control form-control-solid">{{ old('notes', $teacher->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>

    @unless(isset($teacher))
        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title align-items-start flex-column">
                    <span class="fw-bold">اتفاق المحاسبة الافتراضي</span>
                    <span class="text-muted fs-7 mt-1">اختياري. يمكن إضافته أو تغييره لاحقاً من بروفايل المدرس، أو تحديد اتفاق خاص لكل مجموعة.</span>
                </h3>
            </div>
            <div class="card-body row g-5">
                @include('system.center.teachers._agreement_fields', ['prefix' => 'agreement_', 'required' => false])
            </div>
        </div>
    @endunless

    <div class="d-flex justify-content-end gap-3">
        <a href="{{ isset($teacher) ? route('system.center.teachers.show', $teacher->id) : route('system.center.teachers.index') }}" class="btn btn-light">إلغاء</a>
        <button class="btn btn-primary"><i class="fa fa-save"></i> حفظ</button>
    </div>
</form>
@endsection
