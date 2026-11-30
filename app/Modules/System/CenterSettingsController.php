<?php

namespace App\Modules\System;

use App\Support\CenterProfile;
use Illuminate\Http\Request;

/**
 * إعدادات المنشأة: دولة المنشأة (مصر / السعودية) وبيانات الفاتورة
 *
 * تغيير الدولة يغيّر تلقائياً: العملة للباقات الجديدة، ضريبة القيمة المضافة على فواتير الاشتراكات،
 * صيغة رقم الجوال، مسمى رقم الهوية، الجنسية الافتراضية للأطفال الجدد، والمنطقة الزمنية.
 */
class CenterSettingsController extends SystemController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        $this->viewData['pageTitle'] = __('إعدادات المنشأة');
        $this->viewData['breadcrumb'] = [
            ['text' => __('Setting')],
        ];

        $this->viewData['countries']  = CenterProfile::COUNTRIES;
        $this->viewData['country']    = CenterProfile::country();
        $this->viewData['centerName'] = CenterProfile::centerName();
        $this->viewData['vatNumber']  = CenterProfile::vatNumber();
        $this->viewData['vatRate']    = CenterProfile::vatRate();
        $this->viewData['address']    = CenterProfile::setting(CenterProfile::KEY_ADDRESS);
        $this->viewData['phone']      = CenterProfile::setting(CenterProfile::KEY_PHONE);

        return $this->view('settings.center', $this->viewData);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'country'     => 'required|in:' . implode(',', array_keys(CenterProfile::COUNTRIES)),
            'center_name' => 'nullable|string|max:150',
            'vat_number'  => ['nullable', 'string', 'max:20', 'regex:/^[0-9]*$/'],
            'vat_rate'    => 'nullable|numeric|min:0|max:100',
            'address'     => 'nullable|string|max:255',
            'phone'       => 'nullable|string|max:30',
        ], [
            'vat_number.regex' => __('الرقم الضريبي يجب أن يحتوي على أرقام فقط.'),
        ]);

        $countryChanged = $data['country'] !== CenterProfile::country();

        CenterProfile::save(CenterProfile::KEY_COUNTRY, $data['country']);
        CenterProfile::save(CenterProfile::KEY_NAME, $data['center_name'] ?? '');
        CenterProfile::save(CenterProfile::KEY_VAT_NUMBER, $data['vat_number'] ?? '');
        CenterProfile::save(CenterProfile::KEY_ADDRESS, $data['address'] ?? '');
        CenterProfile::save(CenterProfile::KEY_PHONE, $data['phone'] ?? '');

        // عند تغيير الدولة نعيد الضريبة لقيمة الدولة الجديدة الافتراضية ما لم يحددها المستخدم صراحة
        $vatRate = $countryChanged && !$request->filled('vat_rate_touched')
            ? CenterProfile::COUNTRIES[$data['country']]['vat_rate']
            : ($data['vat_rate'] ?? CenterProfile::COUNTRIES[$data['country']]['vat_rate']);
        CenterProfile::save(CenterProfile::KEY_VAT_RATE, (string) $vatRate);

        flash_msg('success', __('تم حفظ إعدادات المنشأة بنجاح.'));

        return redirect()->route('system.center-settings.index');
    }
}
