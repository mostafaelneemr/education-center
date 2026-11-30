@extends('system.layout')

@section('content')

@php
    $invoice = $result;
@endphp

<div class="card mb-5 mb-xl-10">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title align-items-start flex-column">
            <span class="card-label fw-bolder fs-3 mb-1">{{ __('فاتورة مالية') }} #{{ $invoice->invoice_number }}</span>
            <span class="text-muted mt-1 fw-bold fs-7">
                {{ __('تاريخ الإصدار:') }} {{ $invoice->issue_date ? $invoice->issue_date->format('Y-m-d') : '-' }} |
                {{ __('تاريخ الاستحقاق:') }} {{ $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '-' }}
            </span>
        </h3>
        <div class="card-toolbar">
            <a href="{{ route('system.invoice.print', $invoice->id) }}" target="_blank" class="btn btn-sm btn-secondary me-2">
                <i class="fa fa-print me-1"></i> {{ __('طباعة الفاتورة') }}
            </a>
            @if($invoice->canAcceptPayment())
                <a href="{{ route('system.payment.create', ['invoice_id' => $invoice->id, 'guardian_id' => $invoice->guardian_id]) }}" class="btn btn-sm btn-success me-2">
                    <i class="fa fa-money-bill me-1"></i> {{ __('تسجيل سداد') }}
                </a>
            @endif
            @if($invoice->canBeCancelled())
                <button type="button" class="btn btn-sm btn-danger cancel-invoice-btn" data-id="{{ $invoice->id }}">
                    <i class="fa fa-times me-1"></i> {{ __('إلغاء الفاتورة') }}
                </button>
            @endif
        </div>
    </div>

    <div class="card-body p-9">
        <div class="row mb-8">
            <div class="col-sm-6">
                <h5 class="text-dark fw-bolder mb-3">{{ __('بيانات الطالب:') }}</h5>
                <p class="text-gray-800 fw-bold fs-6 mb-1">{{ $invoice->child->full_name ?? '-' }}</p>
                <p class="text-muted fs-7 mb-1">{{ __('الرقم التعريفي:') }} {{ $invoice->child->code ?? '#' . $invoice->child_id }}</p>
                @if($invoice->subscription)
                    <p class="text-muted fs-7 mb-1">
                        {{ __('الاشتراك المرتبط:') }}
                        <a href="{{ route('system.child-subscription.show', $invoice->subscription_id) }}" class="text-primary">
                            #{{ $invoice->subscription_id }} ({{ $invoice->subscription->feePlan->name_ar ?? '' }})
                        </a>
                    </p>
                @endif
            </div>

            <div class="col-sm-6 text-sm-end">
                <h5 class="text-dark fw-bolder mb-3">{{ __('المسؤول عن السداد:') }}</h5>
                <p class="text-gray-800 fw-bold fs-6 mb-1">{{ $invoice->guardian->full_name ?? '-' }}</p>
                <p class="text-muted fs-7 mb-1">{{ __('الهاتف:') }} {{ $invoice->guardian->phone_primary ?? '-' }}</p>
                <p class="text-muted fs-7 mb-1">
                    {{ __('الحالة المالية:') }}
                    @switch($invoice->status)
                        @case('paid')
                            <span class="badge badge-success">{{ __('مسددة بالكامل') }}</span>
                            @break
                        @case('partially_paid')
                            <span class="badge badge-warning">{{ __('مسددة جزئياً') }}</span>
                            @break
                        @case('unpaid')
                            <span class="badge badge-primary">{{ __('غير مسددة') }}</span>
                            @break
                        @case('overdue')
                            <span class="badge badge-danger">{{ __('متأخرة') }}</span>
                            @break
                        @case('cancelled')
                            <span class="badge badge-secondary">{{ __('ملغاة') }}</span>
                            @break
                        @default
                            <span class="badge badge-light">{{ $invoice->status }}</span>
                    @endswitch
                </p>
            </div>
        </div>

        <h5 class="fw-bolder mb-4">{{ __('بنود الفاتورة') }}</h5>
        <div class="table-responsive mb-8">
            <table class="table table-bordered table-striped align-middle">
                <thead class="bg-light">
                    <tr class="fw-bold text-gray-700">
                        <th>#</th>
                        <th>{{ __('الوصف') }}</th>
                        <th class="text-center">{{ __('الكمية') }}</th>
                        <th class="text-end">{{ __('سعر الوحدة') }}</th>
                        <th class="text-end">{{ __('الخصم') }}</th>
                        <th class="text-end">{{ __('الضريبة') }}</th>
                        <th class="text-end">{{ __('الإجمالي') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ $item->description_ar }}</span>
                                @if($item->description_en && $item->description_en !== $item->description_ar)
                                    <div class="text-muted fs-8">{{ $item->description_en }}</div>
                                @endif
                            </td>
                            <td class="text-center">{{ number_format($item->quantity, 2) }}</td>
                            <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-end text-danger">{{ number_format($item->discount_amount, 2) }}</td>
                            <td class="text-end">{{ number_format($item->tax_amount, 2) }} ({{ $item->tax_rate }}%)</td>
                            <td class="text-end fw-bold">{{ number_format($item->total_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row">
            <div class="col-md-6">
                @if($invoice->notes)
                    <div class="alert alert-light border">
                        <h6 class="fw-bold">{{ __('ملاحظات:') }}</h6>
                        <p class="mb-0 fs-7">{{ $invoice->notes }}</p>
                    </div>
                @endif
            </div>
            <div class="col-md-6">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <tr>
                            <td class="fw-bold">{{ __('المجموع الفرعي:') }}</td>
                            <td class="text-end">{{ number_format($invoice->subtotal, 2) }}</td>
                        </tr>
                        @if($invoice->discount_amount > 0)
                            <tr>
                                <td class="fw-bold text-danger">{{ __('إجمالي الخصم:') }}</td>
                                <td class="text-end text-danger">-{{ number_format($invoice->discount_amount, 2) }}</td>
                            </tr>
                        @endif
                        @if($invoice->tax_amount > 0)
                            <tr>
                                <td class="fw-bold">{{ __('إجمالي الضريبة:') }}</td>
                                <td class="text-end">{{ number_format($invoice->tax_amount, 2) }}</td>
                            </tr>
                        @endif
                        <tr class="border-top border-bottom">
                            <td class="fw-bolder fs-5">{{ __('المبلغ الإجمالي المطلـوب:') }}</td>
                            <td class="text-end fw-bolder fs-5 text-primary">{{ number_format($invoice->total_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold text-success">{{ __('المبلغ المسدد:') }}</td>
                            <td class="text-end text-success fw-bold">{{ number_format($invoice->paid_amount, 2) }}</td>
                        </tr>
                        <tr class="bg-light">
                            <td class="fw-bolder fs-5 {{ $invoice->balance_due > 0 ? 'text-danger' : 'text-success' }}">{{ __('المتبقي للاستحقاق:') }}</td>
                            <td class="text-end fw-bolder fs-5 {{ $invoice->balance_due > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($invoice->balance_due, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        @if($invoice->paymentAllocations->isNotEmpty())
            <div class="separator separator-dashed my-8"></div>
            <h5 class="fw-bolder mb-4">{{ __('سجل المدفوعات وسندات القبض المخصصة لهذه الفاتورة') }}</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="bg-light">
                        <tr class="fw-bold text-gray-700">
                            <th>{{ __('رقم السند') }}</th>
                            <th>{{ __('تاريخ السداد') }}</th>
                            <th>{{ __('طريقة الدفع') }}</th>
                            <th>{{ __('المبلغ المخصص') }}</th>
                            <th>{{ __('المستلم') }}</th>
                            <th>{{ __('الإجراءات') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->paymentAllocations as $alloc)
                            <tr>
                                <td>
                                    <a href="{{ route('system.payment.show', $alloc->payment_id) }}" class="fw-bold text-primary">
                                        {{ $alloc->payment->payment_number ?? '#' . $alloc->payment_id }}
                                    </a>
                                </td>
                                <td>{{ $alloc->allocation_date ? $alloc->allocation_date->format('Y-m-d') : '-' }}</td>
                                <td>{{ $alloc->payment->payment_method ?? '-' }}</td>
                                <td class="fw-bold text-success">{{ number_format($alloc->allocated_amount, 2) }}</td>
                                <td>{{ $alloc->payment->receivedBy->name ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('system.payment.receipt', $alloc->payment_id) }}" target="_blank" class="btn btn-sm btn-secondary">
                                        <i class="fa fa-print"></i> {{ __('إيصال') }}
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

<!-- Modal for Invoice Cancellation -->
<div class="modal fade" id="cancelInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إلغاء الفاتورة المالية') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-danger fw-bold">{{ __('هل أنت متأكد من إلغاء هذه الفاتورة؟ لن يمكن التراجع عن هذا الإجراء.') }}</p>
                <div class="mb-3">
                    <label class="form-label required">{{ __('سبب الإلغاء') }}</label>
                    <textarea id="cancelReasonInput" class="form-control" rows="3" placeholder="{{ __('اكتب سبب إلغاء الفاتورة...') }}"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('تراجع') }}</button>
                <button type="button" class="btn btn-danger" id="confirmCancelInvoiceBtn">{{ __('تأكيد الإلغاء') }}</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('footer')
<script>
    var activeInvoiceIdToCancel = '{{ $invoice->id }}';
    $('.cancel-invoice-btn').on('click', function() {
        $('#cancelReasonInput').val('');
        $('#cancelInvoiceModal').modal('show');
    });

    $('#confirmCancelInvoiceBtn').on('click', function() {
        var reason = $('#cancelReasonInput').val().trim();
        if (!reason) {
            alert('{{ __("يرجى إدخال سبب الإلغاء.") }}');
            return;
        }

        $.ajax({
            url: '{{ url("/system/invoice") }}/' + activeInvoiceIdToCancel + '/cancel',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                reason: reason
            },
            success: function(res) {
                location.reload();
            },
            error: function(xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("فشل الإلغاء.") }}';
                alert(msg);
            }
        });
    });
</script>
@endsection
