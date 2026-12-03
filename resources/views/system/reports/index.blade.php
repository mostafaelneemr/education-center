@extends('system.layout')

@section('content')

    <div class="row mb-5">
        <div class="col-12">
            <h2 class="fw-bolder text-dark mb-1">
                <i class="fa fa-chart-pie text-primary me-2"></i> {{ __('مركز التقارير الموحد') }}
            </h2>
            <span class="text-muted fs-6">{{ __('تقارير تحليلية وتشغيلية موحدة وشاملة لكافة أقسام المركز التعليمي') }}</span>
        </div>
    </div>

    <!-- REPORT TILES GRID -->
    <div class="row g-5">
        <!-- 1. Student & Enrollment Report -->
        <div class="col-xl-4 col-md-6">
            <div class="card card-flush shadow-sm h-100 hover-elevate-up border-0">
                <div class="card-header pt-6">
                    <div class="card-title d-flex align-items-center">
                        <span class="symbol symbol-50px me-3">
                            <span class="symbol-label bg-light-primary">
                                <i class="fa fa-user-graduate fs-2x text-primary"></i>
                            </span>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="fw-bolder text-dark mb-0">{{ __('تقرير الطلاب والتسجيل') }}</h4>
                            <span class="text-muted fs-7">{{ __('Student & Enrollment Report') }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-2 pb-5">
                    <p class="text-gray-600 fs-7">
                        {{ __('كشوفات مفصلة ببيانات الطلاب، حالات القيد والتسجيل، التوزيع حسب الصفوف والمجموعات الدراسية وتواريخ القبول.') }}
                    </p>
                    <div class="d-flex gap-2 mt-4">
                        <a href="{{ route('system.reports.students') }}" class="btn btn-sm btn-primary flex-grow-1">
                            <i class="fa fa-eye me-1"></i> {{ __('فتح التقرير') }}
                        </a>
                        <a href="{{ route('system.reports.export', ['type' => 'students']) }}" class="btn btn-sm btn-light-success" title="{{ __('تصدير CSV') }}">
                            <i class="fa fa-file-csv"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Attendance & Daily Movement Report -->
        <div class="col-xl-4 col-md-6">
            <div class="card card-flush shadow-sm h-100 hover-elevate-up border-0">
                <div class="card-header pt-6">
                    <div class="card-title d-flex align-items-center">
                        <span class="symbol symbol-50px me-3">
                            <span class="symbol-label bg-light-success">
                                <i class="fa fa-calendar-check fs-2x text-success"></i>
                            </span>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="fw-bolder text-dark mb-0">{{ __('تقرير الحضور والغياب') }}</h4>
                            <span class="text-muted fs-7">{{ __('Attendance & Movements Report') }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-2 pb-5">
                    <p class="text-gray-600 fs-7">
                        {{ __('سجلات تفصيلية بالحضور والغياب اليومي والتأخير، أوقات الدخول والخروج ومدة البقاء ودرجات الحرارة.') }}
                    </p>
                    <div class="d-flex gap-2 mt-4">
                        <a href="{{ route('system.reports.attendance') }}" class="btn btn-sm btn-success flex-grow-1">
                            <i class="fa fa-eye me-1"></i> {{ __('فتح التقرير') }}
                        </a>
                        <a href="{{ route('system.reports.export', ['type' => 'attendance']) }}" class="btn btn-sm btn-light-success" title="{{ __('تصدير CSV') }}">
                            <i class="fa fa-file-csv"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Subscriptions & Packages Report -->
        <div class="col-xl-4 col-md-6">
            <div class="card card-flush shadow-sm h-100 hover-elevate-up border-0">
                <div class="card-header pt-6">
                    <div class="card-title d-flex align-items-center">
                        <span class="symbol symbol-50px me-3">
                            <span class="symbol-label bg-light-warning">
                                <i class="fa fa-cubes fs-2x text-warning"></i>
                            </span>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="fw-bolder text-dark mb-0">{{ __('تقرير الاشتراكات والباقات') }}</h4>
                            <span class="text-muted fs-7">{{ __('Subscriptions & Packages Report') }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-2 pb-5">
                    <p class="text-gray-600 fs-7">
                        {{ __('متابعة الاشتراكات السارية والمنتهية، باقات الساعات والحصص المتبقية، وتنبيهات الاقتراب من الانتهاء.') }}
                    </p>
                    <div class="d-flex gap-2 mt-4">
                        <a href="{{ route('system.reports.subscriptions') }}" class="btn btn-sm btn-warning flex-grow-1 text-white">
                            <i class="fa fa-eye me-1"></i> {{ __('فتح التقرير') }}
                        </a>
                        <a href="{{ route('system.reports.export', ['type' => 'subscriptions']) }}" class="btn btn-sm btn-light-success" title="{{ __('تصدير CSV') }}">
                            <i class="fa fa-file-csv"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Financial & Invoices Report -->
        <div class="col-xl-4 col-md-6">
            <div class="card card-flush shadow-sm h-100 hover-elevate-up border-0">
                <div class="card-header pt-6">
                    <div class="card-title d-flex align-items-center">
                        <span class="symbol symbol-50px me-3">
                            <span class="symbol-label bg-light-danger">
                                <i class="fa fa-file-invoice-dollar fs-2x text-danger"></i>
                            </span>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="fw-bolder text-dark mb-0">{{ __('تقرير الفواتير والذمم') }}</h4>
                            <span class="text-muted fs-7">{{ __('Financial & Invoices Report') }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-2 pb-5">
                    <p class="text-gray-600 fs-7">
                        {{ __('حصر الفواتير الصادرة والمسددة والمتأخرة، إجمالي المبالغ والخصومات والأرصدة المستحقة على أولياء الأمور.') }}
                    </p>
                    <div class="d-flex gap-2 mt-4">
                        <a href="{{ route('system.reports.invoices') }}" class="btn btn-sm btn-danger flex-grow-1">
                            <i class="fa fa-eye me-1"></i> {{ __('فتح التقرير') }}
                        </a>
                        <a href="{{ route('system.reports.export', ['type' => 'invoices']) }}" class="btn btn-sm btn-light-success" title="{{ __('تصدير CSV') }}">
                            <i class="fa fa-file-csv"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Collections & Payments Report -->
        <div class="col-xl-4 col-md-6">
            <div class="card card-flush shadow-sm h-100 hover-elevate-up border-0">
                <div class="card-header pt-6">
                    <div class="card-title d-flex align-items-center">
                        <span class="symbol symbol-50px me-3">
                            <span class="symbol-label bg-light-info">
                                <i class="fa fa-money-check-alt fs-2x text-info"></i>
                            </span>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="fw-bolder text-dark mb-0">{{ __('تقرير التحصيلات والمقبوضات') }}</h4>
                            <span class="text-muted fs-7">{{ __('Collections & Payments Report') }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-2 pb-5">
                    <p class="text-gray-600 fs-7">
                        {{ __('سجلات سندات القبض المعتمدة والمستردة، تفاصيل وسائل الدفع (نقدي، تحويل، شبكة) وتخصيصاتها.') }}
                    </p>
                    <div class="d-flex gap-2 mt-4">
                        <a href="{{ route('system.reports.payments') }}" class="btn btn-sm btn-info flex-grow-1 text-white">
                            <i class="fa fa-eye me-1"></i> {{ __('فتح التقرير') }}
                        </a>
                        <a href="{{ route('system.reports.export', ['type' => 'payments']) }}" class="btn btn-sm btn-light-success" title="{{ __('تصدير CSV') }}">
                            <i class="fa fa-file-csv"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Management Summary Report -->
        <div class="col-xl-4 col-md-6">
            <div class="card card-flush shadow-sm h-100 hover-elevate-up border-0">
                <div class="card-header pt-6">
                    <div class="card-title d-flex align-items-center">
                        <span class="symbol symbol-50px me-3">
                            <span class="symbol-label bg-light-dark">
                                <i class="fa fa-briefcase fs-2x text-dark"></i>
                            </span>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="fw-bolder text-dark mb-0">{{ __('الملخص التنفيذي للإدارة') }}</h4>
                            <span class="text-muted fs-7">{{ __('Executive Management Summary') }}</span>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-2 pb-5">
                    <p class="text-gray-600 fs-7">
                        {{ __('تقرير شامل ومكثف يلخص أداء المركز الأكاديمي والتشغيلي والمالي خلال فترة زمنية محددة ومطبوع للإدارة.') }}
                    </p>
                    <div class="d-flex gap-2 mt-4">
                        <a href="{{ route('system.reports.summary') }}" class="btn btn-sm btn-dark flex-grow-1">
                            <i class="fa fa-eye me-1"></i> {{ __('فتح الملخص') }}
                        </a>
                        <a href="{{ route('system.reports.export', ['type' => 'summary']) }}" class="btn btn-sm btn-light-success" title="{{ __('تصدير CSV') }}">
                            <i class="fa fa-file-csv"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
