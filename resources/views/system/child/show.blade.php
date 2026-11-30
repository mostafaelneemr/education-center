@extends('system.layout')

@section('content')

    <div class="row g-5 g-xl-8">
        <!--begin::Child Profile Summary Card-->
        <div class="col-xl-4">
            <div class="card card-flush h-xl-100">
                <div class="card-body pt-9 text-center">
                    <!-- Avatar -->
                    <div class="symbol symbol-100px symbol-circle mb-5 border border-3 border-white shadow">
                        <img src="{{ $result->photo_asset }}" alt="{{ $result->full_name }}" style="object-fit: cover;" />
                    </div>

                    <!-- Name & Subtitle -->
                    <h3 class="fs-2 text-gray-900 fw-bolder mb-1">{{ $result->full_name_ar }}</h3>
                    @if($result->full_name_en && $result->full_name_en !== $result->full_name_ar)
                        <div class="fs-6 fw-bold text-gray-500 mb-3">{{ $result->full_name_en }}</div>
                    @endif

                    <!-- Status & Blood Type Badges -->
                    <div class="mb-5 d-flex justify-content-center gap-2 flex-wrap">
                        @php
                            $statusClasses = [
                                'inquiry'    => 'badge-light-warning',
                                'registered' => 'badge-light-primary',
                                'enrolled'   => 'badge-light-success',
                                'suspended'  => 'badge-light-danger',
                                'graduated'  => 'badge-light-info',
                                'withdrawn'  => 'badge-light-dark',
                            ];
                        @endphp
                        <span class="badge {{ $statusClasses[$result->status] ?? 'badge-light-primary' }} fs-7 fw-bolder">
                            {{ __(ucfirst($result->status)) }}
                        </span>

                        <span class="badge badge-light-danger fs-7 fw-bolder">
                            <i class="fa fa-tint text-danger me-1"></i>{{ __($result->blood_type) }}
                        </span>

                        @if($result->gender === 'male')
                            <span class="badge badge-light-primary fs-7"><i class="fa fa-mars me-1"></i>{{ __('Male') }}</span>
                        @else
                            <span class="badge badge-light-danger fs-7"><i class="fa fa-venus me-1"></i>{{ __('Female') }}</span>
                        @endif
                    </div>

                    <!-- Profile Details List -->
                    <div class="d-flex flex-column text-start mt-6 border-top pt-4">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Child ID') }}:</span>
                            <span class="text-gray-900 fw-bolder">#{{ $result->id }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Student Code') }}:</span>
                            <span class="badge badge-light-primary fw-bolder font-monospace">{{ $result->student_code ?: '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Current School') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->school_name ?: '--' }}</span>
                        </div>

                        @if($result->embassy_seating_number)
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Embassy Seating No.') }}:</span>
                            <span class="badge badge-light-info fw-bolder font-monospace">{{ $result->embassy_seating_number }}</span>
                        </div>
                        @endif

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Date of Birth') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->dob ? $result->dob->format('Y-m-d') : '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Current Age') }}:</span>
                            <span class="badge badge-light-info fw-bolder">{{ $result->age_formatted }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('National ID / Cert') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->national_id_or_birth_cert_no ?: '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Nationality') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->nationality ? __($result->nationality) : '--' }}</span>
                        </div>

                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Admission Date') }}:</span>
                            <span class="text-gray-900 fw-bolder">{{ $result->admission_date ? $result->admission_date->format('Y-m-d') : '--' }}</span>
                        </div>

                        @php
                            $currentEnrollment = $result->activeEnrollment;
                        @endphp
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Current Classroom') }}:</span>
                            @if($currentEnrollment && $currentEnrollment->classroom)
                                <a href="{{ route('system.classroom.show', $currentEnrollment->classroom_id) }}" class="badge badge-light-primary fw-bolder">
                                    {{ $currentEnrollment->classroom->full_name }}
                                </a>
                            @else
                                <span class="badge badge-light-warning fw-bold">{{ __('Not Enrolled') }}</span>
                            @endif
                        </div>

                        @if($currentEnrollment && $currentEnrollment->gradeLevel)
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Current Grade') }}:</span>
                            <span class="badge badge-light-success fw-bolder">{{ $currentEnrollment->gradeLevel->full_name }}</span>
                        </div>
                        @endif

                        @if($currentEnrollment && $currentEnrollment->curriculumTrack)
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-gray-600 fw-bold">{{ __('Curriculum Track') }}:</span>
                            <span class="badge badge-light-info fw-bolder">{{ $currentEnrollment->curriculumTrack->full_name }}</span>
                        </div>
                        @endif

                        @if($result->notes)
                            <div class="py-2">
                                <span class="text-gray-600 fw-bold d-block mb-1">{{ __('Notes') }}:</span>
                                <div class="p-3 bg-light rounded text-gray-800 fs-7">{{ $result->notes }}</div>
                            </div>
                        @endif
                    </div>

                    <!-- Quick Actions -->
                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-6">
                        @if(!$currentEnrollment && userCan('system.enrollment.create'))
                            <a href="{{ route('system.enrollment.create', ['child_id' => $result->id]) }}" class="btn btn-sm btn-success">
                                <i class="fa fa-user-plus me-1"></i> {{ __('Enroll Child') }}
                            </a>
                        @elseif($currentEnrollment)
                            <a href="{{ route('system.enrollment.show', $currentEnrollment->id) }}" class="btn btn-sm btn-light-info">
                                <i class="fa fa-id-card me-1"></i> {{ __('View Enrollment') }}
                            </a>
                        @endif

                        @if(userCan('system.child-subscription.create'))
                            <a href="{{ route('system.child-subscription.create', ['child_id' => $result->id]) }}" class="btn btn-sm btn-light-warning">
                                <i class="fa fa-receipt me-1"></i> {{ __('Assign Plan') }}
                            </a>
                        @endif

                        @if(userCan('system.child.edit'))
                            <a href="{{ route('system.child.edit', $result->id) }}" class="btn btn-sm btn-primary">
                                <i class="fa fa-edit me-1"></i> {{ __('Edit Child') }}
                            </a>
                        @endif
                        <a href="{{ route('system.child.index') }}" class="btn btn-sm btn-light">
                            <i class="fa fa-arrow-left me-1"></i> {{ __('Back to List') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Child Profile Summary Card-->

        <!--begin::Right Column: Guardians & Health-->
        <div class="col-xl-8">
            <!--begin::Guardians Card-->
            <div class="card mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">
                            <i class="fa fa-user-friends text-primary me-2"></i>{{ __('Associated Guardians') }}
                            <span class="badge badge-light-primary ms-2">{{ $guardians->count() }}</span>
                        </span>
                        <span class="text-muted mt-1 fw-bold fs-7">{{ __('Parents and authorized guardians associated with this child') }}</span>
                    </h3>
                    @if(userCan('system.child.assign-guardian'))
                        <div class="card-toolbar">
                            <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="modal" data-bs-target="#assignGuardianModal">
                                <i class="fa fa-plus me-1"></i> {{ __('Assign Guardian') }}
                            </button>
                        </div>
                    @endif
                </div>

                <div class="card-body py-3">
                    @if($guardians->isEmpty())
                        <div class="alert alert-dismissible bg-light-warning border border-warning border-dashed d-flex flex-column flex-sm-row p-5 mb-0">
                            <i class="fa fa-exclamation-triangle fs-2hx text-warning me-4 mb-5 mb-sm-0"></i>
                            <div class="d-flex flex-column pe-0 pe-sm-10">
                                <h5 class="mb-1 text-warning">{{ __('No Guardians Associated Yet') }}</h5>
                                <span>{{ __('This child does not have any linked guardians. Click "Assign Guardian" to link an existing parent or legal guardian.') }}</span>
                            </div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                                <thead>
                                    <tr class="fw-bolder text-muted bg-light">
                                        <th class="ps-4 min-w-150px rounded-start">{{ __('Guardian Name') }}</th>
                                        <th class="min-w-120px">{{ __('Relationship') }}</th>
                                        <th class="min-w-120px">{{ __('Phone') }}</th>
                                        <th class="min-w-140px">{{ __('Permissions') }}</th>
                                        <th class="min-w-100px text-end pe-4 rounded-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($guardians as $guardian)
                                        <tr id="guardian_row_{{ $guardian->id }}">
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="d-flex flex-column">
                                                        <a href="{{ route('system.guardian.show', $guardian->id) }}" class="text-gray-900 fw-bolder text-hover-primary fs-6">
                                                            {{ $guardian->full_name }}
                                                        </a>
                                                        @if($guardian->email)
                                                            <span class="text-muted fs-8">{{ $guardian->email }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-light-info fw-bold">
                                                    {{ $relationships[$guardian->pivot->relationship] ?? ucfirst($guardian->pivot->relationship) }}
                                                </span>
                                                @if($guardian->pivot->is_primary)
                                                    <span class="badge badge-success ms-1">{{ __('Primary') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="tel:{{ $guardian->phone_primary }}" class="text-gray-800 text-hover-primary" dir="ltr">
                                                    <i class="fa fa-phone me-1 text-success"></i>{{ $guardian->phone_primary }}
                                                </a>
                                                @if($guardian->phone_secondary)
                                                    <div class="text-muted fs-8" dir="ltr">{{ $guardian->phone_secondary }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @if($guardian->pivot->can_pickup)
                                                        <span class="badge badge-light-success fs-8" title="{{ __('Authorized for Pickup') }}">
                                                            <i class="fa fa-car me-1 text-success"></i>{{ __('Pickup') }}
                                                        </span>
                                                    @endif
                                                    @if($guardian->pivot->is_financial_sponsor)
                                                        <span class="badge badge-light-primary fs-8" title="{{ __('Financial Sponsor') }}">
                                                            <i class="fa fa-money-bill me-1 text-primary"></i>{{ __('Sponsor') }}
                                                        </span>
                                                    @endif
                                                    @if($guardian->pivot->can_access_portal)
                                                        <span class="badge badge-light-info fs-8" title="{{ __('Portal Access') }}">
                                                            <i class="fa fa-globe me-1 text-info"></i>{{ __('Portal') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                @if(userCan('system.child.remove-guardian'))
                                                    <button type="button" class="btn btn-icon btn-light-danger btn-sm"
                                                            title="{{ __('Remove association') }}"
                                                            onclick="removeGuardian('{{ route('system.child.remove-guardian', ['child' => $result->id, 'guardian' => $guardian->id]) }}', 'guardian_row_{{ $guardian->id }}')">
                                                        <i class="fa fa-unlink"></i>
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            <!--end::Guardians Card-->

            <!--begin::Medical & Health Record Card-->
            @php
                $canViewMedical = userCan('system.child.medical') || userCan('system.child.show');
            @endphp
            @if($canViewMedical)
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header border-0 pt-5">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bolder fs-3 mb-1">
                                <i class="fa fa-heartbeat text-danger me-2"></i>{{ __('Medical & Health Profile') }}
                                @if(isset($healthRecord) && $healthRecord->has_allergies)
                                    <span class="badge badge-danger ms-2"><i class="fa fa-exclamation-circle text-white me-1"></i>{{ __('Has Allergies') }}</span>
                                @endif
                            </span>
                            <span class="text-muted mt-1 fw-bold fs-7">{{ __('Restricted health data accessible only to authorized medical & supervisory staff') }}</span>
                        </h3>
                    </div>

                    <div class="card-body py-4">
                        @if(!$healthRecord)
                            <div class="text-muted fst-italic py-3">{{ __('No detailed health records documented for this child yet.') }}</div>
                        @else
                            <div class="row g-4">
                                @if($healthRecord->has_allergies)
                                    <div class="col-12">
                                        <div class="alert alert-danger d-flex align-items-center p-4 mb-2">
                                            <i class="fa fa-allergies fs-2x text-danger me-3"></i>
                                            <div>
                                                <h5 class="text-danger mb-1">{{ __('Known Allergies Alert') }}</h5>
                                                <span>{{ $healthRecord->allergies ?: __('Allergies reported with no specific trigger details.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->medical_conditions)
                                    <div class="col-md-6">
                                        <div class="p-3 bg-light rounded">
                                            <span class="fw-bolder text-gray-800 d-block mb-1">{{ __('Medical Conditions') }}</span>
                                            <span class="text-gray-700 fs-7">{{ $healthRecord->medical_conditions }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->chronic_diseases)
                                    <div class="col-md-6">
                                        <div class="p-3 bg-light rounded">
                                            <span class="fw-bolder text-gray-800 d-block mb-1">{{ __('Chronic Diseases') }}</span>
                                            <span class="text-gray-700 fs-7">{{ $healthRecord->chronic_diseases }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->regular_medications)
                                    <div class="col-md-6">
                                        <div class="p-3 bg-light rounded">
                                            <span class="fw-bolder text-gray-800 d-block mb-1">{{ __('Regular Medications') }}</span>
                                            <span class="text-gray-700 fs-7">{{ $healthRecord->regular_medications }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->dietary_requirements)
                                    <div class="col-md-6">
                                        <div class="p-3 bg-light rounded">
                                            <span class="fw-bolder text-gray-800 d-block mb-1">{{ __('Dietary Requirements') }}</span>
                                            <span class="text-gray-700 fs-7">{{ $healthRecord->dietary_requirements }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->pediatrician_name || $healthRecord->pediatrician_phone)
                                    <div class="col-md-6">
                                        <div class="p-3 bg-light rounded">
                                            <span class="fw-bolder text-gray-800 d-block mb-1">{{ __('Pediatrician Information') }}</span>
                                            <span class="text-gray-700 fs-7 d-block">{{ $healthRecord->pediatrician_name }}</span>
                                            @if($healthRecord->pediatrician_phone)
                                                <a href="tel:{{ $healthRecord->pediatrician_phone }}" class="text-primary fs-7" dir="ltr">
                                                    <i class="fa fa-phone me-1"></i>{{ $healthRecord->pediatrician_phone }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->preferred_hospital)
                                    <div class="col-md-6">
                                        <div class="p-3 bg-light rounded">
                                            <span class="fw-bolder text-gray-800 d-block mb-1">{{ __('Preferred Emergency Hospital') }}</span>
                                            <span class="text-gray-700 fs-7">{{ $healthRecord->preferred_hospital }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->insurance_carrier || $healthRecord->insurance_policy_number)
                                    <div class="col-md-6">
                                        <div class="p-3 bg-light rounded">
                                            <span class="fw-bolder text-gray-800 d-block mb-1">{{ __('Insurance Information') }}</span>
                                            <span class="text-gray-700 fs-7 d-block">{{ $healthRecord->insurance_carrier }}</span>
                                            <span class="text-muted fs-8">{{ __('Policy No:') }} {{ $healthRecord->insurance_policy_number }}</span>
                                        </div>
                                    </div>
                                @endif

                                @if($healthRecord->special_care_instructions)
                                    <div class="col-12">
                                        <div class="p-3 bg-light-warning border border-warning border-dashed rounded">
                                            <span class="fw-bolder text-warning d-block mb-1"><i class="fa fa-info-circle me-1"></i>{{ __('Special Care Instructions') }}</span>
                                            <span class="text-gray-800 fs-7">{{ $healthRecord->special_care_instructions }}</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif
            <!--end::Medical & Health Record Card-->

            <!--begin::Emergency Contacts Card-->
            @if($emergencyContacts && $emergencyContacts->isNotEmpty())
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header border-0 pt-5">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-phone-alt text-warning me-2"></i>{{ __('Emergency Contacts') }}</span>
                            <span class="text-muted mt-1 fw-bold fs-7">{{ __('Non-guardian designated emergency contacts') }}</span>
                        </h3>
                    </div>
                    <div class="card-body py-3">
                        <div class="row g-3">
                            @foreach($emergencyContacts as $contact)
                                <div class="col-md-6">
                                    <div class="p-3 border rounded">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="fw-bolder text-gray-900">{{ $contact->name_ar }} ({{ $contact->relationship_ar }})</span>
                                            <span class="badge badge-light-warning">#{{ $contact->priority_order }}</span>
                                        </div>
                                        <a href="tel:{{ $contact->phone_primary }}" class="text-primary d-block fs-7" dir="ltr">
                                            <i class="fa fa-phone me-1"></i>{{ $contact->phone_primary }}
                                        </a>
                                        @if($contact->phone_secondary)
                                            <a href="tel:{{ $contact->phone_secondary }}" class="text-muted d-block fs-8" dir="ltr">
                                                <i class="fa fa-phone me-1"></i>{{ $contact->phone_secondary }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
            <!--begin::Subscription & Package Card-->
            @php
                $childActiveSub = $result->activeSubscription;
            @endphp
            <div class="card mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">
                            <i class="fa fa-receipt text-primary me-2"></i>{{ __('Subscription & Package') }}
                        </span>
                        <span class="text-muted mt-1 fw-bold fs-7">{{ __('Current active plan, validity, and package balances') }}</span>
                    </h3>
                    <div class="card-toolbar gap-2">
                        @if(userCan('system.child-subscription.create'))
                            <a href="{{ route('system.child-subscription.create', ['child_id' => $result->id]) }}" class="btn btn-sm btn-light-primary">
                                <i class="fa fa-plus me-1"></i>{{ __('Assign Plan') }}
                            </a>
                        @endif
                        <a href="{{ route('system.child-subscription.index', ['child_id' => $result->id]) }}" class="btn btn-sm btn-light">
                            <i class="fa fa-history me-1"></i>{{ __('History') }}
                        </a>
                    </div>
                </div>
                <div class="card-body py-4">
                    @if(!$childActiveSub)
                        <div class="alert alert-light-warning border border-warning border-dashed d-flex align-items-center p-4 mb-0">
                            <i class="fa fa-info-circle text-warning fs-2x me-3"></i>
                            <div>
                                <span class="fw-bold text-gray-800">{{ __('No active subscription or package found for this child.') }}</span>
                                <div class="text-muted fs-7">{{ __('Click "Assign Plan" to enroll this child in a monthly plan or attendance package.') }}</div>
                            </div>
                        </div>
                    @else
                        <div class="row g-4 align-items-center">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="symbol symbol-40px symbol-light-primary me-3">
                                        <i class="fa fa-calendar-alt text-primary fs-3"></i>
                                    </div>
                                    <div>
                                        <a href="{{ route('system.child-subscription.show', $childActiveSub->id) }}" class="text-gray-900 text-hover-primary fw-bolder fs-6">
                                            {{ $childActiveSub->plan ? $childActiveSub->plan->name_ar : '--' }}
                                        </a>
                                        <div class="text-muted fs-8">
                                            <span class="badge badge-light-primary me-1">{{ $childActiveSub->plan ? $childActiveSub->plan->type_label : '--' }}</span>
                                            <span>{{ number_format($childActiveSub->agreed_price, 2) }} {{ $childActiveSub->plan ? $childActiveSub->plan->currency : center_currency() }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <span class="badge badge-success fs-7 fw-bolder mb-1">{{ __('Active') }}</span>
                                <div class="text-muted fs-8">
                                    <span>{{ __('Valid') }}: {{ $childActiveSub->start_date ? $childActiveSub->start_date->format('Y-m-d') : '--' }}</span>
                                    <span> &rarr; {{ $childActiveSub->end_date ? $childActiveSub->end_date->format('Y-m-d') : __('No Expiration') }}</span>
                                </div>
                            </div>

                            @if($childActiveSub->plan && $childActiveSub->plan->isPackage())
                                @php
                                    $subPercent = $childActiveSub->usage_percentage;
                                    $subRem = $childActiveSub->remaining_quantity ?? 0;
                                    $subUnit = $childActiveSub->plan->isDayPackage() ? __('Days') : __('Hours');
                                    $subColor = 'bg-success';
                                    if ($subPercent >= 90 || $subRem <= 0) {
                                        $subColor = 'bg-danger';
                                    } elseif ($subPercent >= 70) {
                                        $subColor = 'bg-warning';
                                    }
                                @endphp
                                <div class="col-12 mt-2">
                                    <div class="border rounded p-3 bg-light">
                                        <div class="d-flex justify-content-between align-items-center mb-1 fs-8">
                                            <span class="fw-bolder text-gray-700">{{ __('Package Balance') }}</span>
                                            <span class="fw-bold text-gray-600">{{ $subRem }} / {{ $childActiveSub->initial_quantity }} {{ $subUnit }}</span>
                                        </div>
                                        <div class="progress h-6px w-100 bg-white">
                                            <div class="progress-bar {{ $subColor }}" role="progressbar" style="width: {{ $subPercent }}%"></div>
                                        </div>
                                        <div class="d-flex justify-content-between fs-9 text-muted mt-1">
                                            <span>{{ __('Used') }}: {{ $childActiveSub->used_quantity }} {{ $subUnit }}</span>
                                            <span>{{ __('Remaining') }}: {{ $subRem }} {{ $subUnit }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="col-12 text-end pt-1">
                                <a href="{{ route('system.child-subscription.show', $childActiveSub->id) }}" class="btn btn-sm btn-light-info">
                                    <i class="fa fa-eye me-1"></i>{{ __('View Full Details & Usage Ledger') }}
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <!--end::Subscription & Package Card-->

            <!--begin::Recent Attendance Card-->
            @php
                $recentAttendances = $result->attendances()->orderBy('attendance_date', 'desc')->take(5)->get();
            @endphp
            @if($recentAttendances->isNotEmpty())
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header border-0 pt-5">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bolder fs-3 mb-1"><i class="fa fa-clipboard-check text-success me-2"></i>{{ __('Recent Attendance') }}</span>
                            <span class="text-muted mt-1 fw-bold fs-7">{{ __('Latest attendance and checkout records') }}</span>
                        </h3>
                        <div class="card-toolbar">
                            <a href="{{ route('system.attendance.history', ['child_id' => $result->id]) }}" class="btn btn-sm btn-light-primary">
                                <i class="fa fa-history me-1"></i>{{ __('View Full History') }}
                            </a>
                        </div>
                    </div>
                    <div class="card-body py-3">
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-3 fs-7">
                                <thead>
                                    <tr class="fw-bolder text-muted">
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Check-In') }}</th>
                                        <th>{{ __('Check-Out') }}</th>
                                        <th>{{ __('Duration') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentAttendances as $att)
                                        <tr>
                                            <td class="fw-bold">{{ $att->attendance_date ? $att->attendance_date->format('Y-m-d') : '--' }}</td>
                                            <td>
                                                @switch($att->status)
                                                    @case('present') <span class="badge badge-light-success">{{ __('Present') }}</span> @break
                                                    @case('late') <span class="badge badge-light-warning">{{ __('Late') }}</span> @break
                                                    @case('absent') <span class="badge badge-light-danger">{{ __('Absent') }}</span> @break
                                                    @case('excused') <span class="badge badge-light-primary">{{ __('Excused') }}</span> @break
                                                    @case('sick') <span class="badge badge-light-info">{{ __('Sick') }}</span> @break
                                                    @default <span class="badge badge-light">{{ $att->status }}</span>
                                                @endswitch
                                            </td>
                                            <td class="font-monospace">{{ $att->check_in_time ? substr($att->check_in_time, 0, 5) : '--' }}</td>
                                            <td class="font-monospace">{{ $att->check_out_time ? substr($att->check_out_time, 0, 5) : '--' }}</td>
                                            <td>{{ $att->duration_formatted }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
            <!--end::Recent Attendance Card-->
        </div>
        <!--end::Right Column-->
    </div>

    <!--begin::Modal: Assign Guardian-->
    @if(userCan('system.child.assign-guardian'))
    <div class="modal fade" id="assignGuardianModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-650px">
            <div class="modal-content">
                {!! Form::open([
                    'id' => 'assign-guardian-form',
                    'onsubmit' => 'FormSubmit("'.route('system.child.assign-guardian', $result->id).'", "assign-guardian-form");return false;',
                    'method' => 'POST'
                ]) !!}
                <input type="hidden" name="child_id" value="{{ $result->id }}" />

                <div class="modal-header">
                    <h2 class="fw-bolder"><i class="fa fa-user-plus text-primary me-2"></i>{{ __('Assign Guardian to Child') }}</h2>
                    <button type="button" class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="fa fa-times"></i>
                    </button>
                </div>

                <div class="modal-body py-6 px-lg-9">
                    <div id="assign-guardian-form-alert-message"></div>

                    <div class="mb-5">
                        {!! label(__('Select Guardian'), 'required') !!}
                        {!! Form::select('guardian_id', ['' => __('Select Guardian')] + $availableGuardians, null, [
                            'class' => 'form-control form-control-solid',
                            'id' => 'guardian_id-form-input',
                            'data-control' => 'select2',
                            'data-placeholder' => __('Search guardian by name...'),
                            'data-dropdown-parent' => '#assignGuardianModal'
                        ]) !!}
                        <div class="invalid-feedback" id="guardian_id-form-error"></div>
                    </div>

                    <div class="mb-5">
                        {!! label(__('Relationship to Child'), 'required') !!}
                        {!! Form::select('relationship', $relationships, 'father', [
                            'class' => 'form-control form-control-solid',
                            'id' => 'relationship-form-input',
                            'data-control' => 'select2',
                            'data-hide-search' => 'true',
                            'data-dropdown-parent' => '#assignGuardianModal'
                        ]) !!}
                        <div class="invalid-feedback" id="relationship-form-error"></div>
                    </div>

                    <div class="row g-4 mb-3">
                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="assign_is_primary" />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_is_primary">
                                    {{ __('Primary Guardian') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_financial_sponsor" value="1" id="assign_is_financial" checked />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_is_financial">
                                    {{ __('Financial Sponsor') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="can_pickup" value="1" id="assign_can_pickup" checked />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_can_pickup">
                                    {{ __('Authorized to Pick Up') }}
                                </label>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="form-check form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="can_access_portal" value="1" id="assign_can_portal" checked />
                                <label class="form-check-label fw-bold text-gray-700 ms-2" for="assign_can_portal">
                                    {{ __('Access Parent Portal') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Assign Guardian') }}</button>
                </div>

                {!! Form::close() !!}
            </div>
        </div>
    </div>
    @endif
    <!--end::Modal-->

@endsection

@section('footer')
    <script>
        function removeGuardian(url, rowId) {
            Swal.fire({
                text: "{{ __('Are you sure you want to remove this guardian association?') }}",
                icon: "warning",
                showCancelButton: true,
                buttonsStyling: false,
                confirmButtonText: "{{ __('Yes, remove') }}",
                cancelButtonText: "{{ __('Cancel') }}",
                customClass: {
                    confirmButton: "btn btn-danger",
                    cancelButton: "btn btn-light"
                }
            }).then(function (result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (res) {
                            if (res.status) {
                                notify(res.message, 'success');
                                $('#' + rowId).fadeOut(300, function () { $(this).remove(); });
                            } else {
                                notify(res.message, 'error');
                            }
                        },
                        error: function () {
                            notify("{{ __('Failed to remove association') }}", 'error');
                        }
                    });
                }
            });
        }
    </script>
@endsection
