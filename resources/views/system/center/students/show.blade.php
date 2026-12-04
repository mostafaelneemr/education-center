@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
@php $active = $student->groupEnrollments->where('status', 'active'); $past = $student->groupEnrollments->where('status', '!=', 'active'); @endphp
<div class="row g-5">
    <div class="col-xl-4">
        <div class="card mb-5">
            <div class="card-body">
                <div class="fs-2 fw-bolder">{{ $student->full_name }}</div>
                <div class="text-muted mb-5">{{ $student->student_code }} · {{ $student->gradeLevel->name_ar ?? 'بدون صف' }}</div>
                @if($student->student_phone)<div class="mb-2"><i class="fa fa-phone text-muted me-2"></i> <span dir="ltr">{{ $student->student_phone }}</span></div>@endif
                @if($student->school_name)<div class="mb-2"><i class="fa fa-school text-muted me-2"></i> {{ $student->school_name }}</div>@endif
                @if($student->branch)<div class="mb-2"><i class="fa fa-building text-muted me-2"></i> {{ $student->branch->name }}</div>@endif
                @foreach ($student->guardians as $guardian)
                    <div class="mb-2">
                        <i class="fa fa-user-friends text-muted me-2"></i>
                        <a href="{{ route('system.guardian.show', $guardian->id) }}" class="fw-bold text-gray-800 text-hover-primary">{{ $guardian->full_name }}</a>
                        · <span dir="ltr">{{ $guardian->phone_primary }}</span>
                    </div>
                @endforeach
                @if($student->notes)<div class="text-gray-700 mt-4">{{ $student->notes }}</div>@endif
                <div class="d-flex flex-wrap gap-2 mt-5">
                    <a href="{{ route('system.center.students.edit', $student->id) }}" class="btn btn-light btn-sm"><i class="fa fa-edit"></i> تعديل البيانات</a>
                    <a href="{{ route('system.invoice.create', ['child_id' => $student->id]) }}" class="btn btn-light-primary btn-sm"><i class="fa fa-file-invoice-dollar"></i> إصدار فاتورة</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card mb-5">
            <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold"><i class="fa fa-layer-group text-primary me-2"></i> المجموعات ({{ $active->count() }})</h3></div>
            <div class="card-body pt-0">
                <table class="table table-row-dashed align-middle gy-3">
                    <thead><tr class="text-muted fw-bold fs-7"><th>المجموعة</th><th>المادة</th><th>المدرس</th><th>طريقة الدفع</th><th>من</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($active as $e)
                        <tr>
                            <td><a class="fw-bold" href="{{ route('system.center.groups.show', $e->study_group_id) }}">{{ $e->group->name_ar }}</a></td>
                            <td>{{ $e->group->subject->name_ar ?? '—' }}</td>
                            <td>{{ $e->group->teacher->name ?? '—' }}</td>
                            <td>{{ $billingTypes[$e->billing_type] ?? $e->billing_type }}</td>
                            <td>{{ $e->start_date->format('Y-m-d') }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-light-danger js-open-student-withdraw"
                                        title="انسحاب"
                                        data-action="{{ route('system.center.enrollments.withdraw', $e->id) }}"
                                        data-group="{{ $e->group->name_ar }}"
                                        data-bs-toggle="modal" data-bs-target="#studentWithdrawModal">
                                    <i class="fa fa-user-minus"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">غير مسجل في أي مجموعة حالياً.</td></tr>
                    @endforelse
                    </tbody>
                </table>

                @if ($availableGroups->isNotEmpty())
                    <div class="border border-dashed rounded p-4 mt-4">
                        <div class="fw-bold mb-3">تسجيل في مجموعة جديدة</div>
                        <form method="POST" id="student-enroll-form" class="row g-3 align-items-end">
                            @csrf
                            <input type="hidden" name="child_id" value="{{ $student->id }}">
                            <input type="hidden" name="back" value="{{ route('system.center.students.show', $student->id) }}">
                            <div class="col-md-6">
                                <label class="form-label">المجموعة</label>
                                <select id="enroll-group" class="form-select form-select-solid" data-control="select2" required>
                                    <option value=""></option>
                                    @foreach ($availableGroups as $gid => $label)<option value="{{ $gid }}">{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">طريقة الدفع</label>
                                <select name="billing_type" class="form-select form-select-solid">
                                    @foreach ($billingTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3"><button class="btn btn-primary w-100"><i class="fa fa-plus"></i> تسجيل</button></div>
                        </form>
                    </div>
                @endif

                @if ($past->isNotEmpty())
                    <div class="fw-bold text-muted mt-6 mb-2">مجموعات سابقة</div>
                    <table class="table table-sm align-middle">
                        @foreach ($past as $e)
                            <tr>
                                <td><a href="{{ route('system.center.groups.show', $e->study_group_id) }}">{{ $e->group->name_ar }}</a></td>
                                <td class="text-muted fs-7">{{ $statuses[$e->status] ?? $e->status }} · {{ $e->start_date->format('Y-m-d') }} إلى {{ $e->end_date ? $e->end_date->format('Y-m-d') : '—' }}</td>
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

<div class="modal fade" id="studentWithdrawModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="student-withdraw-form" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">تسجيل انسحاب من المجموعة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-4">سيتم تسجيل انسحاب الطالب من مجموعة <strong id="student-withdraw-group"></strong>.</p>
                <label class="form-label">سبب الانسحاب (اختياري)</label>
                <input type="text" name="reason" id="student-withdraw-reason" class="form-control form-control-solid" maxlength="255" placeholder="مثال: تعارض مواعيد / سفر / ظروف خاصة...">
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
    $(document).on('click', '.js-open-student-withdraw', function () {
        $('#student-withdraw-form').attr('action', $(this).data('action'));
        $('#student-withdraw-group').text($(this).data('group'));
        $('#student-withdraw-reason').val('');
    });

    // المسار يتغير حسب المجموعة المختارة
    (function () {
        var form = document.getElementById('student-enroll-form');
        if (!form) return;
        var base = @json(route('system.center.groups.enroll', ['group' => '__ID__']));
        form.addEventListener('submit', function (e) {
            var gid = $('#enroll-group').val();
            if (!gid) { e.preventDefault(); return; }
            form.action = base.replace('__ID__', gid);
        });
    })();
</script>
@endsection
