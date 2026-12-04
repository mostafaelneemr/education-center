@extends('system.layout')

@section('content')
@include('system.center.partials.errors')
<div class="row g-5">
    <div class="col-xl-4">
        <div class="card mb-5">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-5">
                    <div>
                        <div class="fs-2 fw-bolder">{{ $teacher->name }}</div>
                        <div class="text-muted">{{ $teacher->specialization ?: 'بدون تخصص محدد' }}</div>
                    </div>
                    {!! $teacher->status === 'active' ? '<span class="badge badge-light-success">نشط</span>' : '<span class="badge badge-light-secondary">غير نشط</span>' !!}
                </div>
                <div class="mb-2"><i class="fa fa-phone text-muted me-2"></i> <span dir="ltr">{{ $teacher->phone }}</span>@if($teacher->phone_secondary) · <span dir="ltr">{{ $teacher->phone_secondary }}</span>@endif</div>
                @if($teacher->email)<div class="mb-2"><i class="fa fa-envelope text-muted me-2"></i> {{ $teacher->email }}</div>@endif
                @if($teacher->national_id)<div class="mb-2"><i class="fa fa-id-card text-muted me-2"></i> {{ $teacher->national_id }}</div>@endif
                @if($teacher->notes)<div class="text-gray-700 mt-4">{{ $teacher->notes }}</div>@endif
                <div class="d-flex flex-wrap gap-2 mt-5">
                    <a href="{{ route('system.center.teachers.edit', $teacher->id) }}" class="btn btn-light btn-sm"><i class="fa fa-edit"></i> تعديل البيانات</a>
                    <a href="{{ route('system.center.settlements.create', ['teacher_id' => $teacher->id]) }}" class="btn btn-light-primary btn-sm"><i class="fa fa-calculator"></i> إصدار كشف مستحقات</a>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <div class="text-muted fs-7 mb-1">الاتفاق الافتراضي الساري</div>
                <div class="fs-4 fw-bold">{{ $currentAgreement ? $currentAgreement->summary : 'لا يوجد اتفاق' }}</div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card mb-5">
            <div class="card-header border-0 pt-5"><h3 class="card-title fw-bold"><i class="fa fa-layer-group text-primary me-2"></i> المجموعات</h3></div>
            <div class="card-body pt-0">
                <table class="table table-row-dashed align-middle gy-3">
                    <thead><tr class="text-muted fw-bold fs-7"><th>المجموعة</th><th>الصف / المادة</th><th>الفرع / القاعة</th><th>الطلاب</th><th>اتفاقها</th></tr></thead>
                    <tbody>
                    @forelse ($teacher->groups as $group)
                        @php $ga = $teacher->agreementFor($group->id); @endphp
                        <tr>
                            <td><a class="fw-bold" href="{{ route('system.center.groups.show', $group->id) }}">{{ $group->name_ar }}</a>
                                @if($group->status !== 'active')<span class="badge badge-light-secondary ms-1">{{ \App\Models\StudyGroup::STATUSES[$group->status] ?? $group->status }}</span>@endif</td>
                            <td>{{ $group->gradeLevel->name_ar ?? '—' }} / {{ $group->subject->name_ar ?? '—' }}</td>
                            <td>{{ $group->branch->name ?? '—' }} / {{ $group->room->name ?? '—' }}</td>
                            <td>{{ $group->active_enrollments_count }} / {{ $group->max_capacity }}</td>
                            <td class="fs-7">{{ $ga ? $ga->summary : '—' }}{!! $ga && $ga->study_group_id ? ' <span class="badge badge-light-info">خاص</span>' : '' !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">لا توجد مجموعات لهذا المدرس.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-header border-0 pt-5">
                <h3 class="card-title align-items-start flex-column">
                    <span class="fw-bold"><i class="fa fa-handshake text-primary me-2"></i> اتفاقات المحاسبة</span>
                    <span class="text-muted fs-7 mt-1">الاتفاق الجديد يُنهي السابق في نفس النطاق تلقائياً، ويُحاسَب كل شهر بالاتفاق الذي كان سارياً وقتها.</span>
                </h3>
            </div>
            <div class="card-body pt-0">
                <table class="table table-row-dashed align-middle gy-3 mb-8">
                    <thead><tr class="text-muted fw-bold fs-7"><th>النطاق</th><th>الاتفاق</th><th>من</th><th>إلى</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($teacher->agreements as $a)
                        <tr>
                            <td>{{ $a->group ? $a->group->name_ar : 'افتراضي' }}</td>
                            <td>{{ $a->summary }}</td>
                            <td>{{ $a->effective_from->format('Y-m-d') }}</td>
                            <td>{{ $a->effective_to ? $a->effective_to->format('Y-m-d') : '—' }}</td>
                            <td>{!! $a->isActiveOn() ? '<span class="badge badge-light-success">ساري</span>' : ($a->effective_from->isFuture() ? '<span class="badge badge-light-info">قادم</span>' : '<span class="badge badge-light-secondary">منتهي</span>') !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">لا توجد اتفاقات بعد.</td></tr>
                    @endforelse
                    </tbody>
                </table>

                <form method="POST" action="{{ route('system.center.teachers.agreements.store', $teacher->id) }}" class="row g-4 border border-dashed rounded p-4">
                    @csrf
                    <div class="col-12 fw-bold">اتفاق جديد</div>
                    <div class="col-md-12">
                        <label class="form-label">ينطبق على</label>
                        <select name="study_group_id" class="form-select form-select-solid">
                            <option value="">كل مجموعات المدرس (الاتفاق الافتراضي)</option>
                            @foreach ($teacherGroups as $gid => $gname)
                                <option value="{{ $gid }}" {{ old('study_group_id') == $gid ? 'selected' : '' }}>مجموعة: {{ $gname }}</option>
                            @endforeach
                        </select>
                    </div>
                    @include('system.center.teachers._agreement_fields', ['prefix' => ''])
                    <div class="col-md-12">
                        <input name="notes" class="form-control form-control-solid" placeholder="ملاحظات (اختياري)" value="{{ old('notes') }}">
                    </div>
                    <div class="col-12 text-end"><button class="btn btn-primary btn-sm"><i class="fa fa-save"></i> حفظ الاتفاق</button></div>
                </form>
            </div>
        </div>

        @include('system.center.partials.history', ['history' => $history])
    </div>
</div>
@endsection
