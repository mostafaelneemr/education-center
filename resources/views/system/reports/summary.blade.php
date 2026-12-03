@extends('system.layout')

@section('content')

    <div class="row mb-5 d-print-none">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h3 class="fw-bolder text-dark mb-1">
                    <i class="fa fa-briefcase text-dark me-2"></i> {{ __('تقرير الملخص التنفيذي للإدارة') }}
                </h3>
                <span class="text-muted fs-6">{{ __('ملخص إداري متكامل يجمع الأداء الأكاديمي، الحضور، الاشتراكات والمؤشرات المالية') }}</span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" onclick="window.print()" class="btn btn-sm btn-dark fw-bolder">
                    <i class="fa fa-print me-1"></i> {{ __('طباعة التقرير') }}
                </button>
                <a href="{{ route('system.reports.export', array_merge(['type' => 'summary'], request()->all())) }}" class="btn btn-sm btn-success fw-bolder">
                    <i class="fa fa-file-csv me-1"></i> {{ __('تصدير CSV') }}
                </a>
                <a href="{{ route('system.reports.index') }}" class="btn btn-sm btn-light fw-bolder">
                    <i class="fa fa-arrow-right me-1"></i> {{ __('العودة') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Filters Card (Hidden in Print) -->
    <div class="card mb-6 shadow-sm border-0 d-print-none">
        <div class="card-body p-4">
            <form action="{{ route('system.reports.summary') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('فترة التقرير من تاريخ') }}</label>
                    <input type="date" name="date_from" class="form-control form-control-solid" value="{{ $period['from_date'] }}">
                </div>
                <div class="col-md-5">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ') }}</label>
                    <input type="date" name="date_to" class="form-control form-control-solid" value="{{ $period['to_date'] }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="fa fa-filter me-1"></i> {{ __('تحديث') }}
                    </button>
                    <a href="{{ route('system.reports.summary') }}" class="btn btn-light" title="{{ __('إعادة تعيين') }}">
                        <i class="fa fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Executive Summary Report Card (Printable) -->
    <div class="card shadow-sm border-0 mb-6">
        <div class="card-body p-8">
            <!-- Header for Print & Display -->
            <div class="d-flex justify-content-between align-items-start border-bottom pb-6 mb-6">
                <div>
                    <h2 class="fw-bolder text-dark mb-1">{{ \App\Support\CenterProfile::centerName() ?: brand_name() }}</h2>
                    <h4 class="text-primary fw-bold mb-2">{{ __('تقرير الملخص التنفيذي والإداري الشامل') }}</h4>
                    <div class="text-muted fs-7">
                        <span><i class="fa fa-calendar-alt me-1"></i> {{ __('فترة التقرير:') }} <strong>{{ $period['from_date'] }}</strong> {{ __('إلى') }} <strong>{{ $period['to_date'] }}</strong></span>
                    </div>
                </div>
                <div class="text-end">
                    <div class="badge badge-light-primary fs-7 mb-2">{{ __('نسخة إدارية معتمدة') }}</div>
                    <div class="text-muted fs-8">{{ __('تاريخ الاستخراج:') }} {{ now()->format('Y-m-d H:i') }}</div>
                </div>
            </div>

            <!-- 1. Academic & Student Performance -->
            <div class="mb-8">
                <h5 class="fw-bolder text-dark mb-4 border-start border-4 border-primary ps-3">
                    {{ __('أولاً: الأداء الأكاديمي وحركة الطلاب') }}
                </h5>
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('الطلاب المقيدون حالياً') }}</span>
                            <span class="fs-2x fw-bolder text-dark">{{ number_format($academic['total_enrolled']) }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('تسجيلات جديدة خلال الفترة') }}</span>
                            <span class="fs-2x fw-bolder text-success">+{{ number_format($academic['new_enrollments']) }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('منسحبون أو غير نشطين') }}</span>
                            <span class="fs-2x fw-bolder text-danger">{{ number_format($academic['withdrawn_students']) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Attendance & Operations -->
            <div class="mb-8">
                <h5 class="fw-bolder text-dark mb-4 border-start border-4 border-success ps-3">
                    {{ __('ثانياً: الحضور والانتظام التشغيلي') }}
                </h5>
                <div class="row g-4">
                    <div class="col-md-3">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('إجمالي أيام الحضور المسجلة') }}</span>
                            <span class="fs-2x fw-bolder text-dark">{{ number_format($attendance['total_records']) }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('أيام الحضور الفعلي') }}</span>
                            <span class="fs-2x fw-bolder text-success">{{ number_format($attendance['present_days']) }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('أيام الغياب بمختلف أنواعه') }}</span>
                            <span class="fs-2x fw-bolder text-danger">{{ number_format($attendance['absent_days']) }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('نسبة الحضور الإجمالية') }}</span>
                            <span class="fs-2x fw-bolder text-primary">{{ $attendance['attendance_rate'] }}%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Subscriptions & Packages -->
            <div class="mb-8">
                <h5 class="fw-bolder text-dark mb-4 border-start border-4 border-warning ps-3">
                    {{ __('ثالثاً: الاشتراكات والباقات التعليمية') }}
                </h5>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('إجمالي الاشتراكات النشطة والسارية') }}</span>
                            <span class="fs-2x fw-bolder text-dark">{{ number_format($subscriptions['active_subscriptions']) }}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-4 bg-light">
                            <span class="text-muted fs-7 fw-bold d-block mb-1">{{ __('اشتراكات بدأت خلال الفترة') }}</span>
                            <span class="fs-2x fw-bolder text-warning">{{ number_format($subscriptions['new_subscriptions']) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Financial Performance & Receivables -->
            <div class="mb-6">
                <h5 class="fw-bolder text-dark mb-4 border-start border-4 border-danger ps-3">
                    {{ __('رابعاً: الموقف المالي والتحصيلات') }}
                </h5>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle fs-6 gy-4 mb-0">
                        <thead class="bg-light">
                            <tr class="fw-bolder text-muted">
                                <th>{{ __('المؤشر المالي') }}</th>
                                <th class="text-end">{{ __('القيمة المعتمدة') }} ({{ __(center_currency()) }})</th>
                                <th>{{ __('الملاحظات والتوضيحات') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold">{{ __('إجمالي الفواتير الصادرة بالفترة') }}</td>
                                <td class="text-end fw-bolder text-dark">{{ number_format($financial['total_invoiced'], 2) }}</td>
                                <td class="text-muted fs-8">{{ __('كافة الفواتير الصادرة باستثناء الفواتير الملغاة أو الباطلة.') }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-success">{{ __('إجمالي المقبوضات والتحصيلات') }}</td>
                                <td class="text-end fw-bolder text-success">{{ number_format($financial['total_collected'], 2) }}</td>
                                <td class="text-muted fs-8">{{ __('سندات القبض المكتملة فعلياً سواء كانت نقدية أو بنكية أو شبكة.') }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-danger">{{ __('إجمالي الذمم والديون المستحقة') }}</td>
                                <td class="text-end fw-bolder text-danger">{{ number_format($financial['total_outstanding'], 2) }}</td>
                                <td class="text-muted fs-8">{{ __('الأرصدة المتبقية غير المسددة على كافة الفواتير القائمة للنظام.') }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-warning">{{ __('المبالغ المستردة أو المعكوسة') }}</td>
                                <td class="text-end fw-bolder text-warning">{{ number_format($financial['total_refunded'], 2) }}</td>
                                <td class="text-muted fs-8">{{ __('السندات التي تم إلغاؤها أو إرجاع قيمتها لأولياء الأمور.') }}</td>
                            </tr>
                            <tr class="bg-light">
                                <td class="fw-bolder">{{ __('معدل كفاءة التحصيل (Collection Rate)') }}</td>
                                <td class="text-end fw-bolder text-primary fs-5">{{ $financial['collection_rate'] }}%</td>
                                <td class="text-muted fs-8">{{ __('نسبة المتحصلات المكتملة مقارنة بإجمالي المبالغ المفوترة.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Signature & Audit Footer -->
            <div class="row mt-12 pt-8 border-top">
                <div class="col-4 text-center">
                    <span class="text-muted fs-7 d-block mb-8">{{ __('إعداد الموظف المختص') }}</span>
                    <div class="fw-bold text-dark">{{ auth('user')->user()?->name ?? 'System Staff' }}</div>
                </div>
                <div class="col-4 text-center">
                    <span class="text-muted fs-7 d-block mb-8">{{ __('تدقيق الحسابات والعمليات') }}</span>
                    <div class="text-muted">_____________________</div>
                </div>
                <div class="col-4 text-center">
                    <span class="text-muted fs-7 d-block mb-8">{{ __('اعتماد المدير العام') }}</span>
                    <div class="text-muted">_____________________</div>
                </div>
            </div>
        </div>
    </div>

@endsection
