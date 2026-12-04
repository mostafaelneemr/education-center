@extends('system.layout')

@section('content')
@include('system.center.partials.errors')

<form method="POST" action="{{ route('system.center.settlements.store') }}">
    @csrf
    <div class="card mb-5">
        <div class="card-header border-0 pt-5">
            <h3 class="card-title fw-bold"><i class="fa fa-calculator text-primary me-2"></i> احتساب وإصدار كشف مستحقات مدرس</h3>
        </div>
        <div class="card-body row g-5">
            <div class="col-md-4">
                <label class="form-label required">المدرس</label>
                <select name="teacher_id" id="settlement_teacher_id" class="form-select form-select-solid not-select2" required>
                    <option value="">— اختر المدرس —</option>
                    @foreach ($teachers as $tid => $tname)
                        <option value="{{ $tid }}" {{ (string) old('teacher_id', $selectedTeacherId) === (string) $tid ? 'selected' : '' }}>{{ $tname }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label required">من تاريخ</label>
                <input type="date" name="period_from" id="settlement_from" class="form-control form-control-solid" value="{{ old('period_from', $periodFrom) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label required">إلى تاريخ</label>
                <input type="date" name="period_to" id="settlement_to" class="form-control form-control-solid" value="{{ old('period_to', $periodTo) }}" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" id="previewSettlementBtn" class="btn btn-light-primary w-100">
                    <i class="fa fa-sync me-1"></i> احتساب
                </button>
            </div>

            <div class="col-12" id="settlementPreviewArea">
                @if($preview)
                    @php $currency = __(center_currency()); @endphp
                    <div class="alert alert-primary d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div>
                            الحصص المكتملة: <strong>{{ $preview['sessions_count'] }}</strong> ·
                            إجمالي الحضور: <strong>{{ $preview['present_students_count'] }}</strong>
                        </div>
                        <div class="fs-4 fw-bolder">المستحق المحسوب: {{ number_format($preview['gross_amount'], 2) }} {{ $currency }}</div>
                    </div>
                @endif
            </div>

            <div class="col-md-4">
                <label class="form-label">مكافآت إضافية ({{ __(center_currency()) }})</label>
                <input type="number" step="0.01" min="0" name="bonuses" id="settlement_bonuses" class="form-control form-control-solid" value="{{ old('bonuses', 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">خصومات ({{ __(center_currency()) }})</label>
                <input type="number" step="0.01" min="0" name="deductions" id="settlement_deductions" class="form-control form-control-solid" value="{{ old('deductions', 0) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">ملاحظات</label>
                <input type="text" name="notes" class="form-control form-control-solid" value="{{ old('notes') }}" placeholder="ملاحظة اختيارية...">
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-3">
            <a href="{{ route('system.center.settlements.index') }}" class="btn btn-light">إلغاء</a>
            <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> إصدار كشف المستحقات</button>
        </div>
    </div>
</form>
@endsection

@section('footer')
<script>
    function loadSettlementPreview() {
        var teacherId = $('#settlement_teacher_id').val();
        var from = $('#settlement_from').val();
        var to = $('#settlement_to').val();
        if (!teacherId || !from || !to) return;

        var currency = @json(__(center_currency()));
        $('#settlementPreviewArea').html('<div class="text-muted py-3">جاري احتساب المستحقات...</div>');

        $.getJSON('{{ route("system.center.settlements.preview") }}', {
            teacher_id: teacherId,
            period_from: from,
            period_to: to
        }, function (res) {
            var rowsHtml = '';
            if (res.lines && res.lines.length) {
                $.each(res.lines, function (_, line) {
                    rowsHtml += `<tr>
                        <td class="fw-bold">${$('<div>').text(line.group_name).html()}</td>
                        <td class="fs-8">${$('<div>').text(line.agreement_summary).html()}</td>
                        <td>${line.qualifying_sessions} / ${line.sessions_count}</td>
                        <td>${line.present_students}</td>
                        <td class="fw-bolder text-primary">${parseFloat(line.amount).toFixed(2)} ${currency}</td>
                    </tr>`;
                });
            } else {
                rowsHtml = '<tr><td colspan="5" class="text-center text-muted py-4">لا توجد حصص مكتملة لهذا المدرس في الفترة المحددة.</td></tr>';
            }

            var html = `
                <div class="border border-dashed rounded p-4 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>الحصص المكتملة: <strong>${res.sessions_count}</strong> · إجمالي الحضور: <strong>${res.present_students_count}</strong></div>
                        <div class="fs-4 fw-bolder text-success">المستحق المحسوب: ${parseFloat(res.gross_amount).toFixed(2)} ${currency}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-0">
                            <thead><tr><th>المجموعة</th><th>الاتفاق الساري</th><th>حصص مستوفية / إجمالي</th><th>الحضور</th><th>المستحق</th></tr></thead>
                            <tbody>${rowsHtml}</tbody>
                        </table>
                    </div>
                </div>`;
            $('#settlementPreviewArea').html(html);
        });
    }

    $('#previewSettlementBtn').on('click', loadSettlementPreview);
    $('#settlement_teacher_id, #settlement_from, #settlement_to').on('change', loadSettlementPreview);
</script>
@endsection
