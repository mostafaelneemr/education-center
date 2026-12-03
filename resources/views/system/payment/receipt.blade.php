@php
    $payment = $result;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ __('إيصال استلام نقدية / سند قبض') }} - {{ $payment->payment_number }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 20px;
            color: #333;
            background-color: #fff;
            direction: rtl;
        }
        .receipt-box {
            max-width: 750px;
            margin: auto;
            padding: 30px;
            border: 2px solid #28a745;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            font-size: 14px;
            line-height: 24px;
        }
        .header-table {
            width: 100%;
            margin-bottom: 20px;
            border-bottom: 2px solid #28a745;
            padding-bottom: 10px;
        }
        .header-table td {
            vertical-align: top;
        }
        .title {
            font-size: 22px;
            font-weight: bold;
            color: #28a745;
        }
        .details-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .details-table td {
            padding: 8px;
            vertical-align: top;
        }
        .amount-highlight {
            background-color: #e8f5e9;
            border: 1px dashed #28a745;
            padding: 12px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            color: #1b5e20;
            margin-bottom: 20px;
        }
        .allocations-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .allocations-table th, .allocations-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: right;
        }
        .allocations-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .signatures-table {
            width: 100%;
            margin-top: 40px;
        }
        .signatures-table td {
            width: 50%;
            text-align: center;
            padding: 10px;
        }
        .print-btn {
            background: #28a745;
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
            .receipt-box {
                border: 2px solid #28a745;
                box-shadow: none;
                padding: 15px;
            }
        }
    </style>
</head>
<body>

    <div class="no-print" style="text-align: center;">
        <button class="print-btn" onclick="window.print()">{{ __('طباعة الإيصال') }}</button>
    </div>

    <div class="receipt-box">
        <table class="header-table">
            <tr>
                <td>
                    <div class="title">{{ \App\Support\CenterProfile::centerName() ?: brand_name() }}</div>
                    <div>{{ __('سند قبض مالي رسمي') }}</div>
                    @if(\App\Support\CenterProfile::setting(\App\Support\CenterProfile::KEY_ADDRESS))
                        <div style="font-size: 12px; color: #666;">{{ \App\Support\CenterProfile::setting(\App\Support\CenterProfile::KEY_ADDRESS) }}</div>
                    @endif
                    @if(\App\Support\CenterProfile::setting(\App\Support\CenterProfile::KEY_PHONE))
                        <div style="font-size: 12px; color: #666;" dir="ltr">{{ \App\Support\CenterProfile::setting(\App\Support\CenterProfile::KEY_PHONE) }}</div>
                    @endif
                </td>
                <td style="text-align: left;">
                    <div style="font-size: 18px; font-weight: bold; color: #28a745;">{{ $payment->payment_number }}</div>
                    <div><strong>{{ __('تاريخ القبض:') }}</strong> {{ $payment->payment_date ? $payment->payment_date->format('Y-m-d') : '-' }}</div>
                </td>
            </tr>
        </table>

        <div class="amount-highlight">
            {{ __('المبلغ المقبوض:') }} {{ number_format($payment->amount, 2) }} {{ __(center_currency()) }}
        </div>

        <table class="details-table">
            <tr>
                <td style="width: 25%;"><strong>{{ __('وصلنا من السيد / ة:') }}</strong></td>
                <td>{{ $payment->guardian->full_name ?? '-' }} ({{ __('هاتف:') }} {{ $payment->guardian->phone_primary ?? '-' }})</td>
            </tr>
            <tr>
                <td><strong>{{ __('طريقة السداد:') }}</strong></td>
                <td>
                    @switch($payment->payment_method)
                        @case('cash')
                            {{ __('نقدي بالخزينة') }}
                            @break
                        @case('bank_transfer')
                            {{ __('تحويل بنكي') }} ({{ __('رقم المعاملة:') }} {{ $payment->reference_number ?? '-' }})
                            @break
                        @case('pos_card')
                            {{ __('بطاقة دفع إلكتروني / شبكة') }}
                            @break
                        @case('cheque')
                            {{ __('شيك بنكي') }}
                            @break
                        @default
                            {{ $payment->payment_method }}
                    @endswitch
                </td>
            </tr>
            @if($payment->notes)
                <tr>
                    <td><strong>{{ __('البيان / الملاحظات:') }}</strong></td>
                    <td>{{ $payment->notes }}</td>
                </tr>
            @endif
        </table>

        @if($payment->allocations->isNotEmpty())
            <div style="font-weight: bold; margin-bottom: 8px;">{{ __('بيان التخصيص وسداد الفواتير:') }}</div>
            <table class="allocations-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 30%;">{{ __('رقم الفاتورة') }}</th>
                        <th style="width: 35%;">{{ __('اسم الطالب') }}</th>
                        <th style="width: 30%; text-align: left;">{{ __('المبلغ المسدد') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payment->allocations as $idx => $alloc)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>{{ $alloc->invoice->invoice_number ?? '#' . $alloc->invoice_id }}</td>
                            <td>{{ $alloc->invoice->child->full_name ?? '-' }}</td>
                            <td style="text-align: left; font-weight: bold;">{{ number_format($alloc->allocated_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <table class="signatures-table">
            <tr>
                <td>
                    <strong>{{ __('المستلم:') }}</strong><br><br>
                    {{ $payment->receivedBy->name ?? __('أمين الخزينة') }}<br>
                    ...................................
                </td>
                <td>
                    <strong>{{ __('توقيع المورد (ولي الأمر):') }}</strong><br><br>
                    ...................................
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
