{{--
    سجل كل ما حدث: الأحداث المهمة (log_name = history) + التعديلات التلقائية على البيانات
    $history: مجموعة من App\Models\Activity
--}}
@php
    $fieldNames = [
        'name' => 'الاسم', 'phone' => 'الهاتف', 'phone_secondary' => 'هاتف إضافي', 'email' => 'البريد', 'national_id' => 'رقم الهوية',
        'specialization' => 'التخصص', 'status' => 'الحالة', 'notes' => 'ملاحظات', 'first_name_ar' => 'الاسم', 'last_name_ar' => 'اسم العائلة',
        'grade_level_id' => 'الصف', 'student_phone' => 'هاتف الطالب', 'school_name' => 'المدرسة', 'branch_id' => 'الفرع', 'dob' => 'تاريخ الميلاد',
        'gender' => 'النوع', 'name_ar' => 'الاسم', 'teacher_id' => 'المدرس', 'room_id' => 'القاعة', 'max_capacity' => 'السعة',
        'monthly_price' => 'سعر الشهر', 'half_month_price' => 'سعر نصف الشهر', 'session_price' => 'سعر الحصة',
        'sessions_per_month' => 'حصص الشهر', 'subject_id' => 'المادة', 'capacity' => 'السعة', 'is_active' => 'مفعّل',
    ];
@endphp
<div class="card mb-5">
    <div class="card-header border-0 pt-5">
        <h3 class="card-title fw-bold"><i class="fa fa-history text-primary me-2"></i> السجل</h3>
    </div>
    <div class="card-body pt-2">
        @forelse ($history as $item)
            @php
                $props = $item->properties ? collect($item->properties) : collect();
                $isEvent = $item->log_name === \App\Support\History::LOG_NAME;
                $changed = collect($props->get('attributes', []))->keys()->filter(fn ($k) => !in_array($k, ['updated_at', 'created_at']));
            @endphp
            @if (!$isEvent && $item->description === 'updated' && $changed->isEmpty())
                @continue
            @endif
            <div class="d-flex mb-5">
                <div class="me-4 mt-1">
                    <span class="bullet bullet-dot {{ $isEvent ? 'bg-primary' : 'bg-gray-400' }} h-10px w-10px"></span>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-semibold text-gray-800">
                        @if ($isEvent)
                            {{ $item->description }}
                        @elseif ($item->description === 'created')
                            تم إنشاء السجل
                        @elseif ($item->description === 'deleted')
                            تم الحذف
                        @else
                            تم تعديل: {{ $changed->map(fn ($k) => $fieldNames[$k] ?? $k)->implode('، ') }}
                        @endif
                    </div>
                    <div class="text-muted fs-7">
                        {{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('Y-m-d H:i') : '' }}
                        @if ($item->causer) · بواسطة {{ $item->causer->name }} @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-muted">لا يوجد سجل بعد.</div>
        @endforelse
    </div>
</div>
