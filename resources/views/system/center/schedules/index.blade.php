@extends('system.layout')

@section('content')
@include('system.center.partials.errors')

<div class="card mb-5">
    <div class="card-header border-0 pt-5 gap-3">
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
            <select name="branch_id" class="form-select form-select-solid not-select2 w-175px" onchange="this.form.submit()">
                <option value="">كل الفروع</option>
                @foreach ($branches as $id => $name)<option value="{{ $id }}" {{ (string) request('branch_id') === (string) $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
            </select>
            <select name="room_id" class="form-select form-select-solid not-select2 w-200px" onchange="this.form.submit()">
                <option value="">كل القاعات</option>
                @foreach ($rooms as $id => $name)<option value="{{ $id }}" {{ (string) request('room_id') === (string) $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
            </select>
            <select name="teacher_id" class="form-select form-select-solid not-select2 w-175px" onchange="this.form.submit()">
                <option value="">كل المدرسين</option>
                @foreach ($teachers as $id => $name)<option value="{{ $id }}" {{ (string) request('teacher_id') === (string) $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
            </select>
            @if(request()->hasAny(['branch_id', 'room_id', 'teacher_id']))
                <a href="{{ route('system.center.schedules.index') }}" class="btn btn-light btn-sm">إعادة تعيين</a>
            @endif
        </form>
        <div class="card-toolbar">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                <i class="fa fa-plus me-1"></i> إضافة موعد أسبوعي
            </button>
        </div>
    </div>
</div>

<div class="row g-5">
    @foreach ($days as $dayNum => $dayName)
        @php $daySlots = $schedulesByDay->get($dayNum, collect()); @endphp
        <div class="col-xl-4 col-md-6">
            <div class="card h-100">
                <div class="card-header border-0 pt-4 pb-2">
                    <h4 class="card-title fw-bolder text-dark m-0">
                        <i class="fa fa-calendar-day text-primary me-2"></i>{{ $dayName }}
                    </h4>
                    <span class="badge badge-light-primary">{{ $daySlots->count() }} حصة</span>
                </div>
                <div class="card-body pt-2">
                    @forelse ($daySlots as $slot)
                        <div class="border border-dashed rounded p-3 mb-3 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-bolder text-primary fs-6" dir="ltr">{{ $slot->time_range }}</div>
                                <a href="{{ route('system.center.groups.show', $slot->study_group_id) }}" class="fw-bold text-gray-900 text-hover-primary d-block">
                                    {{ $slot->group->name_ar ?? '—' }}
                                </a>
                                <div class="text-muted fs-8 mt-1">
                                    <i class="fa fa-chalkboard-teacher me-1"></i>{{ $slot->teacher->name ?? '—' }}
                                    · <i class="fa fa-door-open me-1"></i>{{ $slot->room->name ?? '—' }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('system.center.schedules.destroy', $slot->id) }}" onsubmit="return confirm('حذف هذا الموعد من الجدول؟')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-icon btn-light-danger" title="حذف"><i class="fa fa-trash"></i></button>
                            </form>
                        </div>
                    @empty
                        <div class="text-muted fs-7 py-3 text-center">لا توجد حصص مجدولة</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="modal fade" id="addScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('system.center.schedules.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">إضافة موعد أسبوعي (مع فحص التعارض تلقائياً)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body row g-4">
                <div class="col-12">
                    <label class="form-label required">المجموعة</label>
                    <select name="study_group_id" class="form-select form-select-solid not-select2" required>
                        <option value="">— اختر المجموعة —</option>
                        @foreach ($groups as $gid => $gname)<option value="{{ $gid }}" {{ old('study_group_id') == $gid ? 'selected' : '' }}>{{ $gname }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label required">اليوم</label>
                    <select name="day_of_week" class="form-select form-select-solid not-select2" required>
                        @foreach ($days as $dayNum => $dayName)<option value="{{ $dayNum }}" {{ (string) old('day_of_week') === (string) $dayNum ? 'selected' : '' }}>{{ $dayName }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label required">من الساعة</label>
                    <input type="time" name="start_time" class="form-control form-control-solid" value="{{ old('start_time', '16:00') }}" required>
                </div>
                <div class="col-6">
                    <label class="form-label required">إلى الساعة</label>
                    <input type="time" name="end_time" class="form-control form-control-solid" value="{{ old('end_time', '18:00') }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label">قاعة مخصصة (اختياري — افتراضياً قاعة المجموعة)</label>
                    <select name="room_id" class="form-select form-select-solid not-select2">
                        <option value="">— استخدام قاعة المجموعة الأساسية —</option>
                        @foreach ($rooms as $rid => $rname)<option value="{{ $rid }}" {{ old('room_id') == $rid ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">ملاحظات</label>
                    <input type="text" name="notes" class="form-control form-control-solid" value="{{ old('notes') }}" placeholder="ملاحظة اختيارية...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> حفظ الموعد</button>
            </div>
        </form>
    </div>
</div>
@endsection
