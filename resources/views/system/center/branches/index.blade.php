@extends('system.layout')

@section('content')
<div class="card">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title fw-bold">الفروع</h3>
        <div class="card-toolbar">
            <a href="{{ route('system.center.branches.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> إضافة فرع</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table class="table table-row-dashed align-middle gs-0 gy-4">
                <thead><tr class="text-muted fw-bold fs-7">
                    <th>الفرع</th><th>العنوان</th><th>الهاتف</th><th>القاعات</th><th>المجموعات</th><th>الحالة</th><th></th>
                </tr></thead>
                <tbody>
                @forelse ($branches as $branch)
                    <tr>
                        <td class="fw-bold">{{ $branch->name }}</td>
                        <td>{{ $branch->address ?: '—' }}</td>
                        <td dir="ltr" class="text-end">{{ $branch->phone ?: '—' }}</td>
                        <td>{{ $branch->rooms_count }}</td>
                        <td>{{ $branch->groups_count }}</td>
                        <td>{!! $branch->is_active ? '<span class="badge badge-light-success">مفعّل</span>' : '<span class="badge badge-light-secondary">موقوف</span>' !!}</td>
                        <td class="text-end"><a href="{{ route('system.center.branches.edit', $branch->id) }}" class="btn btn-sm btn-light"><i class="fa fa-edit"></i> تعديل</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted text-center">لا توجد فروع.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
