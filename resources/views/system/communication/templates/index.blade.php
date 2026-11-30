{{--
    شاشة إدارة قوالب الرسائل والإشعارات (Communication Templates Index)
    - استعراض القوالب المعتمدة في النظام حسب اللغة والقناة والتصنيف.
    - تتيح إضافة قوالب جديدة أو تعديل القوالب الحالية وتعطيلها أو حذفها.
--}}
@extends('system.layout')

@section('content')
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold">{{ __('قوالب الرسائل والإشعارات المعتمدة') }}</h3>
                <span class="text-muted">{{ __('إدارة النصوص والقوالب القابلة لإعادة الاستخدام في مراسلات أولياء الأمور والتنبيهات التلقائية') }}</span>
            </div>
            <div>
                <a href="{{ route('system.communication-template.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus me-1"></i> {{ __('إضافة قالب جديد') }}
                </a>
            </div>
        </div>
    </div>

    @include('system.datatable')
@endsection

@section('footer')
    <script>
        $(document).on('click', '.delete-template-btn', function() {
            var id = $(this).data('id');
            if (!confirm('{{ __("هل أنت متأكد من رغبتك في حذف هذا القالب؟") }}')) {
                return;
            }

            $.ajax({
                url: '{{ url("/system/communication-template") }}/' + id,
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
