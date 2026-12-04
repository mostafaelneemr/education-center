@extends('system.layout')

@section('content')
@include('system.center.partials.errors')

<div class="card mb-5">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title fw-bold"><i class="fa fa-plus-circle text-primary me-2"></i> فتح حصة جديدة لتسجيل الحضور</h3>
    </div>
    <div class="card-body pt-0">
        <form method="POST" action="{{ route('system.center.sessions.store') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label required">المجموعة</label>
                <select name="study_group_id" class="form-select form-select-solid not-select2" required>
                    <option value="">— اختر المجموعة —</option>
                    @foreach ($groups as $gid => $gname)<option value="{{ $gid }}" {{ old('study_group_id') == $gid ? 'selected' : '' }}>{{ $gname }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label required">تاريخ الحصة</label>
                <input type="date" name="session_date" class="form-control form-control-solid" value="{{ old('session_date', date('Y-m-d')) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">من</label>
                <input type="time" name="start_time" class="form-control form-control-solid" value="{{ old('start_time', '16:00') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">موضوع الحصة (اختياري)</label>
                <input type="text" name="topic" class="form-control form-control-solid" value="{{ old('topic') }}" placeholder="مثال: مراجعة الفصل الأول">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100"><i class="fa fa-door-open me-1"></i> فتح الحصة</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header border-0 pt-5 gap-3">
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
            <select name="study_group_id" class="form-select form-select-solid not-select2 w-200px" onchange="this.form.submit()">
                <option value="">كل المجموعات</option>
                @foreach ($groups as $gid => $gname)<option value="{{ $gid }}" {{ (string) request('study_group_id') === (string) $gid ? 'selected' : '' }}>{{ $gname }}</option>@endforeach
            </select>
            <select name="teacher_id" class="form-select form-select-solid not-select2 w-175px" onchange="this.form.submit()">
                <option value="">كل المدرسين</option>
                @foreach ($teachers as $tid => $tname)<option value="{{ $tid }}" {{ (string) request('teacher_id') === (string) $tid ? 'selected' : '' }}>{{ $tname }}</option>@endforeach
            </select>
            <select name="status" class="form-select form-select-solid not-select2 w-150px" onchange="this.form.submit()">
                <option value="">كل الحالات</option>
                @foreach ($statuses as $sk => $sl)<option value="{{ $sk }}" {{ request('status') === $sk ? 'selected' : '' }}>{{ $sl }}</option>@endforeach
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-solid w-150px" title="من تاريخ">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-solid w-150px" title="إلى تاريخ">
            <button class="btn btn-light"><i class="fa fa-filter"></i></button>
        </form>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle gs-0 gy-4">
                <thead>
                    <tr class="text-muted fw-bold fs-7">
                        <th>التاريخ</th>
                        <th>المجموعة</th>
                        <th>المدرس / القاعة</th>
                        <th>الموضوع</th>
                        <th>الحضور / الغياب</th>
                        <th>الحالة</th>
                        <th class="text-end">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($sessions as $s)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $s->session_date->format('Y-m-d') }}</div>
                            <div class="text-muted fs-8" dir="ltr">{{ $s->time_range }}</div>
                        </td>
                        <td><a href="{{ route('system.center.groups.show', $s->study_group_id) }}" class="fw-bold text-gray-900 text-hover-primary">{{ $s->group->name_ar ?? '—' }}</a></td>
                        <td class="fs-7">{{ $s->teacher->name ?? '—' }}<div class="text-muted fs-8">{{ $s->room->name ?? '—' }}</div></td>
                        <td class="fs-7">{{ $s->topic ?: '—' }}</td>
                        <td>
                            <span class="badge badge-light-success">{{ $s->present_count }} حاضر</span>
                            <span class="badge badge-light-danger">{{ $s->absent_count }} غائب</span>
                        </td>
                        <td>
                            @php $badge = $s->status === 'completed' ? 'badge-light-success' : ($s->status === 'cancelled' ? 'badge-light-danger' : 'badge-light-warning'); @endphp
                            <span class="badge {{ $badge }}">{{ $statuses[$s->status] ?? $s->status }}</span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('system.center.sessions.show', $s->id) }}" class="btn btn-sm btn-light-primary">
                                <i class="fa fa-clipboard-check me-1"></i> كشف الحضور
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted text-center py-6">لا توجد حصص مسجلة بعد.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $sessions->links() }}
    </div>
</div>
@endsection
