@php $currency = __(center_currency()); @endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سند صرف مستحقات مدرس - {{ $settlement->settlement_number }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; margin: 20px; color: #222; direction: rtl; }
        .box { max-width: 760px; margin: auto; padding: 28px; border: 2px solid #4F46E5; border-radius: 6px; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #4F46E5; padding-bottom: 12px; margin-bottom: 18px; }
        .title { font-size: 22px; font-weight: bold; color: #4F46E5; }
        .highlight { background: #EEF2FF; border: 1px dashed #4F46E5; padding: 12px; text-align: center; font-size: 20px; font-weight: bold; margin: 18px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: right; }
        th { background: #f8f9fa; }
        .sig { display: flex; justify-content: space-between; margin-top: 36px; text-align: center; }
        .sig div { width: 45%; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="text-align:center;margin-bottom:16px;">
    <button onclick="window.print()" style="background:#4F46E5;color:#fff;border:none;padding:10px 22px;border-radius:4px;cursor:pointer;">طباعة سند الصرف</button>
</div>
<div class="box">
    <div class="head">
        <div>
            <div class="title">{{ \App\Support\CenterProfile::centerName() ?: brand_name() }}</div>
            <div>سند صرف مستحقات مدرس</div>
        </div>
        <div style="text-align:left;">
            <div style="font-weight:bold;font-size:18px;color:#4F46E5;">{{ $settlement->settlement_number }}</div>
            <div>الفترة: {{ $settlement->period_from->format('Y-m-d') }} إلى {{ $settlement->period_to->format('Y-m-d') }}</div>
        </div>
    </div>

    <div class="highlight">
        صافي المبلغ المستحق: {{ number_format((float) $settlement->net_amount, 2) }} {{ $currency }}
    </div>

    <table>
        <tr><th>اسم المدرس</th><td>{{ $settlement->teacher->name ?? '—' }}</td><th>الحالة</th><td>{{ \App\Models\TeacherSettlement::STATUSES[$settlement->status] ?? $settlement->status }}</td></tr>
        <tr><th>الحصص المكتملة</th><td>{{ $settlement->sessions_count }}</td><th>إجمالي الحضور</th><td>{{ $settlement->present_students_count }}</td></tr>
        <tr><th>المستحق الأساسي</th><td>{{ number_format((float) $settlement->gross_amount, 2) }} {{ $currency }}</td><th>مكافآت / خصومات</th><td>+{{ number_format((float) $settlement->bonuses, 2) }} / -{{ number_format((float) $settlement->deductions, 2) }}</td></tr>
        @if($settlement->status === 'paid')
            <tr><th>تاريخ الصرف</th><td>{{ $settlement->paid_at?->format('Y-m-d') }}</td><th>طريقة الصرف</th><td>{{ \App\Models\TeacherSettlement::PAYMENT_METHODS[$settlement->payment_method] ?? $settlement->payment_method }}</td></tr>
        @endif
    </table>

    @if(!empty($settlement->breakdown))
        <table>
            <thead><tr><th>المجموعة</th><th>الاتفاق</th><th>الحصص المستوفية</th><th>الحضور</th><th>المبلغ</th></tr></thead>
            <tbody>
            @foreach($settlement->breakdown as $line)
                <tr>
                    <td>{{ $line['group_name'] ?? '—' }}</td>
                    <td>{{ $line['agreement_summary'] ?? '—' }}</td>
                    <td>{{ $line['qualifying_sessions'] ?? 0 }} / {{ $line['sessions_count'] ?? 0 }}</td>
                    <td>{{ $line['present_students'] ?? 0 }}</td>
                    <td>{{ number_format((float) ($line['amount'] ?? 0), 2) }} {{ $currency }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <div class="sig">
        <div><strong>المحاسب / أمين الخزينة</strong><br><br>{{ $settlement->createdBy->name ?? 'الإدارة' }}<br>...........................</div>
        <div><strong>توقيع المدرس بالاستلام</strong><br><br>{{ $settlement->teacher->name ?? '' }}<br>...........................</div>
    </div>
</div>
</body>
</html>
