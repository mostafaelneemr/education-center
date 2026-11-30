@extends('system.layout')

@section('content')

    <div class="row mb-5">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h3 class="fw-bolder text-dark mb-1">
                    <i class="fa fa-calendar-check text-success me-2"></i> {{ __('تقرير الحضور والغياب والتحركات') }}
                </h3>
                <span class="text-muted fs-6">{{ __('سجلات تفصيلية بالحضور والغياب اليومي والتأخير وأوقات الدخول والخروج') }}</span>
            </div>
            <div>
                <a href="{{ route('system.reports.export', array_merge(['type' => 'attendance'], request()->all())) }}" class="btn btn-sm btn-success fw-bolder">
                    <i class="fa fa-file-csv me-1"></i> {{ __('تصدير كملف CSV') }}
                </a>
                <a href="{{ route('system.reports.index') }}" class="btn btn-sm btn-light fw-bolder ms-2">
                    <i class="fa fa-arrow-right me-1"></i> {{ __('العودة للمركز') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-4 mb-5">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card bg-light-primary border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-primary fw-bolder fs-7 d-block mb-1">{{ __('إجمالي السجلات') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_records']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card bg-light-success border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-success fw-bolder fs-7 d-block mb-1">{{ __('الحاضرون') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_present']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card bg-light-warning border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-warning fw-bolder fs-7 d-block mb-1">{{ __('متأخرون') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['late_count']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card bg-light-danger border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-danger fw-bolder fs-7 d-block mb-1">{{ __('الغياب') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_absent']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-8 col-sm-12">
            <div class="card bg-light-info border-0 shadow-sm">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-info fw-bolder fs-7 d-block mb-1">{{ __('نسبة الحضور للفترة المحددة') }}</span>
                        <div class="fs-2hx fw-bolder text-dark">{{ $summary['attendance_rate'] }}%</div>
                    </div>
                    <div class="symbol symbol-50px">
                        <span class="symbol-label bg-white">
                            <i class="fa fa-chart-line fs-2x text-info"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-6 shadow-sm border-0">
        <div class="card-body p-4">
            <form action="{{ route('system.reports.attendance') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('بحث باسم الطالب أو الكود') }}</label>
                    <input type="text" name="search" class="form-control form-control-solid" placeholder="{{ __('اكتب للبحث...') }}" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('من تاريخ') }}</label>
                    <input type="date" name="date_from" class="form-control form-control-solid" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ') }}</label>
                    <input type="date" name="date_to" class="form-control form-control-solid" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('الفصل الدراسي') }}</label>
                    <select name="classroom_id" class="form-select form-control-solid">
                        <option value="">{{ __('كافة الفصول') }}</option>
                        @foreach($classrooms as $c)
                            <option value="{{ $c->id }}" {{ ($filters['classroom_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name_ar ?: $c->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('حالة الحضور') }}</label>
                    <select name="status" class="form-select form-control-solid">
                        <option value="">{{ __('الكل') }}</option>
                        <option value="present" {{ ($filters['status'] ?? '') === 'present' ? 'selected' : '' }}>{{ __('حاضر في الموعد') }}</option>
                        <option value="late" {{ ($filters['status'] ?? '') === 'late' ? 'selected' : '' }}>{{ __('متأخر') }}</option>
                        <option value="absent" {{ ($filters['status'] ?? '') === 'absent' ? 'selected' : '' }}>{{ __('غائب بدون عذر') }}</option>
                        <option value="excused" {{ ($filters['status'] ?? '') === 'excused' ? 'selected' : '' }}>{{ __('غائب بعذر') }}</option>
                        <option value="sick" {{ ($filters['status'] ?? '') === 'sick' ? 'selected' : '' }}>{{ __('مريض') }}</option>
                    </select>
                </div>
                <div class="col-lg-1 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100" title="{{ __('فلترة') }}">
                        <i class="fa fa-filter"></i>
                    </button>
                    <a href="{{ route('system.reports.attendance') }}" class="btn btn-light" title="{{ __('إعادة تعيين') }}">
                        <i class="fa fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if($records->isEmpty())
                <div class="text-center py-12">
                    <i class="fa fa-folder-open text-muted fs-3x mb-3"></i>
                    <h5 class="text-muted fw-bold">{{ __('لا توجد سجلات حضور مطابقة للبحث أو النطاق الزمني المحدد') }}</h5>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                        <thead>
                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0 bg-light">
                                <th class="ps-4">{{ __('التاريخ') }}</th>
                                <th>{{ __('كود الطالب') }}</th>
                                <th>{{ __('اسم الطالب') }}</th>
                                <th>{{ __('الفصل') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th>{{ __('وقت الحضور') }}</th>
                                <th>{{ __('وقت الانصراف') }}</th>
                                <th>{{ __('مدة البقاء') }}</th>
                                <th>{{ __('الحرارة') }}</th>
                                <th class="pe-4">{{ __('ملاحظات') }}</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 fw-bold">
                            @foreach($records as $att)
                                <tr>
                                    <td class="ps-4">{{ $att->attendance_date?->format('Y-m-d') }}</td>
                                    <td><span class="badge badge-light-dark fw-bolder">{{ $att->child?->student_code ?? '--' }}</span></td>
                                    <td>
                                        <a href="{{ route('system.child.show', $att->child_id) }}" class="text-dark fw-bolder text-hover-primary">
                                            {{ $att->child?->full_name }}
                                        </a>
                                    </td>
                                    <td>{{ $att->classroom?->name ?? '--' }}</td>
                                    <td>
                                        @if($att->status === 'present')
                                            <span class="badge badge-light-success">{{ __('حاضر') }}</span>
                                        @elseif($att->status === 'late')
                                            <span class="badge badge-light-warning">{{ __('متأخر') }}</span>
                                        @elseif($att->status === 'absent')
                                            <span class="badge badge-light-danger">{{ __('غائب') }}</span>
                                        @elseif($att->status === 'excused')
                                            <span class="badge badge-light-info">{{ __('معذور') }}</span>
                                        @elseif($att->status === 'sick')
                                            <span class="badge badge-light-danger">{{ __('مريض') }}</span>
                                        @else
                                            <span class="badge badge-light-secondary">{{ __($att->status) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $att->check_in_time ?: '--' }}</td>
                                    <td>{{ $att->check_out_time ?: '--' }}</td>
                                    <td>{{ $att->duration_formatted }}</td>
                                    <td>
                                        @if($att->body_temperature)
                                            <span class="{{ (float)$att->body_temperature >= 37.8 ? 'badge badge-light-danger fw-bolder' : '' }}">
                                                {{ $att->body_temperature }}°C
                                            </span>
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>
                                    <td class="pe-4 text-muted fs-8">{{ $att->remarks ?: '--' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="p-4 border-top">
                    {{ $records->appends(request()->all())->links() }}
                </div>
            @endif
        </div>
    </div>

@endsection
