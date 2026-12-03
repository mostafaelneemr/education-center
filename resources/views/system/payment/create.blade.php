@extends('system.layout')

@section('content')

<div class="card mb-5 mb-xl-10">
    <div class="card-header border-0">
        <div class="card-title m-0">
            <h3 class="fw-bolder m-0">{{ __('تسجيل سند قبض مالي جديد') }}</h3>
        </div>
    </div>

    {!! Form::open(['route' => 'system.payment.store', 'method' => 'POST', 'id' => 'paymentForm', 'class' => 'form']) !!}
    <div class="card-body border-top p-9">
        @if($errors->any())
            <div class="alert alert-danger mb-6">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        
        <div class="row mb-6">
            <div class="col-lg-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('ولي الأمر المورد / المسدد') }}</label>
                <select name="guardian_id" id="guardian_id" class="form-select form-select-solid" required onchange="loadPendingInvoices(this.value)">
                    <option value="">{{ __('اختر ولي الأمر...') }}</option>
                    @foreach($guardians as $guardian)
                        <option value="{{ $guardian->id }}" {{ (isset($selectedGuardianId) && $selectedGuardianId == $guardian->id) ? 'selected' : '' }}>
                            {{ $guardian->full_name }} ({{ $guardian->phone_primary }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('مبلغ السند الإجمالي') }}</label>
                <input type="number" step="0.01" min="0.01" name="amount" id="payment_amount" class="form-control form-control-solid fw-bold fs-5 text-success" 
                       value="{{ $targetInvoice ? $targetInvoice->balance_due : '' }}" placeholder="0.00" required>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('تاريخ القبض') }}</label>
                <input type="date" name="payment_date" class="form-control form-control-solid" value="{{ date('Y-m-d') }}" required>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('طريقة الدفع') }}</label>
                <select name="payment_method" id="payment_method" class="form-select form-select-solid" required onchange="toggleBankFields(this.value)">
                    <option value="cash">{{ __('نقدي (خزينة المركز)') }}</option>
                    <option value="bank_transfer">{{ __('تحويل بنكي') }}</option>
                    <option value="pos_card">{{ __('بطاقة شبكة / POS') }}</option>
                    <option value="cheque">{{ __('شيك') }}</option>
                    <option value="other">{{ __('أخرى') }}</option>
                </select>
            </div>

            <div class="col-lg-3 col-md-6 mb-4">
                <label class="col-form-label fw-bold fs-6">{{ __('الرقم المرجعي / رقم الحوالة') }}</label>
                <input type="text" name="reference_number" id="reference_number" class="form-control form-control-solid" placeholder="{{ __('رقم الإيصال أو المعاملة...') }}">
            </div>

            <div class="col-lg-3 col-md-6 mb-4 bank-fields" style="display: none;">
                <label class="col-form-label fw-bold fs-6">{{ __('اسم البنك المحول منه') }}</label>
                <input type="text" name="bank_name" class="form-control form-control-solid" placeholder="{{ __('اسم البنك...') }}">
            </div>

            <div class="col-lg-3 col-md-6 mb-4 bank-fields" style="display: none;">
                <label class="col-form-label fw-bold fs-6">{{ __('آخر 4 أرقام من الحساب') }}</label>
                <input type="text" name="bank_account_last4" maxlength="4" class="form-control form-control-solid" placeholder="1234">
            </div>

            <div class="col-lg-12 mb-4">
                <label class="col-form-label fw-bold fs-6">{{ __('ملاحظات السند') }}</label>
                <input type="text" name="notes" class="form-control form-control-solid" placeholder="{{ __('ملاحظات إضافية...') }}">
            </div>
        </div>

        <div class="separator separator-dashed my-8"></div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bolder m-0">{{ __('تخصيص الدفعة على الفواتير المستحقة (Payment Allocations)') }}</h4>
                <span class="text-muted fs-7">{{ __('حدد المبلغ المراد تخصيصه لسداد كل فاتورة من قيمة هذا السند') }}</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle" id="allocationsTable">
                <thead class="bg-light">
                    <tr class="fw-bold text-gray-800 fs-7">
                        <th>#</th>
                        <th>{{ __('رقم الفاتورة') }}</th>
                        <th>{{ __('الطالب') }}</th>
                        <th>{{ __('تاريخ الاستحقاق') }}</th>
                        <th>{{ __('إجمالي الفاتورة') }}</th>
                        <th>{{ __('الرصيد المستحق') }}</th>
                        <th style="width: 25%;">{{ __('المبلغ المخصص للسداد') }}</th>
                    </tr>
                </thead>
                <tbody id="invoicesAllocationContainer">
                    @if($targetInvoice)
                        <tr>
                            <td>1</td>
                            <td>
                                <strong>{{ $targetInvoice->invoice_number }}</strong>
                                <input type="hidden" name="allocations[0][invoice_id]" value="{{ $targetInvoice->id }}">
                            </td>
                            <td>{{ $targetInvoice->child->full_name ?? '-' }}</td>
                            <td>{{ $targetInvoice->due_date ? $targetInvoice->due_date->format('Y-m-d') : '-' }}</td>
                            <td>{{ number_format($targetInvoice->total_amount, 2) }}</td>
                            <td class="text-danger fw-bold">{{ number_format($targetInvoice->balance_due, 2) }}</td>
                            <td>
                                <input type="number" step="0.01" min="0" max="{{ $targetInvoice->balance_due }}" 
                                       name="allocations[0][allocated_amount]" 
                                       class="form-control form-control-sm alloc-amount" 
                                       value="{{ $targetInvoice->balance_due }}">
                            </td>
                        </tr>
                    @else
                        <tr id="noInvoicesRow">
                            <td colspan="7" class="text-center text-muted py-4">
                                {{ __('يرجى اختيار ولي الأمر لعرض الفواتير المستحقة له...') }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

    </div>

    <div class="card-footer d-flex justify-content-end py-6 px-9">
        <a href="{{ route('system.payment.index') }}" class="btn btn-light me-3">{{ __('إلغاء') }}</a>
        <button type="submit" class="btn btn-success" id="savePaymentBtn">
            <i class="fa fa-check me-1"></i> {{ __('تسجيل وتأكيد سند القبض') }}
        </button>
    </div>
    {!! Form::close() !!}
</div>

@endsection

@section('footer')
<script>
    function toggleBankFields(val) {
        if (val === 'bank_transfer') {
            $('.bank-fields').slideDown();
        } else {
            $('.bank-fields').slideUp();
        }
    }

    function loadPendingInvoices(guardianId) {
        if (!guardianId) {
            $('#invoicesAllocationContainer').html(`
                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('يرجى اختيار ولي الأمر...') }}</td></tr>
            `);
            return;
        }

        $.ajax({
            url: '{{ route("system.payment.pending-invoices") }}',
            data: { guardian_id: guardianId },
            success: function(invoices) {
                if (invoices.length === 0) {
                    $('#invoicesAllocationContainer').html(`
                        <tr><td colspan="7" class="text-center text-success py-4">{{ __('لا توجد فواتير مستحقة أو غير مسددة لهذا العميل.') }}</td></tr>
                    `);
                    return;
                }

                var html = '';
                var totalBalance = 0;
                $.each(invoices, function(idx, inv) {
                    totalBalance += parseFloat(inv.balance_due);
                    var childName = inv.child ? (inv.child.first_name_ar + ' ' + (inv.child.last_name_ar || '')) : '-';
                    var dueDateFormatted = inv.due_date ? String(inv.due_date).slice(0, 10) : '-';
                    html += `
                    <tr>
                        <td>${idx + 1}</td>
                        <td>
                            <strong>${inv.invoice_number}</strong>
                            <input type="hidden" name="allocations[${idx}][invoice_id]" value="${inv.id}">
                        </td>
                        <td>${childName}</td>
                        <td>${dueDateFormatted}</td>
                        <td>${parseFloat(inv.total_amount).toFixed(2)}</td>
                        <td class="text-danger fw-bold">${parseFloat(inv.balance_due).toFixed(2)}</td>
                        <td>
                            <input type="number" step="0.01" min="0" max="${parseFloat(inv.balance_due).toFixed(2)}"
                                   name="allocations[${idx}][allocated_amount]"
                                   class="form-control form-control-sm alloc-amount"
                                   placeholder="0.00"
                                   value="${parseFloat(inv.balance_due).toFixed(2)}">
                        </td>
                    </tr>`;
                });
                $('#invoicesAllocationContainer').html(html);
                if (!$('#payment_amount').val()) {
                    $('#payment_amount').val(totalBalance.toFixed(2));
                }
            }
        });
    }

    @if(isset($selectedGuardianId) && !isset($targetInvoice))
        $(document).ready(function() {
            loadPendingInvoices('{{ $selectedGuardianId }}');
        });
    @endif
</script>
@endsection
