@extends('system.layout')

@section('content')
@include('system.center.partials.errors')

@php $currency = __(center_currency()); @endphp
<div class="row g-5">
    <div class="col-xl-4">
        <div class="card mb-5">
            <div class="card-body">
                <div class="fs-2 fw-bolder text-primary mb-1">{{ $settlement->settlement_number }}</div>
                <div class="mb-4">
                    <a href="{{ route('system.center.teachers.show', $settlement->teacher_id) }}" class="fw-bold text-gray-900 fs-5">{{ $settlement->teacher->name ?? '—' }}</a>
                </div>
                <table class="table table-sm mb-4">
                    <tr><td class="text-muted">الفترة</td><td>{{ $settlement->period_from->format('Y-m-d') }} ← {{ $settlement->period_to->format('Y-m-d') }}</td></tr>
                    <tr><td class="text-muted">الحصص المكتملة</td><td>{{ $settlement->sessions_count }}</td></tr>
                    <tr><td class="text-muted">إجمالي الحضور</td><td>{{ $settlement->present_students_count }}</td></tr>
                    <tr><td class="text-muted">المستحق الأساسي</td><td>{{ number_format((float) $settlement->gross_amount, 2) }} {{ $currency }}</td></tr>
                    <tr><td class="text-muted">المكافآت</td><td class="text-success">+{{ number_format((float) $settlement->bonuses, 2) }} {{ $currency }}</td></tr>
                    <tr><td class="text-muted">الخصومات</td><td class="text-danger">-{{ number_format((float) $settlement->deductions, 2) }} {{ $currency }}</td></tr>
                    <tr class="fw-bolder fs-5"><td>الصافي للصرف</td><td class="text-primary">{{ number_format((float) $settlement->net_amount, 2) }} {{ $currency }}</td></tr>
                    <tr><td class="text-muted">الحالة</td><td>
                        @php $badge = $settlement->status === 'paid' ? 'badge-light-success' : ($settlement->status === 'cancelled' ? 'badge-light-danger' : 'badge-light-warning'); @endphp
                        <span class="badge {{ $badge }}">{{ \App\Models\TeacherSettlement::STATUSES[$settlement->status] ?? $settlement->status }}</span>
                    </td></tr>
                    @if($settlement->status === 'paid')
                        <tr><td class="text-muted">تاريخ الصرف</td><td>{{ $settlement->paid_at?->format('Y-m-d') }}</td></tr>
                        <tr><td class="text-muted">طريقة الصرف</td><td>{{ $paymentMethods[$settlement->payment_method] ?? $settlement->payment_method }}</td></tr>
                        @if($settlement->reference_number)
                            <tr><td class="text-muted">المرجع</td><td>{{ $settlement->reference_number }}</td></tr>
                        @endif
                    @endif
                </table>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('system.center.settlements.receipt', $settlement->id) }}" target="_blank" class="btn btn-sm btn-dark">
                        <i class="fa fa-print me-1"></i> طباعة سند الصرف
                    </a>
                    @if($settlement->status === 'draft')
                        <form method="POST" action="{{ route('system.center.settlements.cancel', $settlement->id) }}" onsubmit="return confirm('إلغاء هذا الكشف؟')">
                            @csrf
                            <button class="btn btn-sm btn-light-danger"><i class="fa fa-times me-1"></i> إلغاء الكشف</button>
                        </form>
                    @endif
                    <a href="{{ route('system.center.settlements.index') }}" class="btn btn-sm btn-light">العودة</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card mb-5">
            <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold">تفصيل احتساب المستحقات حسب المجموعة</h3></div>
            <div class="card-body pt-0">
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle gy-3">
                        <thead>
                            <tr class="text-muted fw-bold fs-7">
                                <th>المجموعة</th>
                                <th>الاتفاق الساري</th>
                                <th>حصص مستوفية / إجمالي</th>
                                <th>إجمالي الحضور</th>
                                <th>المستحق</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($settlement->breakdown ?? [] as $line)
                                <tr>
                                    <td class="fw-bold">{{ $line['group_name'] ?? '—' }}</td>
                                    <td class="fs-8">{{ $line['agreement_summary'] ?? '—' }}</td>
                                    <td>{{ $line['qualifying_sessions'] ?? 0 }} / {{ $line['sessions_count'] ?? 0 }}</td>
                                    <td>{{ $line['present_students'] ?? 0 }}</td>
                                    <td class="fw-bolder text-primary">{{ number_format((float) ($line['amount'] ?? 0), 2) }} {{ $currency }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted text-center">لا توجد بنود تفصيلية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($settlement->status === 'draft')
        <div class="card">
            <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold text-success"><i class="fa fa-money-bill-wave text-success me-2"></i> تسجيل صرف المستحقات</h3></div>
            <div class="card-body pt-0">
                <form method="POST" action="{{ route('system.center.settlements.pay', $settlement->id) }}" class="row g-4 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label required">تاريخ الصرف</label>
                        <input type="date" name="paid_at" class="form-control form-control-solid" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required">طريقة الصرف</label>
                        <select name="payment_method" class="form-select form-select-solid not-select2" required>
                            @foreach ($paymentMethods as $pk => $pl)<option value="{{ $pk }}">{{ $pl }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">رقم المرجع (اختياري)</label>
                        <input type="text" name="reference_number" class="form-control form-control-solid" placeholder="رقم الحوالة / الإيصال">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100"><i class="fa fa-check me-1"></i> تأكيد الصرف</button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
