@extends('system.layout')

@section('content')

<div class="card mb-5 mb-xl-10">
    <div class="card-header border-0">
        <div class="card-title m-0">
            <h3 class="fw-bolder m-0">{{ __('إصدار فاتورة مالية جديدة') }}</h3>
        </div>
    </div>

    {!! Form::open(['route' => 'system.invoice.store', 'method' => 'POST', 'id' => 'invoiceForm', 'class' => 'form']) !!}
    <div class="card-body border-top p-9">
        @if($errors->any())
            <div class="alert alert-danger mb-6">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        
        <div class="row mb-6">
            <div class="col-lg-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('الطالب') }}</label>
                <select name="child_id" id="child_id" class="form-select form-select-solid" required>
                    <option value="">{{ __('اختر الطالب...') }}</option>
                    @foreach($children as $child)
                        <option value="{{ $child->id }}" {{ (isset($selectedChildId) && $selectedChildId == $child->id) ? 'selected' : '' }}>
                            {{ $child->full_name }} ({{ $child->code ?? '#' . $child->id }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-6 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('ولي الأمر المسؤول مالياً') }}</label>
                <select name="guardian_id" id="guardian_id" class="form-select form-select-solid" required>
                    <option value="">{{ __('اختر ولي الأمر...') }}</option>
                    @foreach($guardians as $guardian)
                        <option value="{{ $guardian->id }}">
                            {{ $guardian->full_name }} ({{ $guardian->phone_primary }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('تاريخ الإصدار') }}</label>
                <input type="date" name="issue_date" class="form-control form-control-solid" value="{{ date('Y-m-d') }}" required>
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label required fw-bold fs-6">{{ __('تاريخ الاستحقاق') }}</label>
                <input type="date" name="due_date" class="form-control form-control-solid" value="{{ date('Y-m-d', strtotime('+7 days')) }}" required>
            </div>

            <div class="col-lg-4 mb-4">
                <label class="col-form-label fw-bold fs-6">{{ __('ملاحظات') }}</label>
                <input type="text" name="notes" class="form-control form-control-solid" placeholder="{{ __('ملاحظات إضافية على الفاتورة...') }}">
            </div>
        </div>

        <div class="separator separator-dashed my-8"></div>

        <!-- مجموعات الطالب النشطة (إضافة سريعة للفاتورة) -->
        <div id="studentGroupsBillingBox" class="card bg-light-primary border border-primary border-dashed p-5 mb-6" style="display: none;">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bolder text-primary m-0">
                        <i class="fa fa-layer-group me-2"></i>{{ __('مجموعات الطالب النشطة (إضافة سريعة للفاتورة)') }}
                    </h5>
                    <span class="text-muted fs-8">{{ __('اضغط لإضافة اشتراك المجموعة وسعرها تلقائياً كبند في الفاتورة') }}</span>
                </div>
                <button type="button" class="btn btn-sm btn-primary" id="addAllGroupsBtn">
                    <i class="fa fa-plus-circle me-1"></i> {{ __('إضافة كل المجموعات') }}
                </button>
            </div>
            <div id="studentGroupsList" class="d-flex flex-wrap gap-2"></div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bolder">{{ __('بنود الفاتورة والرسوم (Line Items)') }}</h4>
            <button type="button" class="btn btn-sm btn-primary" id="addItemBtn">
                <i class="fa fa-plus me-1"></i> {{ __('إضافة بند') }}
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-row-dashed table-striped gs-4 align-middle" id="itemsTable">
                <thead>
                    <tr class="fw-bold fs-6 text-gray-800">
                        <th style="width: 20%;">{{ __('نوع البند') }}</th>
                        <th style="width: 30%;">{{ __('الوصف بالعربية') }}</th>
                        <th style="width: 12%;">{{ __('الكمية') }}</th>
                        <th style="width: 15%;">{{ __('سعر الوحدة') }}</th>
                        <th style="width: 12%;">{{ __('الخصم') }}</th>
                        <th style="width: 10%;">{{ __('الضريبة %') }}</th>
                        <th style="width: 5%;"></th>
                    </tr>
                </thead>
                <tbody id="itemsContainer">
                    <tr class="item-row" data-index="0">
                        <td>
                            <select name="items[0][item_type]" class="form-select form-select-sm item-type-select" required>
                                <option value="plan_fee">{{ __('رسوم اشتراك / دراسة') }}</option>
                                <option value="registration_fee">{{ __('رسوم تسجيل / قبول') }}</option>
                                <option value="addon_fee">{{ __('خدمة إضافية / باص / أنشطة') }}</option>
                                <option value="material_fee">{{ __('رسوم كتب ومواد') }}</option>
                                <option value="late_fee">{{ __('غرامة تأخير') }}</option>
                                <option value="other">{{ __('أخرى') }}</option>
                            </select>
                        </td>
                        <td>
                            <input type="text" name="items[0][description_ar]" class="form-control form-control-sm" placeholder="{{ __('وصف البند...') }}" required>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0.01" name="items[0][quantity]" class="form-control form-control-sm item-qty" value="1.00" required>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" name="items[0][unit_price]" class="form-control form-control-sm item-price" value="0.00" required>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" name="items[0][discount_amount]" class="form-control form-control-sm item-discount" value="0.00">
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" max="100" name="items[0][tax_rate]" class="form-control form-control-sm item-tax" value="0.00">
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-icon btn-danger remove-item-btn" title="{{ __('حذف') }}">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>

    <div class="card-footer d-flex justify-content-end py-6 px-9">
        <a href="{{ route('system.invoice.index') }}" class="btn btn-light me-3">{{ __('إلغاء') }}</a>
        <button type="submit" class="btn btn-primary" id="saveInvoiceBtn">
            <i class="fa fa-check me-1"></i> {{ __('إصدار الفاتورة') }}
        </button>
    </div>
    {!! Form::close() !!}
</div>

@endsection

@section('footer')
<script>
    var itemIndex = 1;
    var activeStudentEnrollments = [];

    function appendInvoiceItemRow(defaults) {
        defaults = defaults || {};
        var desc = defaults.description_ar || '';
        var price = defaults.unit_price !== undefined ? parseFloat(defaults.unit_price).toFixed(2) : '0.00';
        var itemType = defaults.item_type || 'plan_fee';

        // إذا كان الصف الأول فارغاً وسعره 0، نملؤه مباشرة بدلاً من ترك سطر فارغ
        var $rows = $('#itemsContainer tr.item-row');
        if (defaults.description_ar && $rows.length === 1) {
            var $first = $rows.first();
            var firstDesc = ($first.find('input[name$="[description_ar]"]').val() || '').trim();
            var firstPrice = parseFloat($first.find('input[name$="[unit_price]"]').val() || '0');
            if (firstDesc === '' && firstPrice === 0) {
                $first.find('select[name$="[item_type]"]').val(itemType);
                $first.find('input[name$="[description_ar]"]').val(desc);
                $first.find('input[name$="[unit_price]"]').val(price);
                return;
            }
        }

        var row = `
        <tr class="item-row" data-index="${itemIndex}">
            <td>
                <select name="items[${itemIndex}][item_type]" class="form-select form-select-sm item-type-select not-select2" required>
                    <option value="plan_fee" ${itemType === 'plan_fee' ? 'selected' : ''}>{{ __('رسوم اشتراك / دراسة') }}</option>
                    <option value="registration_fee" ${itemType === 'registration_fee' ? 'selected' : ''}>{{ __('رسوم تسجيل / قبول') }}</option>
                    <option value="addon_fee" ${itemType === 'addon_fee' ? 'selected' : ''}>{{ __('خدمة إضافية / أنشطة') }}</option>
                    <option value="material_fee" ${itemType === 'material_fee' ? 'selected' : ''}>{{ __('رسوم كتب ومذكرات') }}</option>
                    <option value="late_fee" ${itemType === 'late_fee' ? 'selected' : ''}>{{ __('غرامة تأخير') }}</option>
                    <option value="other" ${itemType === 'other' ? 'selected' : ''}>{{ __('أخرى') }}</option>
                </select>
            </td>
            <td>
                <input type="text" name="items[${itemIndex}][description_ar]" class="form-control form-control-sm" value="${$('<div>').text(desc).html()}" placeholder="{{ __('وصف البند...') }}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0.01" name="items[${itemIndex}][quantity]" class="form-control form-control-sm item-qty" value="1.00" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${itemIndex}][unit_price]" class="form-control form-control-sm item-price" value="${price}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${itemIndex}][discount_amount]" class="form-control form-control-sm item-discount" value="0.00">
            </td>
            <td>
                <input type="number" step="0.01" min="0" max="100" name="items[${itemIndex}][tax_rate]" class="form-control form-control-sm item-tax" value="0.00">
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-icon btn-danger remove-item-btn" title="{{ __('حذف') }}">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>`;
        $('#itemsContainer').append(row);
        itemIndex++;
    }

    function loadStudentBillingInfo(childId) {
        activeStudentEnrollments = [];
        $('#studentGroupsList').empty();
        $('#studentGroupsBillingBox').hide();

        if (!childId) return;

        $.getJSON('{{ route("system.invoice.student-billing-info") }}', { child_id: childId }, function(res) {
            if (res.primary_guardian_id) {
                $('#guardian_id').val(String(res.primary_guardian_id)).trigger('change');
            }

            if (res.enrollments && res.enrollments.length > 0) {
                activeStudentEnrollments = res.enrollments;
                var currency = @json(__(center_currency()));
                $.each(res.enrollments, function(i, enr) {
                    var label = enr.group_name + ' (' + enr.billing_label + ': ' + parseFloat(enr.price).toFixed(2) + ' ' + currency + ')';
                    var $btn = $('<button type="button" class="btn btn-sm btn-white border border-primary text-primary fw-bold js-add-group-item"></button>')
                        .attr('data-idx', i)
                        .html('<i class="fa fa-plus me-1"></i> ' + $('<div>').text(label).html());
                    $('#studentGroupsList').append($btn);
                });
                $('#studentGroupsBillingBox').slideDown();
            }
        });
    }

    $('#addItemBtn').on('click', function() {
        appendInvoiceItemRow();
    });

    $(document).on('click', '.js-add-group-item', function() {
        var enr = activeStudentEnrollments[$(this).data('idx')];
        if (!enr) return;
        appendInvoiceItemRow({
            item_type: 'plan_fee',
            description_ar: 'اشتراك ' + enr.billing_label + ' - ' + enr.group_name,
            unit_price: enr.price
        });
    });

    $('#addAllGroupsBtn').on('click', function() {
        $.each(activeStudentEnrollments, function(i, enr) {
            appendInvoiceItemRow({
                item_type: 'plan_fee',
                description_ar: 'اشتراك ' + enr.billing_label + ' - ' + enr.group_name,
                unit_price: enr.price
            });
        });
    });

    $('#child_id').on('change', function() {
        loadStudentBillingInfo($(this).val());
    });

    $(document).ready(function() {
        var initialChild = $('#child_id').val();
        if (initialChild) {
            loadStudentBillingInfo(initialChild);
        }
    });

    $(document).on('click', '.remove-item-btn', function() {
        if ($('#itemsContainer tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            alert('{{ __("يجب أن تحتوي الفاتورة على بند واحد على الأقل.") }}');
        }
    });
</script>
@endsection
