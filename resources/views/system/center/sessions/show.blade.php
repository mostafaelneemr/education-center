@extends('system.layout')

@section('content')
@include('system.center.partials.errors')

@php
    $presentCount = $session->attendances->whereIn('status', ['present', 'late'])->count();
    $absentCount = $session->attendances->whereIn('status', ['absent', 'excused'])->count();
    $minAtt = (int) ($agreement->min_attendance ?? 0);
@endphp

<div class="row g-5">
    <div class="col-xl-4">
        <div class="card mb-5">
            <div class="card-body">
                <div class="fs-3 fw-bolder mb-1">{{ $session->group->name_ar ?? '—' }}</div>
                <div class="text-muted mb-4">{{ $session->session_date->format('Y-m-d') }} · <span dir="ltr">{{ $session->time_range }}</span></div>
                <table class="table table-sm mb-4">
                    <tr><td class="text-muted">المدرس</td><td class="fw-semibold">{{ $session->teacher->name ?? '—' }}</td></tr>
                    <tr><td class="text-muted">القاعة</td><td>{{ $session->room->name ?? '—' }}</td></tr>
                    <tr><td class="text-muted">الموضوع</td><td>{{ $session->topic ?: '—' }}</td></tr>
                    <tr><td class="text-muted">الحالة</td><td>
                        @php $badge = $session->status === 'completed' ? 'badge-light-success' : ($session->status === 'cancelled' ? 'badge-light-danger' : 'badge-light-warning'); @endphp
                        <span class="badge {{ $badge }}">{{ \App\Models\GroupSession::STATUSES[$session->status] ?? $session->status }}</span>
                    </td></tr>
                    <tr><td class="text-muted">الحضور الفعلي</td><td>
                        <span class="badge badge-light-success">{{ $presentCount }} حاضر</span>
                        <span class="badge badge-light-danger">{{ $absentCount }} غائب</span>
                    </td></tr>
                    @if($agreement)
                        <tr><td class="text-muted">اتفاق المدرس</td><td class="fs-8">{{ $agreement->summary }}</td></tr>
                    @endif
                </table>

                @if($minAtt > 0)
                    <div class="alert {{ $presentCount >= $minAtt ? 'alert-success' : 'alert-warning' }} py-3 fs-7 mb-4">
                        الحد الأدنى لحضور اتفاق المدرس: <strong>{{ $minAtt }}</strong> طالب
                        ({{ $presentCount >= $minAtt ? 'مستوفى' : 'لم يُستوفَ بعد' }})
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2">
                    @if($session->status !== 'completed')
                        <form method="POST" action="{{ route('system.center.sessions.status', $session->id) }}">
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <button class="btn btn-sm btn-success"><i class="fa fa-check-double me-1"></i> اعتماد كمكتملة</button>
                        </form>
                    @endif
                    @if($session->status === 'scheduled')
                        <form method="POST" action="{{ route('system.center.sessions.status', $session->id) }}" onsubmit="return confirm('إلغاء هذه الحصة؟')">
                            @csrf
                            <input type="hidden" name="status" value="cancelled">
                            <button class="btn btn-sm btn-light-danger"><i class="fa fa-ban me-1"></i> إلغاء الحصة</button>
                        </form>
                    @endif
                    <a href="{{ route('system.center.sessions.index') }}" class="btn btn-sm btn-light">العودة للحصص</a>
                </div>
            </div>
        </div>

        @if($session->status !== 'cancelled')
        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h4 class="card-title fw-bold m-0"><i class="fa fa-barcode text-primary me-2"></i> تسجيل حضور سريع بالكود</h4>
            </div>
            <div class="card-body pt-2">
                <form method="POST" action="{{ route('system.center.sessions.check-in', $session->id) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="student_code" class="form-control form-control-solid" placeholder="كود الطالب STU-... أو هاتفه" required autofocus>
                    <button class="btn btn-primary"><i class="fa fa-check"></i></button>
                </form>
            </div>
        </div>
        @endif
    </div>

    <div class="col-xl-8">
        <div class="card">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title fw-bold"><i class="fa fa-clipboard-check text-primary me-2"></i> كشف حضور الطلاب ({{ $activeEnrollments->count() }})</h3>
                <div class="card-toolbar gap-2">
                    <button type="button" class="btn btn-sm btn-light-success" id="markAllPresentBtn">تحديد الكل حاضر</button>
                    <button type="button" class="btn btn-sm btn-light-danger" id="markAllAbsentBtn">تحديد الكل غائب</button>
                </div>
            </div>
            <div class="card-body pt-0">
                @if($activeEnrollments->isEmpty())
                    <div class="alert alert-warning">لا يوجد طلاب مسجلون حالياً في هذه المجموعة.</div>
                @else
                <form method="POST" action="{{ route('system.center.sessions.attendance', $session->id) }}">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-row-dashed align-middle gy-3">
                            <thead>
                                <tr class="text-muted fw-bold fs-7">
                                    <th>الطالب</th>
                                    <th>الكود</th>
                                    <th style="width: 210px;">حالة الحضور</th>
                                    <th>ملاحظة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($activeEnrollments as $enr)
                                    @php
                                        $student = $enr->student;
                                        $rec = $existingMap->get($enr->child_id);
                                        $currentStatus = $rec->status ?? 'present';
                                    @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('system.center.students.show', $enr->child_id) }}" class="fw-bold text-gray-900 text-hover-primary">
                                                {{ $student->full_name ?? '—' }}
                                            </a>
                                        </td>
                                        <td class="text-muted fs-8">{{ $student->student_code ?? '—' }}</td>
                                        <td>
                                            <select name="attendance[{{ $enr->child_id }}][status]" class="form-select form-select-sm form-select-solid not-select2 js-att-status">
                                                @foreach($attendanceStatuses as $stKey => $stLabel)
                                                    <option value="{{ $stKey }}" {{ $currentStatus === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="attendance[{{ $enr->child_id }}][notes]" class="form-control form-control-sm form-control-solid" value="{{ $rec->notes ?? '' }}" placeholder="ملاحظة...">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($session->status !== 'cancelled')
                    <div class="border-top pt-5 mt-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="d-flex flex-wrap gap-5">
                            <label class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="complete_session" value="1" {{ $session->status === 'completed' ? 'checked' : '' }}>
                                <span class="form-check-label fw-bold">اعتماد الحصة كمكتملة (تُحسب في مستحقات المدرس)</span>
                            </label>
                            <label class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="notify_absent" value="1">
                                <span class="form-check-label fw-bold text-danger">إرسال تنبيه غياب لأولياء أمور الغائبين</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> حفظ كشف الحضور</button>
                    </div>
                    @endif
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('footer')
<script>
    $('#markAllPresentBtn').on('click', function () {
        $('.js-att-status').val('present');
    });
    $('#markAllAbsentBtn').on('click', function () {
        $('.js-att-status').val('absent');
    });
</script>
@endsection
