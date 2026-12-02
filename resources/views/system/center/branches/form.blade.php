@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
<form method="POST" action="{{ isset($branch) ? route('system.center.branches.update', $branch->id) : route('system.center.branches.store') }}" class="card">
    @csrf
    @isset($branch) @method('PUT') @endisset
    <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold">{{ isset($branch) ? 'تعديل فرع' : 'إضافة فرع' }}</h3></div>
    <div class="card-body row g-5">
        <div class="col-md-6">
            <label class="form-label required">اسم الفرع</label>
            <input name="name" class="form-control form-control-solid" value="{{ old('name', $branch->name ?? '') }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">الهاتف</label>
            <input name="phone" class="form-control form-control-solid" dir="ltr" value="{{ old('phone', $branch->phone ?? '') }}">
        </div>
        <div class="col-md-12">
            <label class="form-label">العنوان</label>
            <input name="address" class="form-control form-control-solid" value="{{ old('address', $branch->address ?? '') }}">
        </div>
        <div class="col-md-12">
            <label class="form-label">ملاحظات</label>
            <textarea name="notes" rows="2" class="form-control form-control-solid">{{ old('notes', $branch->notes ?? '') }}</textarea>
        </div>
        <div class="col-md-12">
            <label class="form-check form-switch form-check-custom form-check-solid">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $branch->is_active ?? true) ? 'checked' : '' }}>
                <span class="form-check-label">الفرع مفعّل</span>
            </label>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-3">
        <a href="{{ route('system.center.branches.index') }}" class="btn btn-light">إلغاء</a>
        <button class="btn btn-primary"><i class="fa fa-save"></i> حفظ</button>
    </div>
</form>
@endsection
