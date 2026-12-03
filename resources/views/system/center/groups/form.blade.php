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
                <select name="branch_id" id="group_branch_id" class="form-select form-select-solid not-select2" required>
                    @foreach ($branches as $id => $name)<option value="{{ $id }}" {{ old('branch_id', $g->branch_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label required">الحالة</label>
                <select name="status" class="form-select form-select-solid not-select2">
                    @foreach ($statuses as $key => $label)<option value="{{ $key }}" {{ old('status', $g->status ?? 'active') === $key ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">الصف</label>
                <select name="grade_level_id" class="form-select form-select-solid" data-control="select2" data-placeholder="اختر الصف..." required>
                    <option value="">— اختر الصف —</option>
                    @foreach ($grades as $id => $name)<option value="{{ $id }}" {{ old('grade_level_id', $g->grade_level_id ?? null) == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label required">المادة</label>
                <select name="subject_id" class="form-select form-select-solid" data-control="select2" data-placeholder="اختر المادة..." required>
                    <option value="">— اختر المادة —</option>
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
                <select name="room_id" id="group_room_id" class="form-select form-select-solid not-select2">
                    <option value="">— لم تحدد —</option>
                    @foreach ($roomsList ?? [] as $r)
                        <option value="{{ $r->id }}" data-branch-id="{{ $r->branch_id }}" {{ old('room_id', $g->room_id ?? null) == $r->id ? 'selected' : '' }}>
                            {{ $r->name }} - {{ $r->branch->name ?? '' }} ({{ $r->capacity }})
                        </option>
                    @endforeach
                </select>
                <div class="form-text">تُعرض قاعات الفرع المختار فقط.</div>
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

@section('footer')
<script>
    (function () {
        var branchSelect = document.getElementById('group_branch_id');
        var roomSelect = document.getElementById('group_room_id');
        if (!branchSelect || !roomSelect) return;

        var allRoomOptions = Array.from(roomSelect.options).map(function (opt) {
            return { value: opt.value, text: opt.text, branchId: opt.getAttribute('data-branch-id') || '' };
        });

        function filterRoomsByBranch() {
            var branchId = String(branchSelect.value || '');
            var currentVal = String(roomSelect.value || '');
            roomSelect.innerHTML = '';

            var keptCurrent = false;
            allRoomOptions.forEach(function (item) {
                if (item.value === '' || item.branchId === branchId) {
                    var opt = document.createElement('option');
                    opt.value = item.value;
                    opt.text = item.text;
                    if (item.branchId) opt.setAttribute('data-branch-id', item.branchId);
                    if (item.value === currentVal) {
                        opt.selected = true;
                        keptCurrent = true;
                    }
                    roomSelect.appendChild(opt);
                }
            });

            if (!keptCurrent) {
                roomSelect.value = '';
            }
        }

        branchSelect.addEventListener('change', filterRoomsByBranch);
        if (window.jQuery) {
            window.jQuery(branchSelect).on('change', filterRoomsByBranch);
        }
        filterRoomsByBranch();
    })();
</script>
@endsection
