{{--
    شاشة مركز الإشعارات للمستخدم المسجل (In-App Notification Center)
    - تمكن المستخدم من استعراض إشعاراته الداخلية حصراً (عزل كامل).
    - تمييز الإشعارات المقروءة وغير المقروءة.
    - إمكانية تعليم إشعار بعينه كمقروء أو تعليم كافة الإشعارات كمقروءة دفعة واحدة.
    - تحديث عداد الإشعارات في شريط النظام العلوي تلقائياً بعد القراءة.
--}}
@extends('system.layout')

@section('content')
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold">{{ __('مركز الإشعارات والتنبيهات') }}</h3>
                <span class="text-muted">{{ __('استعراض التنبيهات والأحداث الخاصة بحسابك ومتابعة المستجدات') }}</span>
            </div>
            <div>
                <button type="button" class="btn btn-light-primary fw-bold" id="btn-mark-all-read">
                    <i class="fa fa-check-double me-1"></i> {{ __('تحديد الكل كمقروء') }}
                </button>
            </div>
        </div>
    </div>

    @include('system.datatable')
@endsection

@section('footer')
    <script>
        $(document).ready(function() {
            // تعليم إشعار مفرد كمقروء
            $(document).on('click', '.mark-notification-read-btn', function() {
                var btn = $(this);
                var id = btn.data('id');

                $.ajax({
                    url: '{{ url("/system/notifications") }}/' + id + '/read',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status) {
                            if (typeof window['{!! $datatableVar !!}'] !== 'undefined') {
                                window['{!! $datatableVar !!}'].ajax.reload(null, false);
                            }
                            updateHeaderUnreadCount();
                        }
                    },
                    error: function() {
                        alert('{{ __("تعذر تحديث حالة الإشعار.") }}');
                    }
                });
            });

            // تعليم كافة الإشعارات كمقروءة
            $('#btn-mark-all-read').on('click', function() {
                $.ajax({
                    url: '{{ route("system.notifications.mark-all-read") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status) {
                            if (typeof window['{!! $datatableVar !!}'] !== 'undefined') {
                                window['{!! $datatableVar !!}'].ajax.reload(null, false);
                            }
                            updateHeaderUnreadCount();
                        }
                    },
                    error: function() {
                        alert('{{ __("تعذر تحديد الإشعارات كمقروءة.") }}');
                    }
                });
            });

            // دالة تحديث عداد الإشعارات بالهيدر
            function updateHeaderUnreadCount() {
                $.ajax({
                    url: '{{ route("system.notifications.unread-count") }}',
                    type: 'GET',
                    success: function(res) {
                        var badge = $('#header-unread-count');
                        if (res.unread_count > 0) {
                            if (badge.length) {
                                badge.text(res.unread_count > 99 ? '99+' : res.unread_count);
                            }
                        } else {
                            badge.remove();
                        }
                    }
                });
            }
        });
    </script>
@endsection
