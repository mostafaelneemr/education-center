@php
    $invoice = $result;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ \App\Support\CenterProfile::vatNumber() ? __('فاتورة ضريبية') : __('فاتورة / مطالبة مالية') }} - {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 20px;
            color: #333;
            background-color: #fff;
            direction: rtl;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            font-size: 14px;
            line-height: 24px;
        }
        .header-table {
            width: 100%;
            margin-bottom: 20px;
            border-bottom: 2px solid #0056b3;
            padding-bottom: 10px;
        }
        .header-table td {
            vertical-align: top;
        }
        .title {
            font-size: 24px;
            font-weight: bold;
            color: #0056b3;
        }
        .details-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .details-table td {
            padding: 6px;
            vertical-align: top;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table th, .items-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: right;
        }
        .items-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        .totals-table {
            width: 50%;
            margin-right: auto;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .totals-table td {
            padding: 6px;
            border-bottom: 1px solid #eee;
        }
        .total-row {
            font-weight: bold;
            font-size: 16px;
            background-color: #f1f7fd;
        }
        .footer-note {
            text-align: center;
            font-size: 12px;
            color: #777;
            margin-top: 30px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        .print-btn {
            background: #0056b3;
            color: #fff;
            border: none;
            padding: 10px 20px;
            font-size: 14px;
            border-radius: 4px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        @media print {
            .no-print {
                display: none;
            }
            .invoice-box {
                border: none;
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div class="no-print" style="text-align: center;">
        <button class="print-btn" onclick="window.print()">{{ __('طباعة الفاتورة') }}</button>
    </div>

    <div class="invoice-box">
        <table class="header-table">
            <tr>
                <td>
                    <div class="title">{{ \App\Support\CenterProfile::centerName() ?: __('المركز التعليمي / الحضانة') }}</div>
                    @if($centerAddress = \App\Support\CenterProfile::setting('center_address'))<div>{{ $centerAddress }}</div>@endif
                    @if($centerPhone = \App\Support\CenterProfile::setting('center_phone'))<div dir="ltr" style="text-align: right;">{{ $centerPhone }}</div>@endif
                    @if(\App\Support\CenterProfile::vatNumber())<div><strong>{{ __('الرقم الضريبي:') }}</strong> {{ \App\Support\CenterProfile::vatNumber() }}</div>@endif
                    <div>{{ \App\Support\CenterProfile::vatNumber() ? __('فاتورة ضريبية') : __('فاتورة رسوم واشتراكات تعليمية') }}</div>
                </td>
                <td style="text-align: left;">
                    <div style="font-size: 18px; font-weight: bold; color: #333;">{{ $invoice->invoice_number }}</div>
                    <div><strong>{{ __('تاريخ الإصدار:') }}</strong> {{ $invoice->issue_date ? $invoice->issue_date->format('Y-m-d') : '-' }}</div>
                    <div><strong>{{ __('تاريخ الاستحقاق:') }}</strong> {{ $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '-' }}</div>
                </td>
            </tr>
        </table>

        <table class="details-table">
            <tr>
                <td style="width: 50%;">
                    <strong>{{ __('بيانات الطالب:') }}</strong><br>
                    {{ __('الاسم:') }} {{ $invoice->child->full_name ?? '-' }}<br>
                    {{ __('كود الطالب:') }} {{ $invoice->child->code ?? '#' . $invoice->child_id }}
                </td>
                <td style="width: 50%; text-align: left;">
                    <strong>{{ __('المسؤول المالي (ولي الأمر):') }}</strong><br>
                    {{ __('الاسم:') }} {{ $invoice->guardian->full_name ?? '-' }}<br>
                    {{ __('رقم الهاتف:') }} {{ $invoice->guardian->phone_primary ?? '-' }}
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 45%;">{{ __('بيان البند / الخدمة') }}</th>
                    <th style="width: 10%; text-align: center;">{{ __('الكمية') }}</th>
                    <th style="width: 15%; text-align: left;">{{ __('سعر الوحدة') }}</th>
                    <th style="width: 10%; text-align: left;">{{ __('الخصم') }}</th>
                    <th style="width: 15%; text-align: left;">{{ __('الإجمالي') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <strong>{{ $item->description_ar }}</strong>
                            @if($item->description_en && $item->description_en !== $item->description_ar)
                                <br><small style="color: #666;">{{ $item->description_en }}</small>
                            @endif
                        </td>
                        <td style="text-align: center;">{{ number_format($item->quantity, 2) }}</td>
                        <td style="text-align: left;">{{ number_format($item->unit_price, 2) }}</td>
                        <td style="text-align: left;">{{ number_format($item->discount_amount, 2) }}</td>
                        <td style="text-align: left;">{{ number_format($item->total_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals-table">
            <tr>
                <td><strong>{{ __('المجموع الفرعي:') }}</strong></td>
                <td style="text-align: left;">{{ number_format($invoice->subtotal, 2) }}</td>
            </tr>
            @if($invoice->discount_amount > 0)
                <tr>
                    <td style="color: red;"><strong>{{ __('إجمالي الخصم:') }}</strong></td>
                    <td style="text-align: left; color: red;">-{{ number_format($invoice->discount_amount, 2) }}</td>
                </tr>
            @endif
            @if($invoice->tax_amount > 0)
                <tr>
                    <td><strong>{{ __('ضريبة القيمة المضافة:') }}</strong>@if($invoice->subtotal > 0) ({{ rtrim(rtrim(number_format($invoice->tax_amount / max(0.01, $invoice->subtotal - $invoice->discount_amount) * 100, 2), '0'), '.') }}%)@endif</td>
                    <td style="text-align: left;">{{ number_format($invoice->tax_amount, 2) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td><strong>{{ __('إجمالي الفاتورة المطلـوب:') }}</strong></td>
                <td style="text-align: left;"><strong>{{ number_format($invoice->total_amount, 2) }} {{ __($invoiceCurrency = optional(optional($invoice->items->firstWhere('fee_plan_id', '!=', null))->feePlan)->currency ?: center_currency()) }}</strong></td>
            </tr>
            <tr>
                <td><strong>{{ __('المبلغ المسدد:') }}</strong></td>
                <td style="text-align: left; color: green;"><strong>{{ number_format($invoice->paid_amount, 2) }}</strong></td>
            </tr>
            <tr style="font-weight: bold; font-size: 15px;">
                <td><strong>{{ __('الرصيد المتبقي للاستحقاق:') }}</strong></td>
                <td style="text-align: left; color: {{ $invoice->balance_due > 0 ? 'red' : 'green' }};">
                    <strong>{{ number_format($invoice->balance_due, 2) }}</strong>
                </td>
            </tr>
        </table>

        <div class="footer-note">
            <p>{{ __('تم إصدار هذه الفاتورة إلكترونياً من نظام إدارة المركز التعليمي وتعتبر وثيقة مالية رسمية.') }}</p>
            <p>{{ __('شكراً لثقتكم واختياركم لنا.') }}</p>
        </div>
    </div>

</body>
</html>
