<?php

namespace App\Modules\System;

use App\Http\Requests\CommunicationTemplateFormRequest;
use App\Models\CommunicationTemplate;
use Datatables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * متحكم قوالب الرسائل والإشعارات (CommunicationTemplateController)
 *
 * مسؤول عن:
 * - إدارة قوالب الرسائل (إضافة، تعديل، تعطيل، حذف).
 * - توفير المتغيرات المعتمدة (Approved Placeholders) للمستخدم لتضمينها في القوالب.
 */
class CommunicationTemplateController extends SystemController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            $query = CommunicationTemplate::select('communication_templates.*');

            return Datatables::eloquent($query)
                ->editColumn('name', function ($data) {
                    return '<span class="fw-bold text-dark">' . e($data->name) . '</span><br><small class="text-muted">' . e($data->code) . '</small>';
                })
                ->editColumn('category', function ($data) {
                    return '<span class="badge badge-light-primary">' . e(__($data->category)) . '</span>';
                })
                ->editColumn('channel', function ($data) {
                    return '<span class="badge badge-light-info">' . e(__($data->channel)) . '</span>';
                })
                ->editColumn('language', function ($data) {
                    return $data->language === 'ar' ? 'العربية' : 'English';
                })
                ->editColumn('is_active', function ($data) {
                    return $data->is_active
                        ? '<span class="badge badge-success">' . __('نشط') . '</span>'
                        : '<span class="badge badge-danger">' . __('معطل') . '</span>';
                })
                ->addColumn('action', function ($data) {
                    $btns = '<div class="btn-group">';
                    $btns .= '<a href="' . route('system.communication-template.edit', $data->id) . '" class="btn btn-sm btn-primary" title="' . __('تعديل') . '"><i class="fa fa-edit"></i></a>';
                    $btns .= '<button type="button" class="btn btn-sm btn-danger delete-template-btn" data-id="' . $data->id . '" title="' . __('حذف') . '"><i class="fa fa-trash"></i></button>';
                    $btns .= '</div>';
                    return $btns;
                })
                ->escapeColumns([])
                ->make(true);
        }

        $this->viewData['pageTitle'] = __('قوالب الرسائل والإشعارات');
        $this->viewData['breadcrumb'] = [
            ['text' => __('مركز الاتصال')],
            ['text' => __('قوالب الرسائل'), 'url' => route('system.communication-template.index')],
        ];

        $this->viewData['datatableID'] = 'templates-table';
        $this->viewData['datatableURL'] = route('system.communication-template.index');
        $this->viewData['datatableVar'] = md5('templates-table');
        $this->viewData['dataTableSort'] = ['column' => 0, 'order' => 'asc'];
        $this->viewData['tableColumns'] = [
            __('اسم وكود القالب'),
            __('التصنيف'),
            __('القناة'),
            __('اللغة'),
            __('الحالة'),
            __('الخيارات'),
        ];
        $this->viewData['jsColumns'] = [
            'name'      => 'name',
            'category'  => 'category',
            'channel'   => 'channel',
            'language'  => 'language',
            'is_active' => 'is_active',
            'action'    => 'action',
        ];

        return $this->view('communication.templates.index', $this->viewData);
    }

    public function create()
    {
        $this->viewData['pageTitle'] = __('إضافة قالب رسائل جديد');
        $this->viewData['breadcrumb'] = [
            ['text' => __('مركز الاتصال')],
            ['text' => __('قوالب الرسائل'), 'url' => route('system.communication-template.index')],
            ['text' => __('إضافة جديد')],
        ];

        $this->viewData['placeholders'] = CommunicationTemplate::approvedPlaceholders();
        return $this->view('communication.templates.create', $this->viewData);
    }

    public function store(CommunicationTemplateFormRequest $request)
    {
        $data = $request->validated();
        $data['created_by_user_id'] = Auth::guard('user')->id();

        $template = CommunicationTemplate::create($data);

        flash_msg('success', __('تم حفظ قالب الرسائل بنجاح.'));
        return $this->success(
            __('تم حفظ قالب الرسائل بنجاح.'),
            ['url' => route('system.communication-template.index')]
        );
    }

    public function edit($id)
    {
        $template = CommunicationTemplate::findOrFail($id);

        $this->viewData['pageTitle'] = __('تعديل قالب الرسائل') . ' ' . $template->name;
        $this->viewData['breadcrumb'] = [
            ['text' => __('مركز الاتصال')],
            ['text' => __('قوالب الرسائل'), 'url' => route('system.communication-template.index')],
            ['text' => __('تعديل')],
        ];

        $this->viewData['result'] = $template;
        $this->viewData['placeholders'] = CommunicationTemplate::approvedPlaceholders();
        return $this->view('communication.templates.create', $this->viewData);
    }

    public function update(CommunicationTemplateFormRequest $request, $id)
    {
        $template = CommunicationTemplate::findOrFail($id);
        $template->update($request->validated());

        flash_msg('success', __('تم تحديث قالب الرسائل بنجاح.'));
        return $this->success(
            __('تم تحديث قالب الرسائل بنجاح.'),
            ['url' => route('system.communication-template.index')]
        );
    }

    public function destroy($id)
    {
        $template = CommunicationTemplate::findOrFail($id);
        $template->delete();

        return $this->success(__('تم حذف القالب بنجاح.'));
    }
}
