@extends('system.layout')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-5">
        <form method="GET" class="d-flex gap-3 flex-wrap">
            <input name="q" value="{{ request('q') }}" class="form-control form-control-solid w-250px" placeholder="بحث بالاسم أو الهاتف أو التخصص">
            <select name="status" class="form-select form-select-solid w-150px" onchange="this.form.submit()">
                <option value="">كل الحالات</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>نشط</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>غير نشط</option>
            </select>
            <button class="btn btn-light"><i class="fa fa-search"></i></button>
        </form>
        <div class="card-toolbar">
            <a href="{{ route('system.center.teachers.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> إضافة مدرس</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle gs-0 gy-4">
                <thead><tr class="text-muted fw-bold fs-7"><th>المدرس</th><th>التخصص</th><th>الهاتف</th><th>الاتفاق الحالي</th><th>مجموعات نشطة</th><th>الحالة</th></tr></thead>
                <tbody>
                @forelse ($teachers as $teacher)
                    @php $agreement = $teacher->agreementFor(); @endphp
                    <tr>
                        <td><a href="{{ route('system.center.teachers.show', $teacher->id) }}" class="fw-bold text-gray-900 text-hover-primary">{{ $teacher->name }}</a></td>
                        <td>{{ $teacher->specialization ?: '—' }}</td>
                        <td dir="ltr" class="text-end">{{ $teacher->phone }}</td>
                        <td>{{ $agreement ? $agreement->summary : '—' }}</td>
                        <td>{{ $teacher->groups_count }}</td>
                        <td>{!! $teacher->status === 'active' ? '<span class="badge badge-light-success">نشط</span>' : '<span class="badge badge-light-secondary">غير نشط</span>' !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center">لا يوجد مدرسون.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $teachers->links() }}
    </div>
</div>
@endsection
