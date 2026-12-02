@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
<form method="POST" action="{{ isset($room) ? route('system.center.rooms.update', $room->id) : route('system.center.rooms.store') }}" class="card">
    @csrf
    @isset($room) @method('PUT') @endisset
    <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold">{{ isset($room) ? 'تعديل قاعة' : 'إضافة قاعة' }}</h3></div>
    <div class="card-body row g-5">
        <div class="col-md-4">
            <label class="form-label required">الفرع</label>
            <select name="branch_id" class="form-select form-select-solid" required>
                @foreach ($branches as $id => $name)
                    <option value="{{ $id }}" {{ old('branch_id', $room->branch_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label required">اسم القاعة</label>
            <input name="name" class="form-control form-control-solid" placeholder="مثال: قاعة 1" value="{{ old('name', $room->name ?? '') }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label required">السعة (عدد الطلاب)</label>
            <input type="number" min="1" name="capacity" class="form-control form-control-solid" value="{{ old('capacity', $room->capacity ?? 20) }}" required>
        </div>
        <div class="col-md-12">
            <label class="form-label">ملاحظات</label>
            <textarea name="notes" rows="2" class="form-control form-control-solid" placeholder="مثال: فيها بروجكتور">{{ old('notes', $room->notes ?? '') }}</textarea>
        </div>
        <div class="col-md-12">
            <label class="form-check form-switch form-check-custom form-check-solid">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $room->is_active ?? true) ? 'checked' : '' }}>
                <span class="form-check-label">القاعة متاحة</span>
            </label>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-3">
        <a href="{{ route('system.center.rooms.index') }}" class="btn btn-light">إلغاء</a>
        <button class="btn btn-primary"><i class="fa fa-save"></i> حفظ</button>
    </div>
</form>
@endsection
