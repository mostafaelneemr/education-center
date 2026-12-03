@extends('system.layout')

@section('content')

    <div class="row mb-5">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h3 class="fw-bolder text-dark mb-1">
                    <i class="fa fa-file-invoice-dollar text-danger me-2"></i> {{ __('تقرير الفواتير والذمم المالية') }}
                </h3>
                <span class="text-muted fs-6">{{ __('حصر شامل للفواتير الصادرة والمسددة والمستحقات المتبقية وحالات التأخير') }}</span>
            </div>
            <div>
                <a href="{{ route('system.reports.export', array_merge(['type' => 'invoices'], request()->all())) }}" class="btn btn-sm btn-success fw-bolder">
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
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-light-primary border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-primary fw-bolder fs-7 d-block mb-1">{{ __('إجمالي الفواتير الصادرة') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_invoiced'], 2) }} <span class="fs-7 text-muted">{{ __(center_currency()) }}</span></div>
                    <span class="text-muted fs-8">{{ __('عدد الفواتير:') }} {{ $summary['total_count'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-light-success border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-success fw-bolder fs-7 d-block mb-1">{{ __('إجمالي المسدد فعلياً') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_paid'], 2) }} <span class="fs-7 text-muted">{{ __(center_currency()) }}</span></div>
                    <span class="text-muted fs-8">{{ __('دفعات مسددة ومخصصة للفواتير') }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-light-danger border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-danger fw-bolder fs-7 d-block mb-1">{{ __('إجمالي المتبقي المستحق') }}</span>
                    <div class="fs-2hx fw-bolder text-danger">{{ number_format($summary['total_balance_due'], 2) }} <span class="fs-7 text-muted">{{ __(center_currency()) }}</span></div>
                    <span class="text-muted fs-8">{{ __('أرصدة مدينة غير محصلة') }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-light-warning border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-warning fw-bolder fs-7 d-block mb-1">{{ __('نسبة السداد الإجمالية') }}</span>
                    @php
                        $payRate = $summary['total_invoiced'] > 0 ? round(($summary['total_paid'] / $summary['total_invoiced']) * 100, 1) : 0.0;
                    @endphp
                    <div class="fs-2hx fw-bolder text-warning">{{ $payRate }}%</div>
                    <span class="text-muted fs-8">{{ __('مقارنة المسدد بالمفوتر') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-6 shadow-sm border-0">
        <div class="card-body p-4">
            <form action="{{ route('system.reports.invoices') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('بحث (رقم الفاتورة / اسم الطالب)') }}</label>
                    <input type="text" name="search" class="form-control form-control-solid" placeholder="{{ __('اكتب للبحث...') }}" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('حالة الفاتورة') }}</label>
                    <select name="status" class="form-select form-control-solid">
                        <option value="">{{ __('الكل') }}</option>
                        <option value="unpaid" {{ ($filters['status'] ?? '') === 'unpaid' ? 'selected' : '' }}>{{ __('غير مسددة') }}</option>
                        <option value="partially_paid" {{ ($filters['status'] ?? '') === 'partially_paid' ? 'selected' : '' }}>{{ __('مسددة جزئياً') }}</option>
                        <option value="paid" {{ ($filters['status'] ?? '') === 'paid' ? 'selected' : '' }}>{{ __('مسددة بالكامل') }}</option>
                        <option value="overdue" {{ ($filters['status'] ?? '') === 'overdue' ? 'selected' : '' }}>{{ __('متأخرة السداد') }}</option>
                        <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>{{ __('ملغاة') }}</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('تاريخ الإصدار من') }}</label>
                    <input type="date" name="date_from" class="form-control form-control-solid" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ') }}</label>
                    <input type="date" name="date_to" class="form-control form-control-solid" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-lg-1 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100" title="{{ __('فلترة') }}">
                        <i class="fa fa-filter"></i>
                    </button>
                    <a href="{{ route('system.reports.invoices') }}" class="btn btn-light" title="{{ __('إعادة تعيين') }}">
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
                    <h5 class="text-muted fw-bold">{{ __('لا توجد فواتير مطابقة للبحث أو النطاق الزمني المحدد') }}</h5>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                        <thead>
                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0 bg-light">
                                <th class="ps-4">{{ __('رقم الفاتورة') }}</th>
                                <th>{{ __('الطالب') }}</th>
                                <th>{{ __('ولي الأمر') }}</th>
                                <th>{{ __('تاريخ الإصدار') }}</th>
                                <th>{{ __('تاريخ الاستحقاق') }}</th>
                                <th>{{ __('الإجمالي') }}</th>
                                <th>{{ __('المسدد') }}</th>
                                <th>{{ __('المتبقي المستحق') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th class="text-end pe-4">{{ __('إجراء') }}</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 fw-bold">
                            @foreach($records as $inv)
                                <tr>
                                    <td class="ps-4">
                                        <a href="{{ route('system.invoice.show', $inv->id) }}" class="text-dark fw-bolder text-hover-primary">
                                            {{ $inv->invoice_number }}
                                        </a>
                                    </td>
                                    <td>{{ $inv->child?->full_name ?? '--' }}</td>
                                    <td>{{ $inv->guardian?->full_name ?? '--' }}</td>
                                    <td>{{ $inv->issue_date?->format('Y-m-d') }}</td>
                                    <td>
                                        <div>{{ $inv->due_date?->format('Y-m-d') ?? '--' }}</div>
                                        @if($inv->isOverdue())
                                            <span class="badge badge-light-danger fs-8">{{ __('متأخرة') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ number_format($inv->total_amount, 2) }}</td>
                                    <td><span class="text-success">{{ number_format($inv->paid_amount, 2) }}</span></td>
                                    <td>
                                        <span class="{{ $inv->balance_due > 0 ? 'text-danger fw-bolder' : 'text-muted' }}">
                                            {{ number_format($inv->balance_due, 2) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($inv->status === 'paid')
                                            <span class="badge badge-light-success">{{ __('مسددة') }}</span>
                                        @elseif($inv->status === 'partially_paid')
                                            <span class="badge badge-light-warning">{{ __('مسددة جزئياً') }}</span>
                                        @elseif($inv->status === 'overdue')
                                            <span class="badge badge-light-danger">{{ __('متأخرة') }}</span>
                                        @elseif($inv->status === 'cancelled')
                                            <span class="badge badge-light-secondary">{{ __('ملغاة') }}</span>
                                        @else
                                            <span class="badge badge-light-primary">{{ __($inv->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('system.invoice.show', $inv->id) }}" class="btn btn-sm btn-icon btn-light-primary" title="{{ __('تفاصيل الفاتورة') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a href="{{ route('system.invoice.print', $inv->id) }}" target="_blank" class="btn btn-sm btn-icon btn-light-dark ms-1" title="{{ __('طباعة') }}">
                                            <i class="fa fa-print"></i>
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
