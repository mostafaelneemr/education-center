<?php

namespace App\Modules\System;

use App\Http\Requests\BulkCommunicationFormRequest;
use App\Http\Requests\ParentCommunicationFormRequest;
use App\Models\CommunicationTemplate;
use App\Models\Guardian;
use App\Services\ParentCommunicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * متحكم مراسلات أولياء الأمور (ParentCommunicationController)
 *
 * مسؤول عن:
 * - استعراض سجل المراسلات الموجهة لأولياء الأمور وفلترتها.
 * - إرسال رسائل فردية مصرح بها بناءً على علاقة الطالب بولي أمره.
 * - إرسال رسائل جماعية للأنشطة والإعلانات الهامة.
 * - معاينة القوالب النصية والمتغيرات مباشرة قبل الاعتماد والإرسال.
 */
class ParentCommunicationController extends SystemController
{
    protected $communicationService;

    public function __construct(ParentCommunicationService $communicationService)
    {
        parent::__construct();
        $this->communicationService = $communicationService;
    }

    public function index(Request $request)
    {
        if ($request->isDataTable) {
            return $this->communicationService->loadDataTableData($request);
        }

        return $this->view('communication.index', $this->communicationService->loadViewData());
    }

    public function create()
    {
        return $this->view('communication.create', $this->communicationService->create());
    }

    public function store(ParentCommunicationFormRequest $request)
    {
        $guardian = Guardian::findOrFail($request->guardian_id);
        $userId = Auth::guard('user')->id();

        $result = $this->communicationService->sendMessageToGuardian($guardian, $request->validated(), $userId);

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.communication.index')]
            );
        }

        return $this->fail($result['message']);
    }

    public function bulk(BulkCommunicationFormRequest $request)
    {
        $userId = Auth::guard('user')->id();
        $result = $this->communicationService->sendBulkMessage($request->validated(), $userId);

        if ($result['status']) {
            flash_msg('success', $result['message']);
            return $this->success(
                $result['message'],
                ['url' => route('system.communication.index')]
            );
        }

        return $this->fail($result['message']);
    }

    public function show($id)
    {
        return $this->view('communication.show', $this->communicationService->findById($id));
    }

    /**
     * معاينة محتوى القالب مع متغيرات تجريبية عبر Ajax
     */
    public function previewTemplate(Request $request)
    {
        $templateId = $request->template_id;
        if (!$templateId) {
            return response()->json(['subject' => '', 'body' => '']);
        }

        $sampleData = [
            'student_name'  => $request->student_name ?: __('محمد أحمد'),
            'guardian_name' => $request->guardian_name ?: __('أحمد علي'),
            'center_name'   => __('المركز التعليمي النموذجي'),
            'date'          => date('Y-m-d'),
            'time'          => date('H:i'),
            'classroom'     => __('فصل النجوم'),
            'plan_name'     => __('باقة الروضة الأساسية'),
            'expiry_date'   => date('Y-m-d', strtotime('+7 days')),
            'invoice_number'=> 'INV-' . date('Y') . '-0001',
            'total_amount'  => '2,500.00',
            'balance_due'   => '1,000.00',
            'payment_number'=> 'PAY-' . date('Y') . '-0001',
            'paid_amount'   => '1,500.00',
        ];

        $rendered = $this->communicationService->previewTemplate($templateId, $sampleData);

        return response()->json($rendered);
    }
}
