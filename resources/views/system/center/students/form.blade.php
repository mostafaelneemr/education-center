@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
@php $s = $student ?? null; @endphp
<form method="POST" action="{{ $s ? route('system.center.students.update', $s->id) : route('system.center.students.store') }}">
    @csrf
    @if($s) @method('PUT') @endif
    <div class="card mb-5">
        <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold">{{ $s ? 'تعديل بيانات الطالب' : 'بيانات الطالب' }}</h3></div>
        <div class="card-body row g-5">
            <div class="col-md-4">
                <label class="form-label required">الاسم</label>
                <input name="first_name_ar" class="form-control form-control-solid" value="{{ old('first_name_ar', $s->first_name_ar ?? '') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label required">اسم الأب / العائلة</label>
                <input name="last_name_ar" class="form-control form-control-solid" value="{{ old('last_name_ar', $s->last_name_ar ?? '') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label required">النوع</label>
                <select name="gender" class="form-select form-select-solid">
                    <option value="male" {{ old('gender', $s->gender ?? '') === 'male' ? 'selected' : '' }}>ذكر</option>
                    <option value="female" {{ old('gender', $s->gender ?? '') === 'female' ? 'selected' : '' }}>أنثى</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">الصف</label>
                <select name="grade_level_id" class="form-select form-select-solid" data-control="select2" data-placeholder="اختر الصف..." required>
                    <option value="">— اختر الصف —</option>
                    @foreach ($grades as $id => $name)<option value="{{ $id }}" {{ old('grade_level_id', $s->grade_level_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">هاتف الطالب</label>
                <input name="student_phone" dir="ltr" class="form-control form-control-solid" placeholder="{{ center_profile('phone_placeholder') }}" value="{{ old('student_phone', $s->student_phone ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">الفرع</label>
                <select name="branch_id" class="form-select form-select-solid">
                    @foreach ($branches as $id => $name)<option value="{{ $id }}" {{ old('branch_id', $s->branch_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">المدرسة</label>
                <input name="school_name" class="form-control form-control-solid" value="{{ old('school_name', $s->school_name ?? '') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">تاريخ الميلاد</label>
                <input type="date" name="dob" class="form-control form-control-solid" value="{{ old('dob', optional($s->dob ?? null)->format('Y-m-d')) }}">
            </div>
            <div class="col-md-12">
                <label class="form-label">ملاحظات</label>
                <textarea name="notes" rows="2" class="form-control form-control-solid">{{ old('notes', $s->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>

    @unless($s)
        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title align-items-start flex-column">
                    <span class="fw-bold">ولي الأمر</span>
                    <span class="text-muted fs-7 mt-1">لو الرقم مسجل لولي أمر طالب آخر (أخوات) سيتم ربطهم بنفس ولي الأمر.</span>
                </h3>
            </div>
            <div class="card-body row g-5">
                <div class="col-md-4">
                    <label class="form-label">اسم ولي الأمر</label>
                    <input name="guardian_name" class="form-control form-control-solid" value="{{ old('guardian_name') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">هاتف ولي الأمر</label>
                    <input name="guardian_phone" dir="ltr" class="form-control form-control-solid" placeholder="{{ center_profile('phone_placeholder') }}" value="{{ old('guardian_phone') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">صلة القرابة</label>
                    <select name="guardian_relationship" class="form-select form-select-solid">
                        @foreach (['father' => 'الأب', 'mother' => 'الأم', 'brother' => 'الأخ', 'sister' => 'الأخت', 'uncle' => 'العم / الخال', 'other' => 'أخرى'] as $k => $v)
                            <option value="{{ $k }}" {{ old('guardian_relationship') === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    @endunless

    <div class="d-flex justify-content-end gap-3">
        <a href="{{ $s ? route('system.center.students.show', $s->id) : route('system.center.students.index') }}" class="btn btn-light">إلغاء</a>
        <button class="btn btn-primary"><i class="fa fa-save"></i> حفظ</button>
    </div>
</form>
@endsection
