{{-- حقول اتفاق المدرس. $prefix = '' أو 'agreement_' --}}
@php $p = $prefix ?? ''; @endphp
<div class="col-md-3">
    <label class="form-label {{ $required ?? true ? 'required' : '' }}">طريقة المحاسبة</label>
    <select name="{{ $p }}type" class="form-select form-select-solid">
        @unless($required ?? true)<option value="">— بدون اتفاق الآن —</option>@endunless
        @foreach (\App\Models\TeacherAgreement::TYPES as $key => $label)
            <option value="{{ $key }}" {{ old($p.'type') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-3">
    <label class="form-label">القيمة <span class="text-muted fs-8">(مبلغ، أو نسبة % للنسبة)</span></label>
    <input type="number" step="0.01" min="0" name="{{ $p }}rate" class="form-control form-control-solid" value="{{ old($p.'rate') }}">
</div>
<div class="col-md-3">
    <label class="form-label">حد أدنى للحضور <span class="text-muted fs-8">(0 = بدون)</span></label>
    <input type="number" min="0" name="{{ $p }}min_attendance" class="form-control form-control-solid" value="{{ old($p.'min_attendance', 0) }}">
</div>
<div class="col-md-3">
    <label class="form-label">يبدأ من</label>
    <input type="date" name="{{ $p }}effective_from" class="form-control form-control-solid" value="{{ old($p.'effective_from', now()->startOfMonth()->toDateString()) }}">
</div>
