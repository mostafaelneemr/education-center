@extends('system.layout')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-5 gap-3">
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
            <select name="teacher_id" class="form-select form-select-solid not-select2 w-200px" onchange="this.form.submit()">
                <option value="">كل المدرسين</option>
                @foreach ($teachers as $tid => $tname)<option value="{{ $tid }}" {{ (string) request('teacher_id') === (string) $tid ? 'selected' : '' }}>{{ $tname }}</option>@endforeach
            </select>
            <select name="status" class="form-select form-select-solid not-select2 w-175px" onchange="this.form.submit()">
                <option value="">كل الحالات</option>
                @foreach ($statuses as $sk => $sl)<option value="{{ $sk }}" {{ request('status') === $sk ? 'selected' : '' }}>{{ $sl }}</option>@endforeach
            </select>
        </form>
        <div class="card-toolbar">
            <a href="{{ route('system.center.settlements.create') }}" class="btn btn-primary">
                <i class="fa fa-calculator me-1"></i> إصدار كشف مستحقات
            </a>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle gs-0 gy-4">
                <thead>
                    <tr class="text-muted fw-bold fs-7">
                        <th>رقم الكشف</th>
                        <th>المدرس</th>
                        <th>الفترة</th>
                        <th>الحصص / الحضور</th>
                        <th>الإجمالي</th>
                        <th>الصافي</th>
                        <th>الحالة</th>
                        <th class="text-end">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($settlements as $st)
                    <tr>
                        <td><a href="{{ route('system.center.settlements.show', $st->id) }}" class="fw-bold text-primary">{{ $st->settlement_number }}</a></td>
                        <td><a href="{{ route('system.center.teachers.show', $st->teacher_id) }}" class="fw-bold text-gray-900">{{ $st->teacher->name ?? '—' }}</a></td>
                        <td class="fs-7">{{ $st->period_from->format('Y-m-d') }} ← {{ $st->period_to->format('Y-m-d') }}</td>
                        <td><span class="badge badge-light-primary">{{ $st->sessions_count }} حصة</span> <span class="badge badge-light-info">{{ $st->present_students_count }} حضور</span></td>
                        <td>{{ number_format((float) $st->gross_amount, 2) }} {{ __(center_currency()) }}</td>
                        <td class="fw-bolder text-success">{{ number_format((float) $st->net_amount, 2) }} {{ __(center_currency()) }}</td>
                        <td>
                            @php $badge = $st->status === 'paid' ? 'badge-light-success' : ($st->status === 'cancelled' ? 'badge-light-danger' : 'badge-light-warning'); @endphp
                            <span class="badge {{ $badge }}">{{ $statuses[$st->status] ?? $st->status }}</span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('system.center.settlements.show', $st->id) }}" class="btn btn-sm btn-light-primary">عرض</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-muted text-center py-6">لا توجد كشوف مستحقات بعد.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $settlements->links() }}
    </div>
</div>
@endsection
