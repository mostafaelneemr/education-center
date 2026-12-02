@extends('system.layout')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title fw-bold">القاعات</h3>
        <div class="card-toolbar gap-3">
            <form method="GET" class="d-flex gap-2">
                <select name="branch_id" class="form-select form-select-solid w-200px" onchange="this.form.submit()">
                    <option value="">كل الفروع</option>
                    @foreach ($branches as $id => $name)
                        <option value="{{ $id }}" {{ request('branch_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('system.center.rooms.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> إضافة قاعة</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle gs-0 gy-4">
                <thead><tr class="text-muted fw-bold fs-7"><th>القاعة</th><th>الفرع</th><th>السعة</th><th>مجموعات نشطة</th><th>الحالة</th><th></th></tr></thead>
                <tbody>
                @forelse ($rooms as $room)
                    <tr>
                        <td class="fw-bold">{{ $room->name }}</td>
                        <td>{{ $room->branch->name ?? '—' }}</td>
                        <td>{{ $room->capacity }} طالب</td>
                        <td>{{ $room->groups_count }}</td>
                        <td>{!! $room->is_active ? '<span class="badge badge-light-success">متاحة</span>' : '<span class="badge badge-light-secondary">موقوفة</span>' !!}</td>
                        <td class="text-end"><a href="{{ route('system.center.rooms.edit', $room->id) }}" class="btn btn-sm btn-light"><i class="fa fa-edit"></i> تعديل</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center">لا توجد قاعات بعد. ابدأ بإضافة قاعات الفرع.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
