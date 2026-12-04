@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
<div class="row g-5">
    <div class="col-xl-4">
        <div class="card mb-5">
            <div class="card-body">
                <div class="fs-2 fw-bolder mb-1">{{ $group->name_ar }}</div>
                <div class="text-muted mb-5">{{ $group->code }} · {{ \App\Models\StudyGroup::STATUSES[$group->status] ?? $group->status }}</div>
                <table class="table table-sm mb-0">
                    <tr><td class="text-muted">الصف</td><td class="fw-semibold">{{ $group->gradeLevel->name_ar ?? '—' }}</td></tr>
                    <tr><td class="text-muted">المادة</td><td class="fw-semibold">{{ $group->subject->name_ar ?? '—' }}</td></tr>
                    <tr><td class="text-muted">المدرس</td><td class="fw-semibold">@if($group->teacher)<a href="{{ route('system.center.teachers.show', $group->teacher->id) }}">{{ $group->teacher->name }}</a>@else — @endif</td></tr>
                    <tr><td class="text-muted">اتفاق المدرس</td><td class="fs-7">{{ $agreement ? $agreement->summary : '—' }}</td></tr>
                    <tr><td class="text-muted">الفرع / القاعة</td><td>{{ $group->branch->name ?? '—' }} / {{ $group->room->name ?? '—' }}</td></tr>
                    <tr><td class="text-muted">الطلاب</td><td><span class="badge badge-light-primary">{{ $active->count() }} / {{ $group->max_capacity }}</span></td></tr>
                    <tr><td class="text-muted">حصص الشهر</td><td>{{ $group->sessions_per_month }}</td></tr>
                    <tr><td class="text-muted">الأسعار</td><td class="fs-7">
                        @if($group->monthly_price !== null)<div>شهر: {{ number_format($group->monthly_price, 2) }}</div>@endif
                        @if($group->half_month_price !== null)<div>نصف شهر: {{ number_format($group->half_month_price, 2) }}</div>@endif
                        @if($group->session_price !== null)<div>حصة: {{ number_format($group->session_price, 2) }}</div>@endif
                    </td></tr>
                </table>
                <div class="d-flex flex-wrap gap-2 mt-5">
                    <a href="{{ route('system.center.groups.edit', $group->id) }}" class="btn btn-light btn-sm"><i class="fa fa-edit"></i> تعديل المجموعة</a>
                    <form method="POST" action="{{ route('system.center.sessions.store') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="study_group_id" value="{{ $group->id }}">
                        <input type="hidden" name="session_date" value="{{ date('Y-m-d') }}">
                        <button class="btn btn-light-success btn-sm"><i class="fa fa-clipboard-check"></i> فتح حصة اليوم</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-header border-0 pt-5"><h4 class="card-title fw-bold m-0"><i class="fa fa-calendar-alt text-primary me-2"></i> مواعيد المجموعة</h4></div>
            <div class="card-body pt-2">
                @forelse ($schedules ?? [] as $slot)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div>
                            <div class="fw-bold">{{ $slot->day_name }} · <span dir="ltr">{{ $slot->time_range }}</span></div>
                            <div class="text-muted fs-8">{{ $slot->room->name ?? '—' }}</div>
                        </div>
                        <form method="POST" action="{{ route('system.center.schedules.destroy', $slot->id) }}" onsubmit="return confirm('حذف هذا الموعد؟')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-xs btn-icon btn-light-danger"><i class="fa fa-trash"></i></button>
                        </form>
                    </div>
                @empty
                    <div class="text-muted fs-7 mb-3">لم تُضف مواعيد أسبوعية بعد.</div>
                @endforelse

                <form method="POST" action="{{ route('system.center.schedules.store') }}" class="mt-4 row g-2">
                    @csrf
                    <input type="hidden" name="study_group_id" value="{{ $group->id }}">
                    <input type="hidden" name="back" value="{{ route('system.center.groups.show', $group->id) }}">
                    <div class="col-12">
                        <select name="day_of_week" class="form-select form-select-sm form-select-solid not-select2" required>
                            @foreach ($days ?? [] as $dn => $dl)<option value="{{ $dn }}">{{ $dl }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6"><input type="time" name="start_time" class="form-control form-control-sm form-control-solid" value="16:00" required></div>
                    <div class="col-6"><input type="time" name="end_time" class="form-control form-control-sm form-control-solid" value="18:00" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-light-primary w-100"><i class="fa fa-plus"></i> إضافة موعد</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card mb-5">
            <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold"><i class="fa fa-user-plus text-primary me-2"></i> تسجيل طالب</h3></div>
            <div class="card-body pt-0">
                @if ($group->status !== 'active')
                    <div class="text-muted">المجموعة غير نشطة.</div>
                @elseif ($active->count() >= $group->max_capacity)
                    <div class="alert alert-warning mb-0">المجموعة مكتملة. زوّد السعة من تعديل المجموعة أو سجّل الطالب في مجموعة أخرى.</div>
                @else
                    <form method="POST" action="{{ route('system.center.groups.enroll', $group->id) }}" class="row g-3 align-items-end">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label">الطالب <span class="text-muted fs-8">(طلاب نفس الصف)</span></label>
                            <select name="child_id" class="form-select form-select-solid" data-control="select2" required>
                                <option value=""></option>
                                @foreach ($candidates as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">طريقة الدفع</label>
                            <select name="billing_type" class="form-select form-select-solid">
                                @foreach ($billingTypes as $key => $label)
                                    @if ($group->priceFor($key) !== null)<option value="{{ $key }}">{{ $label }} ({{ number_format($group->priceFor($key)) }})</option>@endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3"><button class="btn btn-primary w-100"><i class="fa fa-plus"></i> تسجيل</button></div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold"><i class="fa fa-users text-primary me-2"></i> الطلاب المسجلون ({{ $active->count() }})</h3></div>
            <div class="card-body pt-0">
                <table class="table table-row-dashed align-middle gy-3">
                    <thead><tr class="text-muted fw-bold fs-7"><th>الطالب</th><th>طريقة الدفع</th><th>من</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($active as $e)
                        <tr>
                            <td><a class="fw-bold" href="{{ route('system.center.students.show', $e->child_id) }}">{{ $e->student->full_name ?? '—' }}</a></td>
                            <td>{{ $billingTypes[$e->billing_type] ?? $e->billing_type }}</td>
                            <td>{{ $e->start_date->format('Y-m-d') }}</td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    @if ($otherGroups->isNotEmpty())
                                    <form method="POST" action="{{ route('system.center.enrollments.transfer', $e->id) }}" class="d-flex gap-1">
                                        @csrf
                                        <select name="target_group_id" class="form-select form-select-sm form-select-solid not-select2 w-150px" required>
                                            <option value="">نقل إلى…</option>
                                            @foreach ($otherGroups as $gid => $gname)<option value="{{ $gid }}">{{ $gname }}</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm btn-light-primary" title="نقل"><i class="fa fa-exchange-alt"></i></button>
                                    </form>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-light-danger js-open-withdraw"
                                            title="انسحاب"
                                            data-action="{{ route('system.center.enrollments.withdraw', $e->id) }}"
                                            data-student="{{ $e->student->full_name ?? 'الطالب' }}"
                                            data-bs-toggle="modal" data-bs-target="#withdrawModal">
                                        <i class="fa fa-user-minus"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">لا يوجد طلاب مسجلون بعد.</td></tr>
                    @endforelse
                    </tbody>
                </table>

                @if ($past->isNotEmpty())
                    <div class="fw-bold text-muted mt-6 mb-2">طلاب سابقون</div>
                    <table class="table table-sm align-middle">
                        @foreach ($past as $e)
                            <tr>
                                <td><a href="{{ route('system.center.students.show', $e->child_id) }}">{{ $e->student->full_name ?? '—' }}</a></td>
                                <td class="text-muted fs-7">{{ \App\Models\GroupEnrollment::STATUSES[$e->status] ?? $e->status }} {{ $e->end_date ? 'في ' . $e->end_date->format('Y-m-d') : '' }}</td>
                                <td class="text-muted fs-7">{{ $e->end_reason }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>
        </div>

        @include('system.center.partials.history', ['history' => $history])
    </div>
</div>

<div class="modal fade" id="withdrawModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="withdraw-modal-form" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">تسجيل انسحاب طالب</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-4">سيتم تسجيل انسحاب <strong id="withdraw-student-name"></strong> من المجموعة.</p>
                <label class="form-label">سبب الانسحاب (اختياري)</label>
                <input type="text" name="reason" id="withdraw-reason-input" class="form-control form-control-solid" maxlength="255" placeholder="مثال: تعارض مواعيد / سفر / ظروف خاصة...">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" class="btn btn-danger"><i class="fa fa-user-minus me-1"></i> تأكيد الانسحاب</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('footer')
<script>
    $(document).on('click', '.js-open-withdraw', function () {
        $('#withdraw-modal-form').attr('action', $(this).data('action'));
        $('#withdraw-student-name').text($(this).data('student'));
        $('#withdraw-reason-input').val('');
    });
</script>
@endsection
