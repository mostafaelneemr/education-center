@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
@php $g = $group ?? null; @endphp
<form method="POST" action="{{ $g ? route('system.center.groups.update', $g->id) : route('system.center.groups.store') }}">
    @csrf
    @if($g) @method('PUT') @endif
    <div class="card mb-5">
        <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold">{{ $g ? 'تعديل المجموعة' : 'مجموعة جديدة' }}</h3></div>
        <div class="card-body row g-5">
            <div class="col-md-6">
                <label class="form-label required">اسم المجموعة</label>
                <input name="name_ar" class="form-control form-control-solid" placeholder="مثال: فيزياء 3 ثانوي - مجموعة السبت" value="{{ old('name_ar', $g->name_ar ?? '') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label required">الفرع</label>
                <select name="branch_id" class="form-select form-select-solid">
                    @foreach ($branches as $id => $name)<option value="{{ $id }}" {{ old('branch_id', $g->branch_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label required">الحالة</label>
                <select name="status" class="form-select form-select-solid">
                    @foreach ($statuses as $key => $label)<option value="{{ $key }}" {{ old('status', $g->status ?? 'active') === $key ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">الصف</label>
                <select name="grade_level_id" class="form-select form-select-solid" data-control="select2">
                    @foreach ($grades as $id => $name)<option value="{{ $id }}" {{ old('grade_level_id', $g->grade_level_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">المادة</label>
                <select name="subject_id" class="form-select form-select-solid" data-control="select2">
                    @foreach ($subjects as $id => $name)<option value="{{ $id }}" {{ old('subject_id', $g->subject_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">المدرس</label>
                <select name="teacher_id" class="form-select form-select-solid" data-control="select2">
                    <option value="">— لم يحدد —</option>
                    @foreach ($teachers as $id => $name)<option value="{{ $id }}" {{ old('teacher_id', $g->teacher_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">القاعة الأساسية</label>
                <select name="room_id" class="form-select form-select-solid">
                    <option value="">— لم تحدد —</option>
                    @foreach ($rooms as $id => $name)<option value="{{ $id }}" {{ old('room_id', $g->room_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
                <div class="form-text">القاعة يمكن تغييرها لكل حصة لاحقاً من الجدول.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label required">السعة (عدد الطلاب)</label>
                <input type="number" min="1" name="max_capacity" class="form-control form-control-solid" value="{{ old('max_capacity', $g->max_capacity ?? 20) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label required">عدد الحصص في الشهر</label>
                <input type="number" min="1" max="31" name="sessions_per_month" class="form-control form-control-solid" value="{{ old('sessions_per_month', $g->sessions_per_month ?? 4) }}">
            </div>
        </div>
    </div>

    <div class="card mb-5">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title align-items-start flex-column">
                <span class="fw-bold">أسعار الطالب ({{ __(center_currency()) }})</span>
                <span class="text-muted fs-7 mt-1">املأ الطرق التي يقبلها السنتر لهذه المجموعة فقط، واترك الباقي فارغاً.</span>
            </h3>
        </div>
        <div class="card-body row g-5">
            <div class="col-md-4">
                <label class="form-label">سعر الشهر</label>
                <input type="number" step="0.01" min="0" name="monthly_price" class="form-control form-control-solid" value="{{ old('monthly_price', $g->monthly_price ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">سعر نصف الشهر</label>
                <input type="number" step="0.01" min="0" name="half_month_price" class="form-control form-control-solid" value="{{ old('half_month_price', $g->half_month_price ?? '') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">سعر الحصة الواحدة</label>
                <input type="number" step="0.01" min="0" name="session_price" class="form-control form-control-solid" value="{{ old('session_price', $g->session_price ?? '') }}">
            </div>
            <div class="col-md-12">
                <label class="form-label">ملاحظات</label>
                <textarea name="notes" rows="2" class="form-control form-control-solid">{{ old('notes', $g->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-3">
        <a href="{{ $g ? route('system.center.groups.show', $g->id) : route('system.center.groups.index') }}" class="btn btn-light">إلغاء</a>
        <button class="btn btn-primary"><i class="fa fa-save"></i> حفظ</button>
    </div>
</form>
@endsection
