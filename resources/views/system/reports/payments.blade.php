@extends('system.layout')

@section('content')

    <div class="row mb-5">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h3 class="fw-bolder text-dark mb-1">
                    <i class="fa fa-money-check-alt text-success me-2"></i> {{ __('تقرير سندات القبض والتحصيلات') }}
                </h3>
                <span class="text-muted fs-6">{{ __('سجلات المقبوضات المالية المكتملة والمستردة وطرق السداد المعتمدة') }}</span>
            </div>
            <div>
                <a href="{{ route('system.reports.export', array_merge(['type' => 'payments'], request()->all())) }}" class="btn btn-sm btn-success fw-bolder">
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
            <div class="card bg-light-success border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-success fw-bolder fs-7 d-block mb-1">{{ __('إجمالي المتحصلات الفعلية') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_collected'], 2) }} <span class="fs-7 text-muted">{{ __(center_currency()) }}</span></div>
                    <span class="text-muted fs-8">{{ __('سندات قبض مكتملة') }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-light-danger border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-danger fw-bolder fs-7 d-block mb-1">{{ __('إجمالي المبالغ المستردة') }}</span>
                    <div class="fs-2hx fw-bolder text-danger">{{ number_format($summary['total_refunded'], 2) }} <span class="fs-7 text-muted">{{ __(center_currency()) }}</span></div>
                    <span class="text-muted fs-8">{{ __('استردادات وعمليات عكس') }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-light-primary border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-primary fw-bolder fs-7 d-block mb-1">{{ __('عدد السندات المسجلة') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['payments_count']) }}</div>
                    <span class="text-muted fs-8">{{ __('عمليات دفع مقبوضة') }}</span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-light-info border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-info fw-bolder fs-7 d-block mb-1">{{ __('طرق السداد المعتمدة') }}</span>
                    <div class="fs-6 text-dark mt-1">
                        <span class="badge badge-light-success me-1">{{ __('نقدي:') }} {{ number_format($summary['methods']['cash'] ?? 0, 0) }}</span>
                        <span class="badge badge-light-primary">{{ __('بنكي:') }} {{ number_format($summary['methods']['bank_transfer'] ?? 0, 0) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-6 shadow-sm border-0">
        <div class="card-body p-4">
            <form action="{{ route('system.reports.payments') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('بحث (رقم السند / المرجع / ولي الأمر)') }}</label>
                    <input type="text" name="search" class="form-control form-control-solid" placeholder="{{ __('اكتب للبحث...') }}" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('حالة السند') }}</label>
                    <select name="status" class="form-select form-control-solid">
                        <option value="">{{ __('الكل') }}</option>
                        <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>{{ __('مكتمل ومقبول') }}</option>
                        <option value="pending_verification" {{ ($filters['status'] ?? '') === 'pending_verification' ? 'selected' : '' }}>{{ __('قيد المراجعة') }}</option>
                        <option value="refunded" {{ ($filters['status'] ?? '') === 'refunded' ? 'selected' : '' }}>{{ __('مسترد') }}</option>
                        <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>{{ __('مرفوض') }}</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('طريقة الدفع') }}</label>
                    <select name="payment_method" class="form-select form-control-solid">
                        <option value="">{{ __('كافة الطرق') }}</option>
                        <option value="cash" {{ ($filters['payment_method'] ?? '') === 'cash' ? 'selected' : '' }}>{{ __('نقدي') }}</option>
                        <option value="bank_transfer" {{ ($filters['payment_method'] ?? '') === 'bank_transfer' ? 'selected' : '' }}>{{ __('تحويل بنكي') }}</option>
                        <option value="pos_card" {{ ($filters['payment_method'] ?? '') === 'pos_card' ? 'selected' : '' }}>{{ __('بطاقة / POS') }}</option>
                        <option value="cheque" {{ ($filters['payment_method'] ?? '') === 'cheque' ? 'selected' : '' }}>{{ __('شيك') }}</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('تاريخ الدفع من') }}</label>
                    <input type="date" name="date_from" class="form-control form-control-solid" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ') }}</label>
                    <input type="date" name="date_to" class="form-control form-control-solid" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-lg-1 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100" title="{{ __('فلترة') }}">
                        <i class="fa fa-filter"></i>
                    </button>
                    <a href="{{ route('system.reports.payments') }}" class="btn btn-light" title="{{ __('إعادة تعيين') }}">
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
                    <h5 class="text-muted fw-bold">{{ __('لا توجد سندات قبض مطابقة للبحث أو النطاق المحدد') }}</h5>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                        <thead>
                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0 bg-light">
                                <th class="ps-4">{{ __('رقم السند') }}</th>
                                <th>{{ __('ولي الأمر') }}</th>
                                <th>{{ __('تاريخ السداد') }}</th>
                                <th>{{ __('المبلغ') }}</th>
                                <th>{{ __('طريقة الدفع') }}</th>
                                <th>{{ __('المرجع الخارجي') }}</th>
                                <th>{{ __('البنك') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th>{{ __('المستلم') }}</th>
                                <th class="text-end pe-4">{{ __('إجراء') }}</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 fw-bold">
                            @foreach($records as $pmt)
                                <tr>
                                    <td class="ps-4">
                                        <a href="{{ route('system.payment.show', $pmt->id) }}" class="text-dark fw-bolder text-hover-primary">
                                            {{ $pmt->payment_number }}
                                        </a>
                                    </td>
                                    <td>{{ $pmt->guardian?->full_name ?? '--' }}</td>
                                    <td>{{ $pmt->payment_date?->format('Y-m-d') }}</td>
                                    <td>
                                        <span class="fs-6 fw-bolder text-dark">{{ number_format($pmt->amount, 2) }}</span>
                                        <span class="fs-8 text-muted">{{ __(center_currency()) }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-light-primary fw-bolder">{{ __($pmt->payment_method) }}</span>
                                    </td>
                                    <td>{{ $pmt->reference_number ?: '--' }}</td>
                                    <td>{{ $pmt->bank_name ?: '--' }}</td>
                                    <td>
                                        @if($pmt->status === 'completed')
                                            <span class="badge badge-light-success">{{ __('مكتمل') }}</span>
                                        @elseif($pmt->status === 'refunded')
                                            <span class="badge badge-light-danger">{{ __('مسترد') }}</span>
                                        @elseif($pmt->status === 'pending_verification')
                                            <span class="badge badge-light-warning">{{ __('قيد المراجعة') }}</span>
                                        @else
                                            <span class="badge badge-light-secondary">{{ __($pmt->status) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $pmt->receivedBy?->name ?? '--' }}</td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('system.payment.show', $pmt->id) }}" class="btn btn-sm btn-icon btn-light-primary" title="{{ __('تفاصيل السند') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a href="{{ route('system.payment.receipt', $pmt->id) }}" target="_blank" class="btn btn-sm btn-icon btn-light-success ms-1" title="{{ __('طباعة الإيصال') }}">
                                            <i class="fa fa-receipt"></i>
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
