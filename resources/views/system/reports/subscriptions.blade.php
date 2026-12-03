@extends('system.layout')

@section('content')

    <div class="row mb-5">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h3 class="fw-bolder text-dark mb-1">
                    <i class="fa fa-cubes text-warning me-2"></i> {{ __('تقرير الاشتراكات والباقات التعليمية') }}
                </h3>
                <span class="text-muted fs-6">{{ __('متابعة الاشتراكات السارية والمنتهية، باقات الساعات والحصص وتنبيهات التجديد') }}</span>
            </div>
            <div>
                <a href="{{ route('system.reports.export', array_merge(['type' => 'subscriptions'], request()->all())) }}" class="btn btn-sm btn-success fw-bolder">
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
        <div class="col-md-4">
            <div class="card bg-light-success border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-success fw-bolder fs-6 d-block mb-1">{{ __('الاشتراكات السارية والنشطة') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_active']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-light-warning border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-warning fw-bolder fs-6 d-block mb-1">{{ __('تنتهي خلال 7 أيام') }}</span>
                    <div class="fs-2hx fw-bolder text-warning">{{ number_format($summary['total_expiring_soon']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-light-danger border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-danger fw-bolder fs-6 d-block mb-1">{{ __('اشتراكات منتهية') }}</span>
                    <div class="fs-2hx fw-bolder text-danger">{{ number_format($summary['total_expired']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-6 shadow-sm border-0">
        <div class="card-body p-4">
            <form action="{{ route('system.reports.subscriptions') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('بحث باسم الطالب أو الكود') }}</label>
                    <input type="text" name="search" class="form-control form-control-solid" placeholder="{{ __('اكتب للبحث...') }}" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('حالة الاشتراك') }}</label>
                    <select name="status" class="form-select form-control-solid">
                        <option value="">{{ __('الكل') }}</option>
                        <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>{{ __('نشط') }}</option>
                        <option value="suspended" {{ ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' }}>{{ __('معلق') }}</option>
                        <option value="expired" {{ ($filters['status'] ?? '') === 'expired' ? 'selected' : '' }}>{{ __('منتهي') }}</option>
                        <option value="exhausted" {{ ($filters['status'] ?? '') === 'exhausted' ? 'selected' : '' }}>{{ __('نافد الرصيد') }}</option>
                        <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>{{ __('ملغي') }}</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('الخطة / الباقة') }}</label>
                    <select name="fee_plan_id" class="form-select form-control-solid">
                        <option value="">{{ __('كافة الباقات') }}</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ ($filters['fee_plan_id'] ?? '') == $plan->id ? 'selected' : '' }}>{{ $plan->name_ar ?: $plan->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('تنبيه الانتهاء') }}</label>
                    <select name="expiring_days" class="form-select form-control-solid">
                        <option value="">{{ __('الكل') }}</option>
                        <option value="7" {{ ($filters['expiring_days'] ?? '') == '7' ? 'selected' : '' }}>{{ __('خلال 7 أيام') }}</option>
                        <option value="14" {{ ($filters['expiring_days'] ?? '') == '14' ? 'selected' : '' }}>{{ __('خلال 14 يوماً') }}</option>
                        <option value="30" {{ ($filters['expiring_days'] ?? '') == '30' ? 'selected' : '' }}>{{ __('خلال 30 يوماً') }}</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('تاريخ البدء من') }}</label>
                    <input type="date" name="date_from" class="form-control form-control-solid" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-lg-1 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100" title="{{ __('فلترة') }}">
                        <i class="fa fa-filter"></i>
                    </button>
                    <a href="{{ route('system.reports.subscriptions') }}" class="btn btn-light" title="{{ __('إعادة تعيين') }}">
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
                    <h5 class="text-muted fw-bold">{{ __('لا توجد اشتراكات مطابقة للبحث أو الفلترة المحددة') }}</h5>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                        <thead>
                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0 bg-light">
                                <th class="ps-4">{{ __('الطفل') }}</th>
                                <th>{{ __('ولي الأمر') }}</th>
                                <th>{{ __('الباقة / الخطة') }}</th>
                                <th>{{ __('السعر المتفق عليه') }}</th>
                                <th>{{ __('تاريخ البدء') }}</th>
                                <th>{{ __('تاريخ الانتهاء') }}</th>
                                <th>{{ __('الرصيد المتبقي') }}</th>
                                <th>{{ __('حالة الاشتراك') }}</th>
                                <th>{{ __('حالة السداد') }}</th>
                                <th class="text-end pe-4">{{ __('إجراء') }}</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 fw-bold">
                            @foreach($records as $sub)
                                <tr>
                                    <td class="ps-4">
                                        <a href="{{ route('system.child.show', $sub->child_id) }}" class="text-dark fw-bolder text-hover-primary">
                                            {{ $sub->child?->full_name }}
                                        </a>
                                        <div class="text-muted fs-8">{{ $sub->child?->student_code }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $sub->guardian?->full_name }}</div>
                                        <span class="text-muted fs-8">{{ $sub->guardian?->mobile }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-light-primary fw-bolder">{{ $sub->feePlan?->name ?? '--' }}</span>
                                    </td>
                                    <td>{{ number_format($sub->agreed_price, 2) }} <span class="fs-8 text-muted">{{ __(center_currency()) }}</span></td>
                                    <td>{{ $sub->start_date?->format('Y-m-d') ?? '--' }}</td>
                                    <td>
                                        <div>{{ $sub->end_date?->format('Y-m-d') ?? __('مفتوح') }}</div>
                                        @if($sub->end_date && $sub->isActive())
                                            @php $daysLeft = \Carbon\Carbon::today()->diffInDays($sub->end_date, false); @endphp
                                            @if($daysLeft <= 7 && $daysLeft >= 0)
                                                <span class="badge badge-light-warning fs-8">{{ $daysLeft }} {{ __('أيام متبقية') }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if($sub->remaining_quantity !== null)
                                            <span class="{{ $sub->remaining_quantity <= 2 ? 'text-danger fw-bolder' : '' }}">
                                                {{ $sub->remaining_quantity }} / {{ $sub->initial_quantity }}
                                            </span>
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sub->status === 'active')
                                            <span class="badge badge-light-success">{{ __('نشط') }}</span>
                                        @elseif($sub->status === 'expired')
                                            <span class="badge badge-light-danger">{{ __('منتهي') }}</span>
                                        @elseif($sub->status === 'suspended')
                                            <span class="badge badge-light-warning">{{ __('معلق') }}</span>
                                        @elseif($sub->status === 'exhausted')
                                            <span class="badge badge-light-danger">{{ __('نافد') }}</span>
                                        @else
                                            <span class="badge badge-light-secondary">{{ __($sub->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sub->payment_status === 'paid')
                                            <span class="badge badge-light-success">{{ __('مسدد') }}</span>
                                        @elseif($sub->payment_status === 'partially_paid')
                                            <span class="badge badge-light-warning">{{ __('جزئي') }}</span>
                                        @else
                                            <span class="badge badge-light-danger">{{ __('غير مسدد') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('system.child-subscription.show', $sub->id) }}" class="btn btn-sm btn-icon btn-light-primary" title="{{ __('تفاصيل الاشتراك') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    </td>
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
