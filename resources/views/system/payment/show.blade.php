@extends('system.layout')

@section('content')

@php
    $payment = $result;
@endphp

<div class="card mb-5 mb-xl-10">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title align-items-start flex-column">
            <span class="card-label fw-bolder fs-3 mb-1">{{ __('سند قبض مالي') }} #{{ $payment->payment_number }}</span>
            <span class="text-muted mt-1 fw-bold fs-7">
                {{ __('تاريخ السند:') }} {{ $payment->payment_date ? $payment->payment_date->format('Y-m-d') : '-' }} |
                {{ __('المبلغ:') }} {{ number_format($payment->amount, 2) }}
            </span>
        </h3>
        <div class="card-toolbar">
            <a href="{{ route('system.payment.receipt', $payment->id) }}" target="_blank" class="btn btn-sm btn-secondary me-2">
                <i class="fa fa-print me-1"></i> {{ __('طباعة إيصال السند') }}
            </a>
            @if($payment->canBeReversed())
                <button type="button" class="btn btn-sm btn-danger reverse-payment-btn" data-id="{{ $payment->id }}">
                    <i class="fa fa-undo me-1"></i> {{ __('عكس / استرداد السند') }}
                </button>
            @endif
        </div>
    </div>

    <div class="card-body p-9">
        <div class="row mb-8">
            <div class="col-sm-6">
                <h5 class="text-dark fw-bolder mb-3">{{ __('بيانات المورد (ولي الأمر):') }}</h5>
                <p class="text-gray-800 fw-bold fs-6 mb-1">{{ $payment->guardian->full_name ?? '-' }}</p>
                <p class="text-muted fs-7 mb-1">{{ __('رقم الهاتف:') }} {{ $payment->guardian->phone_primary ?? '-' }}</p>
                <p class="text-muted fs-7 mb-1">{{ __('المستلم:') }} {{ $payment->receivedBy->name ?? '-' }}</p>
            </div>

            <div class="col-sm-6 text-sm-end">
                <h5 class="text-dark fw-bolder mb-3">{{ __('تفاصيل السداد:') }}</h5>
                <p class="text-gray-800 fw-bold fs-6 mb-1">
                    {{ __('طريقة الدفع:') }}
                    <span class="badge badge-info">{{ __($payment->payment_method) }}</span>
                </p>
                @if($payment->reference_number)
                    <p class="text-muted fs-7 mb-1">{{ __('الرقم المرجعي:') }} {{ $payment->reference_number }}</p>
                @endif
                @if($payment->bank_name)
                    <p class="text-muted fs-7 mb-1">{{ __('البنك:') }} {{ $payment->bank_name }}</p>
                @endif
                <p class="text-muted fs-7 mb-1">
                    {{ __('حالة السند:') }}
                    @switch($payment->status)
                        @case('completed')
                            <span class="badge badge-success">{{ __('مكتمل ومعتمد') }}</span>
                            @break
                        @case('pending_verification')
                            <span class="badge badge-warning">{{ __('قيد المراجعة') }}</span>
                            @break
                        @case('refunded')
                            <span class="badge badge-danger">{{ __('مسترد / معكوس') }}</span>
                            @break
                        @default
                            <span class="badge badge-light">{{ $payment->status }}</span>
                    @endswitch
                </p>
            </div>
        </div>

        <h5 class="fw-bolder mb-4">{{ __('الفواتير المسددة من هذا السند (التخصيصات)') }}</h5>
        <div class="table-responsive mb-8">
            <table class="table table-bordered table-striped align-middle">
                <thead class="bg-light">
                    <tr class="fw-bold text-gray-700">
                        <th>#</th>
                        <th>{{ __('رقم الفاتورة') }}</th>
                        <th>{{ __('الطالب المستفيد') }}</th>
                        <th>{{ __('تاريخ الفاتورة') }}</th>
                        <th class="text-end">{{ __('إجمالي الفاتورة') }}</th>
                        <th class="text-end">{{ __('المبلغ المخصص من السند') }}</th>
                        <th class="text-center">{{ __('الإجراء') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payment->allocations as $idx => $alloc)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <a href="{{ route('system.invoice.show', $alloc->invoice_id) }}" class="fw-bold text-primary">
                                    {{ $alloc->invoice->invoice_number ?? '#' . $alloc->invoice_id }}
                                </a>
                            </td>
                            <td>{{ $alloc->invoice->child->full_name ?? '-' }}</td>
                            <td>{{ $alloc->invoice->issue_date ? $alloc->invoice->issue_date->format('Y-m-d') : '-' }}</td>
                            <td class="text-end">{{ number_format($alloc->invoice->total_amount ?? 0, 2) }}</td>
                            <td class="text-end fw-bold text-success">{{ number_format($alloc->allocated_amount, 2) }}</td>
                            <td class="text-center">
                                <a href="{{ route('system.invoice.show', $alloc->invoice_id) }}" class="btn btn-sm btn-light-info">
                                    <i class="fa fa-eye"></i> {{ __('عرض الفاتورة') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($payment->notes)
            <div class="alert alert-light border mt-4">
                <h6 class="fw-bold">{{ __('ملاحظات وسجل السند:') }}</h6>
                <p class="mb-0 fs-7" style="white-space: pre-line;">{{ $payment->notes }}</p>
            </div>
        @endif

    </div>
</div>

<!-- Modal for Payment Reversal -->
<div class="modal fade" id="reversePaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('عكس واسترداد سند القبض') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-danger fw-bold">{{ __('هل أنت متأكد من عكس هذا السند؟ سيتم إلغاء التخصيصات وإعادة مبالغ الأرصدة إلى الفواتير تلقائياً.') }}</p>
                <div class="mb-3">
                    <label class="form-label required">{{ __('سبب الاسترداد / الإلغاء') }}</label>
                    <textarea id="reverseReasonInput" class="form-control" rows="3" placeholder="{{ __('اكتب سبب الاسترداد...') }}"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('تراجع') }}</button>
                <button type="button" class="btn btn-danger" id="confirmReversePaymentBtn">{{ __('تأكيد العكس والاسترداد') }}</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('footer')
<script>
    var activePaymentIdToReverse = '{{ $payment->id }}';
    $('.reverse-payment-btn').on('click', function() {
        $('#reverseReasonInput').val('');
        $('#reversePaymentModal').modal('show');
    });

    $('#confirmReversePaymentBtn').on('click', function() {
        var reason = $('#reverseReasonInput').val().trim();
        if (!reason) {
            alert('{{ __("يرجى إدخال سبب الاسترداد.") }}');
            return;
        }

        $.ajax({
            url: '{{ url("/system/payment") }}/' + activePaymentIdToReverse + '/reverse',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                reason: reason
            },
            success: function(res) {
                location.reload();
            },
            error: function(xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("فشل الاسترداد.") }}';
                alert(msg);
            }
        });
    });
</script>
@endsection
