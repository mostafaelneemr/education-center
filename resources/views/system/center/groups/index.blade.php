@extends('system.layout')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-5 gap-3">
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
            <input name="q" value="{{ request('q') }}" class="form-control form-control-solid w-200px" placeholder="بحث باسم المجموعة أو الكود">
            @foreach (['branch_id' => [$branches, 'كل الفروع'], 'grade_level_id' => [$grades, 'كل الصفوف'], 'subject_id' => [$subjects, 'كل المواد'], 'teacher_id' => [$teachers, 'كل المدرسين'], 'status' => [$statuses, 'النشطة']] as $field => [$options, $placeholder])
                <select name="{{ $field }}" class="form-select form-select-solid not-select2 w-150px" onchange="this.form.submit()">
                    <option value="">{{ $placeholder }}</option>
                    @foreach ($options as $id => $name)
                        <option value="{{ $id }}" {{ (string) request($field) === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            @endforeach
            <button class="btn btn-light" title="بحث"><i class="fa fa-search"></i></button>
        </form>
        <div class="card-toolbar">
            <a href="{{ route('system.center.groups.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> إضافة مجموعة</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle gs-0 gy-4">
                <thead><tr class="text-muted fw-bold fs-7"><th>المجموعة</th><th>الصف</th><th>المادة</th><th>المدرس</th><th>الفرع / القاعة</th><th>الطلاب</th><th>الأسعار ({{ __(center_currency()) }})</th></tr></thead>
                <tbody>
                @forelse ($groups as $group)
                    <tr>
                        <td><a href="{{ route('system.center.groups.show', $group->id) }}" class="fw-bold text-gray-900 text-hover-primary">{{ $group->name_ar }}</a>
                            <div class="text-muted fs-8">{{ $group->code }}</div></td>
                        <td>{{ $group->gradeLevel->name_ar ?? '—' }}</td>
                        <td>{{ $group->subject->name_ar ?? '—' }}</td>
                        <td>{{ $group->teacher->name ?? '—' }}</td>
                        <td>{{ $group->branch->name ?? '—' }} / {{ $group->room->name ?? '—' }}</td>
                        <td>
                            @php $full = $group->active_enrollments_count >= $group->max_capacity; @endphp
                            <span class="badge {{ $full ? 'badge-light-danger' : 'badge-light-primary' }}">{{ $group->active_enrollments_count }} / {{ $group->max_capacity }}</span>
                        </td>
                        <td class="fs-7">
                            @if($group->monthly_price !== null)<div>شهر: {{ number_format($group->monthly_price) }}</div>@endif
                            @if($group->half_month_price !== null)<div>نصف شهر: {{ number_format($group->half_month_price) }}</div>@endif
                            @if($group->session_price !== null)<div>حصة: {{ number_format($group->session_price) }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted text-center">لا توجد مجموعات.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $groups->links() }}
    </div>
</div>
@endsection
