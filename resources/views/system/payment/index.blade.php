@extends('system.layout')

@section('content')

    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold">{{ __('سندات القبض والمتحصلات المالية') }}</h3>
                <span class="text-muted">{{ __('تسجيل وتتبع المدفوعات النقدية والبنكية وتخصيصها على الفواتير المستحقة') }}</span>
            </div>
            <div>
                <a href="{{ route('system.payment.create') }}" class="btn btn-success">
                    <i class="fa fa-plus me-1"></i> {{ __('تسجيل سند قبض جديد') }}
                </a>
            </div>
        </div>
    </div>

    {!! Form::open(['id' => 'filterForm', 'onsubmit' => 'filterFunction("'.$datatableURL.'","'.$datatableVar.'",$(this));return false;']) !!}
    <div class="card mb-7">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('طريقة الدفع') }}</label>
                    {!! Form::select('payment_method', [
                        '' => __('الكل'),
                        'cash' => __('نقدي'),
                        'bank_transfer' => __('تحويل بنكي'),
                        'pos_card' => __('بطاقة شبكة / POS'),
                        'cheque' => __('شيك'),
                    ], null, ['class' => 'form-control form-control-solid', 'onchange' => 'submitForm()']) !!}
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('حالة السند') }}</label>
                    {!! Form::select('status', [
                        '' => __('الكل'),
                        'completed' => __('مكتمل ومعتمد'),
                        'pending_verification' => __('قيد التحقق'),
                        'refunded' => __('مسترد / معكوس'),
                    ], null, ['class' => 'form-control form-control-solid', 'onchange' => 'submitForm()']) !!}
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('من تاريخ') }}</label>
                    {!! Form::date('from_date', null, ['class' => 'form-control form-control-solid', 'onchange' => 'submitForm()']) !!}
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ') }}</label>
                    {!! Form::date('to_date', null, ['class' => 'form-control form-control-solid', 'onchange' => 'submitForm()']) !!}
                </div>

                <div class="col-lg-2 col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-warning w-100" onclick="resetForm()">
                        <i class="fas fa-undo me-1"></i> {{ __('إعادة تعيين') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    {!! Form::close() !!}

    @include('system.datatable')

    <!-- Modal for Payment Reversal -->
    <div class="modal fade" id="reversePaymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('عكس واسترداد سند القبض') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-danger fw-bold">{{ __('هل أنت متأكد من رغبتك في عكس هذا السند؟ سيتم إلغاء التخصيصات وإعادة زيادة الأرصدة المستحقة على الفواتير تلقائياً.') }}</p>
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
        function submitForm() {
            $('#filterForm').submit();
        }

        function resetForm() {
            var form = $('#filterForm');
            form[0].reset();
            submitForm();
        }

        var activePaymentIdToReverse = null;
        $(document).on('click', '.reverse-payment-btn', function() {
            activePaymentIdToReverse = $(this).data('id');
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
                    $('#reversePaymentModal').modal('hide');
                    submitForm();
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("فشل الاسترداد.") }}';
                    alert(msg);
                }
            });
        });
    </script>
@endsection
