@extends('system.layout')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-5 gap-3">
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
            <input name="q" value="{{ request('q') }}" class="form-control form-control-solid w-250px" placeholder="الاسم أو الكود أو هاتف الطالب / ولي الأمر">
            <select name="grade_level_id" class="form-select form-select-solid not-select2 w-200px" onchange="this.form.submit()">
                <option value="">كل الصفوف</option>
                @foreach ($grades as $id => $name)<option value="{{ $id }}" {{ request('grade_level_id') == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
            </select>
            @if ($branches->count() > 1)
                <select name="branch_id" class="form-select form-select-solid not-select2 w-175px" onchange="this.form.submit()">
                    <option value="">كل الفروع</option>
                    @foreach ($branches as $id => $name)<option value="{{ $id }}" {{ request('branch_id') == $id ? 'selected' : '' }}>{{ $name }}</option>@endforeach
                </select>
            @endif
            <button class="btn btn-light"><i class="fa fa-search"></i></button>
        </form>
        <div class="card-toolbar">
            <a href="{{ route('system.center.students.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> إضافة طالب</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle gs-0 gy-4">
                <thead><tr class="text-muted fw-bold fs-7"><th>الطالب</th><th>الكود</th><th>الصف</th><th>الهاتف</th><th>الفرع</th><th>مجموعات حالية</th></tr></thead>
                <tbody>
                @forelse ($students as $s)
                    <tr>
                        <td><a href="{{ route('system.center.students.show', $s->id) }}" class="fw-bold text-gray-900 text-hover-primary">{{ $s->full_name }}</a></td>
                        <td class="text-muted">{{ $s->student_code }}</td>
                        <td>{{ $s->gradeLevel->name_ar ?? '—' }}</td>
                        <td dir="ltr" class="text-end">{{ $s->student_phone ?: '—' }}</td>
                        <td>{{ $s->branch->name ?? '—' }}</td>
                        <td><span class="badge badge-light-primary">{{ $s->active_groups_count }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center">لا يوجد طلاب.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $students->links() }}
    </div>
</div>
@endsection
