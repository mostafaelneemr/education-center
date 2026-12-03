@extends('system.layout')

@section('content')

    <!-- Top Dashboard Header & Filters -->
    <div class="row mb-5">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h2 class="fw-bolder text-dark mb-1">
                    <i class="fa fa-tachometer-alt text-primary me-2"></i> {{ __('لوحة المؤشرات والقيادة') }}
                </h2>
                <span class="text-muted fs-6">{{ __('مؤشرات الأداء الحية للطلاب، الحضور والغياب، الاشتراكات والوضع المالي') }}</span>
            </div>
            <div>
                <a href="{{ route('system.reports.index') }}" class="btn btn-sm btn-light-primary fw-bolder me-2">
                    <i class="fa fa-chart-line me-1"></i> {{ __('مركز التقارير الموحد') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card mb-6 shadow-sm border-0">
        <div class="card-body p-4">
            <form action="{{ route('system.dashboard') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('تاريخ الحضور اليومي') }}</label>
                    <input type="date" name="date" class="form-control form-control-solid" value="{{ $filters['date'] }}">
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('من تاريخ (الفترة)') }}</label>
                    <input type="date" name="from_date" class="form-control form-control-solid" value="{{ $filters['from_date'] }}">
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ (الفترة)') }}</label>
                    <input type="date" name="to_date" class="form-control form-control-solid" value="{{ $filters['to_date'] }}">
                </div>
                <div class="col-lg-3 col-md-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="fa fa-filter me-1"></i> {{ __('تحديث المؤشرات') }}
                    </button>
                    <a href="{{ route('system.dashboard') }}" class="btn btn-light" title="{{ __('إعادة تعيين') }}">
                        <i class="fa fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- 1. SECTION: STUDENT & ENROLLMENT OVERVIEW (الطلاب والتسجيل) -->
    @if(!empty($metrics['students']))
    <div class="mb-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="fw-bolder text-dark mb-0">
                <i class="fa fa-child text-primary me-2"></i> {{ __('مؤشرات الطلاب والتسجيل الأكاديمي') }}
            </h4>
            <a href="{{ route('system.reports.students') }}" class="text-primary fs-7 fw-bold">
                {{ __('عرض تقرير الطلاب الكامل') }} &rarr;
            </a>
        </div>
        <div class="row g-4">
            <!-- Active Students -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-primary border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-primary fw-bolder fs-6">{{ __('الطلاب المقيدون حالياً') }}</span>
                            <span class="badge badge-light-primary"><i class="fa fa-user-check text-primary"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-dark mb-1">{{ number_format($metrics['students']['total_active_students']) }}</div>
                        <span class="text-muted fs-7">{{ __('إجمالي المسجلين فعلياً في المجموعات') }}</span>
                    </div>
                </div>
            </div>
            <!-- New Enrollments -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-success border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-success fw-bolder fs-6">{{ __('تسجيلات جديدة بالفترة') }}</span>
                            <span class="badge badge-light-success"><i class="fa fa-user-plus text-success"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-dark mb-1">+{{ number_format($metrics['students']['new_enrollments']) }}</div>
                        <span class="text-muted fs-7">{{ __('خلال النطاق الزمني المحدد') }}</span>
                    </div>
                </div>
            </div>
            <!-- Withdrawn / Inactive -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-danger border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-danger fw-bolder fs-6">{{ __('منسحبون أو غير نشطين') }}</span>
                            <span class="badge badge-light-danger"><i class="fa fa-user-slash text-danger"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-dark mb-1">{{ number_format($metrics['students']['withdrawn_students']) }}</div>
                        <span class="text-muted fs-7">{{ __('حالات الانسحاب أو التجميد') }}</span>
                    </div>
                </div>
            </div>
            <!-- Total System Children -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-info border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-info fw-bolder fs-6">{{ __('إجمالي قاعدة بيانات الطلاب') }}</span>
                            <span class="badge badge-light-info"><i class="fa fa-database text-info"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-dark mb-1">{{ number_format($metrics['students']['total_children_count']) }}</div>
                        <span class="text-muted fs-7">{{ __('كافة السجلات التاريخية للطلاب') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- 2. SECTION: ATTENDANCE OVERVIEW (الحضور والغياب والتحركات) -->
    @if(!empty($metrics['attendance']))
    <div class="mb-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="fw-bolder text-dark mb-0">
                <i class="fa fa-calendar-check text-success me-2"></i> {{ __('مؤشرات الحضور اليومي') }} ({{ $metrics['attendance']['date'] }})
            </h4>
            <a href="{{ route('system.reports.attendance', ['date_from' => $metrics['attendance']['date'], 'date_to' => $metrics['attendance']['date']]) }}" class="text-primary fs-7 fw-bold">
                {{ __('عرض سجلات الحضور المفصلة') }} &rarr;
            </a>
        </div>
        <div class="row g-4">
            <!-- Present Students -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-success">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted fw-bold fs-7">{{ __('إجمالي الحاضرين') }}</span>
                            <span class="badge badge-light-success fw-bolder">{{ $metrics['attendance']['attendance_rate'] }}%</span>
                        </div>
                        <div class="fs-2hx fw-bolder text-success">{{ number_format($metrics['attendance']['total_present']) }}</div>
                        <div class="text-muted fs-8 mt-2">
                            <span><i class="fa fa-check text-success me-1"></i> {{ __('في الموعد:') }} {{ $metrics['attendance']['present_on_time'] }}</span>
                            <span class="ms-3"><i class="fa fa-clock text-warning me-1"></i> {{ __('متأخر:') }} {{ $metrics['attendance']['late_count'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Absent Students -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-danger">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted fw-bold fs-7">{{ __('إجمالي الغائبين') }}</span>
                            <span class="badge badge-light-danger"><i class="fa fa-user-times text-danger"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-danger">{{ number_format($metrics['attendance']['total_absent']) }}</div>
                        <div class="text-muted fs-8 mt-2">
                            <span><i class="fa fa-info-circle text-muted me-1"></i> {{ __('بعذر:') }} {{ $metrics['attendance']['excused_count'] }}</span>
                            <span class="ms-3"><i class="fa fa-medkit text-danger me-1"></i> {{ __('مرض:') }} {{ $metrics['attendance']['sick_count'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Check-ins / Check-outs -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-primary">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted fw-bold fs-7">{{ __('حركات الدخول / الخروج') }}</span>
                            <span class="badge badge-light-primary"><i class="fa fa-exchange-alt text-primary"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-primary">
                            {{ $metrics['attendance']['check_ins_count'] }} <span class="fs-5 text-muted fw-normal">/ {{ $metrics['attendance']['check_outs_count'] }}</span>
                        </div>
                        <div class="text-muted fs-8 mt-2">
                            <span>{{ __('تسجيل حضور فعلي / مغادرة موثقة') }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Handovers / Pickups -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-warning">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted fw-bold fs-7">{{ __('عمليات الاستلام الموثقة') }}</span>
                            <span class="badge badge-light-warning"><i class="fa fa-handshake text-warning"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-warning">{{ number_format($metrics['attendance']['handover_count']) }}</div>
                        <div class="text-muted fs-8 mt-2">
                            <span>{{ __('تسليم للأولياء والمفوضين المعتمدين') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- CHARTS SECTION: ATTENDANCE & ENROLLMENT TRENDS -->
    <div class="row g-4 mb-6">
        @if(!empty($metrics['attendance']['daily_trends']))
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header border-0 pt-4 pb-0">
                    <h5 class="card-title fw-bolder text-dark mb-0">
                        <i class="fa fa-chart-line text-success me-2"></i> {{ __('اتجاه الحضور لآخر 7 أيام عمل') }}
                    </h5>
                </div>
                <div class="card-body pt-2">
                    <div id="chart_attendance_trend" style="height: 280px;"></div>
                </div>
            </div>
        </div>
        @endif

        @if(!empty($metrics['students']['enrollment_trends']))
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header border-0 pt-4 pb-0">
                    <h5 class="card-title fw-bolder text-dark mb-0">
                        <i class="fa fa-chart-bar text-primary me-2"></i> {{ __('حركة التسجيلات الشهرية (آخر 6 أشهر)') }}
                    </h5>
                </div>
                <div class="card-body pt-2">
                    <div id="chart_enrollment_trend" style="height: 280px;"></div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- 3. SECTION: SUBSCRIPTION & PACKAGE OVERVIEW (الاشتراكات والباقات) -->
    @if(!empty($metrics['subscriptions']))
    <div class="mb-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="fw-bolder text-dark mb-0">
                <i class="fa fa-cubes text-warning me-2"></i> {{ __('مؤشرات الاشتراكات والباقات') }}
            </h4>
            <a href="{{ route('system.reports.subscriptions') }}" class="text-primary fs-7 fw-bold">
                {{ __('عرض تقرير الاشتراكات المفصل') }} &rarr;
            </a>
        </div>
        <div class="row g-4">
            <!-- Active Subscriptions -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-success border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-success fw-bolder fs-6">{{ __('الاشتراكات السارية') }}</span>
                            <span class="badge badge-light-success"><i class="fa fa-check-circle text-success"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-dark mb-1">{{ number_format($metrics['subscriptions']['active_subscriptions']) }}</div>
                        <span class="text-muted fs-7">{{ __('اشتراكات نشطة لم تنته صلاحيتها') }}</span>
                    </div>
                </div>
            </div>
            <!-- Expiring Soon -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-warning border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-warning fw-bolder fs-6">{{ __('تنتهي خلال 7 أيام') }}</span>
                            <span class="badge badge-light-warning"><i class="fa fa-hourglass-half text-warning"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-warning mb-1">{{ number_format($metrics['subscriptions']['expiring_soon']) }}</div>
                        <span class="text-muted fs-7">{{ __('تتطلب المتابعة للتجديد') }}</span>
                    </div>
                </div>
            </div>
            <!-- Expired -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-danger border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-danger fw-bolder fs-6">{{ __('اشتراكات منتهية') }}</span>
                            <span class="badge badge-light-danger"><i class="fa fa-calendar-times text-danger"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-danger mb-1">{{ number_format($metrics['subscriptions']['expired_subscriptions']) }}</div>
                        <span class="text-muted fs-7">{{ __('انتهت فترة اشتراكها ولم تجدد') }}</span>
                    </div>
                </div>
            </div>
            <!-- Suspended or Low Balance -->
            <div class="col-xl-3 col-sm-6">
                <div class="card bg-light-info border-0 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-info fw-bolder fs-6">{{ __('باقات قيد النفاد / مجمدة') }}</span>
                            <span class="badge badge-light-info"><i class="fa fa-pause-circle text-info"></i></span>
                        </div>
                        <div class="fs-2hx fw-bolder text-info mb-1">
                            {{ $metrics['subscriptions']['low_balance_packages'] }}
                            <span class="fs-5 text-muted fw-normal">({{ $metrics['subscriptions']['suspended_subscriptions'] }} {{ __('معلق') }})</span>
                        </div>
                        <span class="text-muted fs-7">{{ __('رصيد الساعات/الحصص ≤ وحدتين') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- 4. SECTION: FINANCIAL OVERVIEW (المؤشرات المالية والتحصيلات) -->
    @if(!empty($metrics['finance']))
    <div class="mb-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="fw-bolder text-dark mb-0">
                <i class="fa fa-file-invoice-dollar text-primary me-2"></i> {{ __('المؤشرات المالية والتحصيلات المعتمدة') }}
            </h4>
            <a href="{{ route('system.finance.reports') }}" class="text-primary fs-7 fw-bold">
                {{ __('عرض تقرير المالية التفصيلي') }} &rarr;
            </a>
        </div>
        <div class="row g-4">
            <!-- Total Invoiced -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-primary">
                        <span class="text-muted fw-bold fs-7 d-block mb-1">{{ __('إجمالي الفواتير الصادرة') }}</span>
                        <div class="fs-2hx fw-bolder text-dark">{{ number_format($metrics['finance']['total_invoiced'], 2) }} <span class="fs-6 text-muted">{{ __(center_currency()) }}</span></div>
                        <div class="text-muted fs-8 mt-2">{{ __('عدد الفواتير الصادرة:') }} {{ $metrics['finance']['invoices_count'] }}</div>
                    </div>
                </div>
            </div>
            <!-- Total Collected -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-success">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted fw-bold fs-7">{{ __('إجمالي المتحصلات الفعلية') }}</span>
                            <span class="badge badge-light-success fw-bolder">{{ $metrics['finance']['collection_rate'] }}%</span>
                        </div>
                        <div class="fs-2hx fw-bolder text-success">{{ number_format($metrics['finance']['total_collected'], 2) }} <span class="fs-6 text-muted">{{ __(center_currency()) }}</span></div>
                        <div class="text-muted fs-8 mt-2">{{ __('سندات القبض المكتملة:') }} {{ $metrics['finance']['payments_count'] }}</div>
                    </div>
                </div>
            </div>
            <!-- Outstanding Balance Due -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-danger">
                        <span class="text-muted fw-bold fs-7 d-block mb-1">{{ __('إجمالي الذمم المستحقة') }}</span>
                        <div class="fs-2hx fw-bolder text-danger">{{ number_format($metrics['finance']['total_outstanding'], 2) }} <span class="fs-6 text-muted">{{ __(center_currency()) }}</span></div>
                        <div class="text-muted fs-8 mt-2">{{ __('الأرصدة المتبقية على الفواتير القائمة') }}</div>
                    </div>
                </div>
            </div>
            <!-- Overdue Invoices -->
            <div class="col-xl-3 col-sm-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4 border-start border-4 border-warning">
                        <span class="text-muted fw-bold fs-7 d-block mb-1">{{ __('فواتير متأخرة عن موعدها') }}</span>
                        <div class="fs-2hx fw-bolder text-warning">{{ number_format($metrics['finance']['overdue_balance'], 2) }} <span class="fs-6 text-muted">{{ __(center_currency()) }}</span></div>
                        <div class="text-muted fs-8 mt-2">
                            <span><i class="fa fa-exclamation-triangle text-warning me-1"></i> {{ __('عدد الفواتير المتأخرة:') }} {{ $metrics['finance']['overdue_count'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($metrics['finance']['collection_trends']))
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header border-0 pt-4 pb-0">
                        <h5 class="card-title fw-bolder text-dark mb-0">
                            <i class="fa fa-money-bill-wave text-success me-2"></i> {{ __('اتجاه التحصيلات النقدية الشهرية (آخر 6 أشهر)') }}
                        </h5>
                    </div>
                    <div class="card-body pt-2">
                        <div id="chart_collection_trend" style="height: 260px;"></div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- 5. SECTION: OPERATIONAL ALERTS & ACTION CENTER (التنبيهات التشغيلية الحية) -->
    <div class="row g-4 mb-6">
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header border-0 pt-4">
                    <h5 class="card-title fw-bolder text-dark mb-0">
                        <i class="fa fa-bell text-warning me-2"></i> {{ __('التنبيهات التشغيلية والإدارية العاجلة') }}
                    </h5>
                </div>
                <div class="card-body pt-2">
                    @if(empty($metrics['alerts']))
                        <div class="text-center py-8">
                            <i class="fa fa-check-circle text-success fs-2x mb-3"></i>
                            <div class="text-muted fw-bold">{{ __('لا توجد تنبيهات تشغيلية معلقة حالياً. جميع العمليات تسير بشكل منتظم!') }}</div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle table-row-dashed fs-7 gy-3">
                                <thead>
                                    <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0">
                                        <th>{{ __('النوع') }}</th>
                                        <th>{{ __('التفاصيل') }}</th>
                                        <th>{{ __('القيمة / الحالة') }}</th>
                                        <th class="text-end">{{ __('الإجراء') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($metrics['alerts'] as $alert)
                                        <tr>
                                            <td>
                                                <span class="badge badge-light-{{ $alert['type'] }} fw-bolder">{{ $alert['title'] }}</span>
                                            </td>
                                            <td>
                                                <div class="text-dark fw-bold">{{ $alert['description'] }}</div>
                                                <span class="text-muted fs-8">{{ $alert['date'] }}</span>
                                            </td>
                                            <td>
                                                <span class="fw-bolder text-{{ $alert['type'] }}">{{ $alert['badge'] }}</span>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ $alert['link'] }}" class="btn btn-sm btn-light-primary py-1 px-3">
                                                    {{ __('معاينة') }} <i class="fa fa-arrow-left ms-1"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Attendance Breakdown by Classroom -->
        @if(!empty($metrics['attendance']['classroom_attendance']) && $metrics['attendance']['classroom_attendance']->count() > 0)
        <div class="col-xl-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header border-0 pt-4">
                    <h5 class="card-title fw-bolder text-dark mb-0">
                        <i class="fa fa-school text-primary me-2"></i> {{ __('حالة الحضور حسب الفصول اليوم') }}
                    </h5>
                </div>
                <div class="card-body pt-2">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-7 gy-3">
                            <thead>
                                <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0">
                                    <th>{{ __('الفصل') }}</th>
                                    <th>{{ __('المقيدون') }}</th>
                                    <th>{{ __('الحاضرون') }}</th>
                                    <th>{{ __('الغياب') }}</th>
                                    <th class="text-end">{{ __('نسبة الحضور') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($metrics['attendance']['classroom_attendance'] as $c)
                                    <tr>
                                        <td class="fw-bold text-dark">{{ $c['name'] }}</td>
                                        <td>{{ $c['enrolled'] }}</td>
                                        <td><span class="text-success fw-bold">{{ $c['present'] }}</span></td>
                                        <td><span class="text-danger fw-bold">{{ $c['absent'] }}</span></td>
                                        <td class="text-end">
                                            <div class="d-flex align-items-center justify-content-end gap-2">
                                                <span class="fw-bolder">{{ $c['rate'] }}%</span>
                                                <div class="progress w-60px h-6px">
                                                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $c['rate'] }}%"></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

@endsection

@section('footer')
    <!-- APEXCHARTS INITIALIZATION SCRIPT -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof ApexCharts === 'undefined') {
                return;
            }

            // 1. اتجاه الحضور لآخر 7 أيام
            @if(!empty($metrics['attendance']['daily_trends']))
            var attendanceEl = document.getElementById('chart_attendance_trend');
            if (attendanceEl) {
                var attendanceOptions = {
                    series: [
                        {
                            name: "{{ __('الحاضرون') }}",
                            data: @json($metrics['attendance']['daily_trends']['present'])
                        },
                        {
                            name: "{{ __('الغياب') }}",
                            data: @json($metrics['attendance']['daily_trends']['absent'])
                        }
                    ],
                    chart: {
                        type: 'area',
                        height: 280,
                        toolbar: { show: false },
                        fontFamily: 'DINNextLTW23, Inter, sans-serif'
                    },
                    colors: ['#50cd89', '#f1416c'],
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 2 },
                    xaxis: {
                        categories: @json($metrics['attendance']['daily_trends']['labels']),
                        axisBorder: { show: false }
                    },
                    tooltip: {
                        y: {
                            formatter: function (val) {
                                return val + " {{ __('طالب') }}";
                            }
                        }
                    }
                };
                var attendanceChart = new ApexCharts(attendanceEl, attendanceOptions);
                attendanceChart.render();
            }
            @endif

            // 2. حركة التسجيلات الشهرية
            @if(!empty($metrics['students']['enrollment_trends']))
            var enrollmentEl = document.getElementById('chart_enrollment_trend');
            if (enrollmentEl) {
                var enrollmentOptions = {
                    series: [{
                        name: "{{ __('تسجيل جديد') }}",
                        data: @json($metrics['students']['enrollment_trends']['data'])
                    }],
                    chart: {
                        type: 'bar',
                        height: 280,
                        toolbar: { show: false },
                        fontFamily: 'DINNextLTW23, Inter, sans-serif'
                    },
                    colors: ['#009ef7'],
                    plotOptions: {
                        bar: {
                            borderRadius: 4,
                            columnWidth: '45%'
                        }
                    },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: @json($metrics['students']['enrollment_trends']['labels']),
                        axisBorder: { show: false }
                    },
                    tooltip: {
                        y: {
                            formatter: function (val) {
                                return val + " {{ __('طالب') }}";
                            }
                        }
                    }
                };
                var enrollmentChart = new ApexCharts(enrollmentEl, enrollmentOptions);
                enrollmentChart.render();
            }
            @endif

            // 3. التحصيلات الشهرية
            @if(!empty($metrics['finance']['collection_trends']))
            var collectionEl = document.getElementById('chart_collection_trend');
            if (collectionEl) {
                var collectionOptions = {
                    series: [{
                        name: "{{ __('المتحصلات') }} ({{ __(center_currency()) }})",
                        data: @json($metrics['finance']['collection_trends']['data'])
                    }],
                    chart: {
                        type: 'bar',
                        height: 260,
                        toolbar: { show: false },
                        fontFamily: 'DINNextLTW23, Inter, sans-serif'
                    },
                    colors: ['#50cd89'],
                    plotOptions: {
                        bar: {
                            borderRadius: 4,
                            columnWidth: '35%'
                        }
                    },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: @json($metrics['finance']['collection_trends']['labels']),
                        axisBorder: { show: false }
                    },
                    tooltip: {
                        y: {
                            formatter: function (val) {
                                return val.toLocaleString() + " {{ __(center_currency()) }}";
                            }
                        }
                    }
                };
                var collectionChart = new ApexCharts(collectionEl, collectionOptions);
                collectionChart.render();
            }
            @endif
        });
    </script>
@endsection
