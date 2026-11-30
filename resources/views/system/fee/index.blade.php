@extends('system.layout')

@section('content')

    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold">{{ __('دليل الرسوم والخدمات المقررة') }}</h3>
                <span class="text-muted">{{ __('تعريف أنواع الرسوم الدراسية ورسوم التسجيل والخدمات الإضافية وأسعارها الافتراضية') }}</span>
            </div>
            <div>
                <a href="{{ route('system.fee.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus me-1"></i> {{ __('إضافة رسم / خدمة جديدة') }}
                </a>
            </div>
        </div>
    </div>

    @include('system.datatable')

@endsection

@section('footer')
    <script>
        $(document).on('click', '.delete-fee-btn', function() {
            var id = $(this).data('id');
            if (!confirm('{{ __("هل أنت متأكد من رغبتك في حذف هذا الرسم؟") }}')) {
                return;
            }

            $.ajax({
                url: '{{ url("/system/fee") }}/' + id,
                type: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function(res) {
                    location.reload();
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '{{ __("فشل الحذف.") }}';
                    alert(msg);
                }
            });
        });
    </script>
@endsection
