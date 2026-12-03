@extends('system.layout')

@section('content')

    <div class="row mb-5">
        <div class="col-12 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h3 class="fw-bolder text-dark mb-1">
                    <i class="fa fa-user-graduate text-primary me-2"></i> {{ __('تقرير الطلاب والتسجيل الأكاديمي') }}
                </h3>
                <span class="text-muted fs-6">{{ __('بيانات الطلاب وحالات القيد والتوزيع الدراسي وتواريخ التسجيل') }}</span>
            </div>
            <div>
                <a href="{{ route('system.reports.export', array_merge(['type' => 'students'], request()->all())) }}" class="btn btn-sm btn-success fw-bolder">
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
            <div class="card bg-light-primary border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-primary fw-bolder fs-6 d-block mb-1">{{ __('إجمالي الطلاب بالمركز') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['total_students']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-light-success border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-success fw-bolder fs-6 d-block mb-1">{{ __('الطلاب المقيدون والنشطون') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['active_students']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-light-danger border-0 shadow-sm">
                <div class="card-body p-4">
                    <span class="text-danger fw-bolder fs-6 d-block mb-1">{{ __('منسحبون أو غير نشطين') }}</span>
                    <div class="fs-2hx fw-bolder text-dark">{{ number_format($summary['inactive_students']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-6 shadow-sm border-0">
        <div class="card-body p-4">
            <form action="{{ route('system.reports.students') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('بحث (الاسم / الكود / الهوية)') }}</label>
                    <input type="text" name="search" class="form-control form-control-solid" placeholder="{{ __('اكتب للبحث...') }}" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('حالة القيد') }}</label>
                    <select name="status" class="form-select form-control-solid">
                        <option value="">{{ __('الكل') }}</option>
                        <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>{{ __('نشط') }}</option>
                        <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>{{ __('غير نشط') }}</option>
                        <option value="withdrawn" {{ ($filters['status'] ?? '') === 'withdrawn' ? 'selected' : '' }}>{{ __('منسحب') }}</option>
                        <option value="suspended" {{ ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' }}>{{ __('معلق') }}</option>
                    </select>
                </div>
                @if(isset($studyGroups) && $studyGroups->isNotEmpty())
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('المجموعة الدراسية') }}</label>
                    <select name="study_group_id" class="form-select form-control-solid">
                        <option value="">{{ __('كافة المجموعات') }}</option>
                        @foreach($studyGroups as $sg)
                            <option value="{{ $sg->id }}" {{ ($filters['study_group_id'] ?? '') == $sg->id ? 'selected' : '' }}>{{ $sg->name_ar ?: $sg->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                @else
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('الفصل الدراسي') }}</label>
                    <select name="classroom_id" class="form-select form-control-solid">
                        <option value="">{{ __('كافة الفصول') }}</option>
                        @foreach($classrooms as $c)
                            <option value="{{ $c->id }}" {{ ($filters['classroom_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name_ar ?: $c->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('تاريخ القبول من') }}</label>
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
                    <a href="{{ route('system.reports.students') }}" class="btn btn-light" title="{{ __('إعادة تعيين') }}">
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
                    <h5 class="text-muted fw-bold">{{ __('لا توجد سجلات مطابقة للبحث أو الفلترة المحددة') }}</h5>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                        <thead>
                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0 bg-light">
                                <th class="ps-4">{{ __('كود الطالب') }}</th>
                                <th>{{ __('اسم الطالب') }}</th>
                                <th>{{ __('الجنس') }}</th>
                                <th>{{ __('تاريخ الميلاد') }}</th>
                                <th>{{ __('المجموعات / الفصل') }}</th>
                                <th>{{ __('الصف / العام') }}</th>
                                <th>{{ __('تاريخ القبول') }}</th>
                                <th>{{ __('ولي الأمر الأساسي') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th class="text-end pe-4">{{ __('إجراء') }}</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 fw-bold">
                            @foreach($records as $student)
                                @php
                                    $activeEnrollment = $student->enrollments->where('status', 'active')->first() ?? $student->enrollments->first();
                                    $activeGroups = $student->groupEnrollments->filter(fn ($ge) => $ge->group);
                                    $primaryGuardian = $student->guardians->first();
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge badge-light-dark fw-bolder">{{ $student->student_code }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="symbol symbol-35px me-3">
                                                <img src="{{ $student->photo_asset }}" alt="{{ $student->full_name }}" class="rounded-circle" />
                                            </div>
                                            <div class="d-flex flex-column">
                                                <a href="{{ route('system.center.students.show', $student->id) }}" class="text-dark text-hover-primary fw-bolder mb-1">{{ $student->full_name }}</a>
                                                <span class="text-muted fs-8">{{ $student->national_id_or_birth_cert_no }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ __($student->gender) }}</td>
                                    <td>
                                        <div>{{ $student->dob?->format('Y-m-d') ?? '--' }}</div>
                                        <span class="text-muted fs-8">{{ $student->age_formatted }}</span>
                                    </td>
                                    <td>
                                        @if($activeGroups->isNotEmpty())
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($activeGroups as $ge)
                                                    <a href="{{ route('system.center.groups.show', $ge->study_group_id) }}" class="badge badge-light-primary text-hover-primary">{{ $ge->group->name_ar }}</a>
                                                @endforeach
                                            </div>
                                        @else
                                            {{ $activeEnrollment?->classroom?->name ?? '--' }}
                                        @endif
                                    </td>
                                    <td>{{ $student->gradeLevel?->name_ar ?? ($activeEnrollment?->academicYear?->name ?? '--') }}</td>
                                    <td>{{ $student->admission_date?->format('Y-m-d') ?? '--' }}</td>
                                    <td>
                                        @if($primaryGuardian)
                                            <div>
                                                <a href="{{ route('system.guardian.show', $primaryGuardian->id) }}" class="text-gray-800 text-hover-primary">{{ $primaryGuardian->full_name }}</a>
                                            </div>
                                            <span class="text-muted fs-8" dir="ltr">{{ $primaryGuardian->phone_primary ?: $primaryGuardian->mobile }}</span>
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($student->status === 'active' || $student->status === 'registered')
                                            <span class="badge badge-light-success">{{ __('نشط') }}</span>
                                        @elseif($student->status === 'withdrawn')
                                            <span class="badge badge-light-danger">{{ __('منسحب') }}</span>
                                        @elseif($student->status === 'suspended')
                                            <span class="badge badge-light-warning">{{ __('معلق') }}</span>
                                        @else
                                            <span class="badge badge-light-secondary">{{ __($student->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('system.center.students.show', $student->id) }}" class="btn btn-sm btn-icon btn-light-primary" title="{{ __('الملف الشخصي') }}">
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
