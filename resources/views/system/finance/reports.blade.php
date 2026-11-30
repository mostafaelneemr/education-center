@extends('system.layout')

@section('content')

    <div class="row mb-5">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold">{{ __('التقارير والمؤشرات المالية') }}</h3>
                <span class="text-muted">{{ __('ملخص إجمالي الفواتير والمتحصلات وأعمار الديون المتأخرة وتوزيع طرق السداد') }}</span>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-6">
        <div class="card-body p-4">
            <form action="{{ route('system.finance.reports') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('من تاريخ') }}</label>
                    <input type="date" name="from_date" class="form-control form-control-solid" value="{{ $report['filters']['from_date'] ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ') }}</label>
                    <input type="date" name="to_date" class="form-control form-control-solid" value="{{ $report['filters']['to_date'] ?? '' }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="fa fa-filter me-1"></i> {{ __('تطبيق الفلترة') }}
                    </button>
                    <a href="{{ route('system.finance.reports') }}" class="btn btn-secondary">
                        <i class="fa fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Statistics Cards -->
    <div class="row g-5 g-xl-8 mb-5">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-primary card-xl-stretch mb-xl-8">
                <div class="card-body my-3">
                    <span class="card-title fw-bolder text-primary fs-5 mb-3 d-block">{{ __('إجمالي المفوتر') }}</span>
                    <div class="py-1">
                        <span class="text-dark fs-1 fw-bolder me-2">{{ number_format($report['total_invoiced'], 2) }}</span>
                    </div>
                    <div class="text-muted fw-bold fs-7">{{ __('عدد الفواتير:') }} {{ $report['invoices_count'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-success card-xl-stretch mb-xl-8">
                <div class="card-body my-3">
                    <span class="card-title fw-bolder text-success fs-5 mb-3 d-block">{{ __('إجمالي المتحصلات') }}</span>
                    <div class="py-1">
                        <span class="text-dark fs-1 fw-bolder me-2">{{ number_format($report['total_collected'], 2) }}</span>
                    </div>
                    <div class="text-muted fw-bold fs-7">{{ __('عدد سندات القبض:') }} {{ $report['payments_count'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-danger card-xl-stretch mb-xl-8">
                <div class="card-body my-3">
                    <span class="card-title fw-bolder text-danger fs-5 mb-3 d-block">{{ __('المستحقات غير المسددة') }}</span>
                    <div class="py-1">
                        <span class="text-dark fs-1 fw-bolder me-2">{{ number_format($report['total_balance_due'], 2) }}</span>
                    </div>
                    <div class="text-muted fw-bold fs-7">{{ __('الأرصدة المتبقية على الفواتير') }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-light-warning card-xl-stretch mb-xl-8">
                <div class="card-body my-3">
                    <span class="card-title fw-bolder text-warning fs-5 mb-3 d-block">{{ __('الاستردادات والمعكوسات') }}</span>
                    <div class="py-1">
                        <span class="text-dark fs-1 fw-bolder me-2">{{ number_format($report['total_refunded'], 2) }}</span>
                    </div>
                    <div class="text-muted fw-bold fs-7">{{ __('سندات ملغاة أو مستردة') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Aging & Collections Breakdown Row -->
    <div class="row g-5 g-xl-8">
        <!-- Accounts Receivable Aging Table -->
        <div class="col-xl-6">
            <div class="card card-xl-stretch mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-4 text-dark">{{ __('أعمار الديون والمستحقات (Aging of Receivables)') }}</span>
                        <span class="text-muted mt-1 fw-bold fs-7">{{ __('تصنيف المبالغ المتأخرة حسب فترة تجاوز تاريخ الاستحقاق') }}</span>
                    </h3>
                </div>
                <div class="card-body py-3">
                    <div class="table-responsive">
                        <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                            <thead>
                                <tr class="fw-bolder text-muted">
                                    <th>{{ __('الشريحة الزمنية') }}</th>
                                    <th class="text-end">{{ __('المبلغ المستحق') }}</th>
                                    <th class="text-end">{{ __('الحالة') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <span class="text-dark fw-bold">{{ __('جارية (لم تستحق بعد)') }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-success">{{ number_format($report['aging']['current'], 2) }}</td>
                                    <td class="text-end"><span class="badge badge-light-success">{{ __('ضمن الأجل') }}</span></td>
                                </tr>
                                <tr>
                                    <td>
                                        <span class="text-dark fw-bold">{{ __('متأخرة من 1 إلى 30 يوماً') }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-warning">{{ number_format($report['aging']['days_1_30'], 2) }}</td>
                                    <td class="text-end"><span class="badge badge-light-warning">{{ __('تأخير خفيف') }}</span></td>
                                </tr>
                                <tr>
                                    <td>
                                        <span class="text-dark fw-bold">{{ __('متأخرة من 31 إلى 60 يوماً') }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-danger">{{ number_format($report['aging']['days_31_60'], 2) }}</td>
                                    <td class="text-end"><span class="badge badge-light-danger">{{ __('تأخير متوسط') }}</span></td>
                                </tr>
                                <tr>
                                    <td>
                                        <span class="text-dark fw-bold">{{ __('متأخرة أكثر من 60 يوماً') }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-danger">{{ number_format($report['aging']['days_over_60'], 2) }}</td>
                                    <td class="text-end"><span class="badge badge-danger">{{ __('تأخير حرج') }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Collections by Payment Method Table -->
        <div class="col-xl-6">
            <div class="card card-xl-stretch mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-4 text-dark">{{ __('توزيع المتحصلات حسب طريقة السداد') }}</span>
                        <span class="text-muted mt-1 fw-bold fs-7">{{ __('مقارنة التحصيل النقدي والتحويلات والبطاقات البنكية') }}</span>
                    </h3>
                </div>
                <div class="card-body py-3">
                    <div class="table-responsive">
                        <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                            <thead>
                                <tr class="fw-bolder text-muted">
                                    <th>{{ __('طريقة السداد') }}</th>
                                    <th class="text-center">{{ __('عدد العمليات') }}</th>
                                    <th class="text-end">{{ __('إجمالي المبلغ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $methods = [
                                        'cash' => __('نقدي (خزينة المركز)'),
                                        'bank_transfer' => __('تحويل بنكي'),
                                        'pos_card' => __('بطاقة شبكة / POS'),
                                        'cheque' => __('شيكات'),
                                        'other' => __('أخرى'),
                                    ];
                                @endphp
                                @foreach($methods as $key => $title)
                                    @php
                                        $row = $report['collections_by_method'][$key] ?? ['total' => 0.0, 'count' => 0];
                                    @endphp
                                    <tr>
                                        <td>
                                            <span class="text-dark fw-bold">{{ $title }}</span>
                                        </td>
                                        <td class="text-center">{{ $row['count'] }}</td>
                                        <td class="text-end fw-bold text-primary">{{ number_format($row['total'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
