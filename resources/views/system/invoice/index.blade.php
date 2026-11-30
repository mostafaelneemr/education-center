@extends('system.layout')

@section('content')

    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold">{{ __('الفواتير المالية والمستحقات') }}</h3>
                <span class="text-muted">{{ __('إدارة فواتير الاشتراكات والرسوم المدرسية ومتابعة التحصيل') }}</span>
            </div>
            <div>
                <a href="{{ route('system.invoice.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus me-1"></i> {{ __('إصدار فاتورة جديدة') }}
                </a>
            </div>
        </div>
    </div>

    {!! Form::open(['id' => 'filterForm', 'onsubmit' => 'filterFunction("'.$datatableURL.'","'.$datatableVar.'",$(this));return false;']) !!}
    <div class="card mb-7">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('الحالة') }}</label>
                    {!! Form::select('status', [
                        '' => __('الكل'),
                        'unpaid' => __('غير مسددة'),
                        'partially_paid' => __('مسددة جزئياً'),
                        'paid' => __('مسددة بالكامل'),
                        'overdue' => __('متأخرة'),
                        'cancelled' => __('ملغاة'),
                    ], null, ['class' => 'form-control form-control-solid', 'onchange' => 'submitForm()']) !!}
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('من تاريخ إصدار') }}</label>
                    {!! Form::date('from_date', null, ['class' => 'form-control form-control-solid', 'onchange' => 'submitForm()']) !!}
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-muted fs-7 fw-bolder">{{ __('إلى تاريخ إصدار') }}</label>
                    {!! Form::date('to_date', null, ['class' => 'form-control form-control-solid', 'onchange' => 'submitForm()']) !!}
                </div>

                <div class="col-lg-3 col-md-6 d-flex align-items-end">
                    <button type="button" class="btn btn-warning w-100" onclick="resetForm()">
                        <i class="fas fa-undo me-1"></i> {{ __('إعادة تعيين') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    {!! Form::close() !!}

    @include('system.datatable')

    <!-- Modal for Invoice Cancellation -->
    <div class="modal fade" id="cancelInvoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('إلغاء الفاتورة المالية') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-danger fw-bold">{{ __('هل أنت متأكد من رغبتك في إلغاء هذه الفاتورة؟ لن يمكن التراجع عن هذا الإجراء بعد تنفيذه.') }}</p>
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
        function submitForm() {
            $('#filterForm').submit();
        }

        function resetForm() {
            var form = $('#filterForm');
            form[0].reset();
            submitForm();
        }

        var activeInvoiceIdToCancel = null;
        $(document).on('click', '.cancel-invoice-btn', function() {
            activeInvoiceIdToCancel = $(this).data('id');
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
                    $('#cancelInvoiceModal').modal('hide');
                    submitForm();
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("فشل الإلغاء.") }}';
                    alert(msg);
                }
            });
        });
    </script>
@endsection
