<?php

namespace App\Modules\System\Center;

use App\Models\Teacher;
use App\Models\TeacherSettlement;
use App\Modules\System\SystemController;
use App\Services\Center\TeacherSettlementService;
use Illuminate\Http\Request;

/**
 * كشوف حساب وتسويات مستحقات المدرسين
 */
class SettlementController extends SystemController
{
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = 'حسابات ومستحقات المدرسين';
        $this->viewData['teachers'] = Teacher::orderBy('name')->pluck('name', 'id');
        $this->viewData['statuses'] = TeacherSettlement::STATUSES;

        $this->viewData['settlements'] = TeacherSettlement::with('teacher')
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->teacher_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return $this->view('center.settlements.index', $this->viewData);
    }

    public function create(Request $request, TeacherSettlementService $service)
    {
        $this->viewData['pageTitle'] = 'إصدار كشف مستحقات مدرس';
        $this->viewData['teachers'] = Teacher::orderBy('name')->pluck('name', 'id');
        $this->viewData['selectedTeacherId'] = $request->input('teacher_id');
        $this->viewData['periodFrom'] = $request->input('period_from', now()->startOfMonth()->toDateString());
        $this->viewData['periodTo'] = $request->input('period_to', now()->toDateString());
        $this->viewData['preview'] = null;

        if ($request->filled('teacher_id')) {
            $teacher = Teacher::find($request->input('teacher_id'));
            if ($teacher) {
                $this->viewData['preview'] = $service->calculate(
                    $teacher,
                    $this->viewData['periodFrom'],
                    $this->viewData['periodTo']
                );
            }
        }

        return $this->view('center.settlements.create', $this->viewData);
    }

    public function preview(Request $request, TeacherSettlementService $service)
    {
        $data = $request->validate([
            'teacher_id'  => 'required|exists:teachers,id',
            'period_from' => 'required|date',
            'period_to'   => 'required|date|after_or_equal:period_from',
        ]);

        $teacher = Teacher::findOrFail($data['teacher_id']);

        return response()->json($service->calculate($teacher, $data['period_from'], $data['period_to']));
    }

    public function store(Request $request, TeacherSettlementService $service)
    {
        $data = $request->validate([
            'teacher_id'  => 'required|exists:teachers,id',
            'period_from' => 'required|date',
            'period_to'   => 'required|date|after_or_equal:period_from',
            'bonuses'     => 'nullable|numeric|min:0|max:9999999',
            'deductions'  => 'nullable|numeric|min:0|max:9999999',
            'notes'       => 'nullable|string|max:2000',
        ], [], [
            'teacher_id'  => 'المدرس',
            'period_from' => 'من تاريخ',
            'period_to'   => 'إلى تاريخ',
            'bonuses'     => 'المكافآت',
            'deductions'  => 'الخصومات',
        ]);

        $teacher = Teacher::findOrFail($data['teacher_id']);
        $settlement = $service->create($teacher, $data);
        flash_msg('success', 'تم إصدار كشف المستحقات رقم ' . $settlement->settlement_number);

        return redirect()->route('system.center.settlements.show', $settlement->id);
    }

    public function show($id)
    {
        $settlement = TeacherSettlement::with(['teacher', 'createdBy'])->findOrFail($id);
        $this->viewData['pageTitle'] = 'كشف مستحقات: ' . $settlement->settlement_number;
        $this->viewData['settlement'] = $settlement;
        $this->viewData['paymentMethods'] = TeacherSettlement::PAYMENT_METHODS;

        return $this->view('center.settlements.show', $this->viewData);
    }

    public function markPaid(Request $request, $id, TeacherSettlementService $service)
    {
        $settlement = TeacherSettlement::with('teacher')->findOrFail($id);
        $data = $request->validate([
            'paid_at'          => 'required|date',
            'payment_method'   => 'required|in:' . implode(',', array_keys(TeacherSettlement::PAYMENT_METHODS)),
            'reference_number' => 'nullable|string|max:100',
        ], [], [
            'paid_at'        => 'تاريخ الصرف',
            'payment_method' => 'طريقة الصرف',
        ]);

        $service->markPaid($settlement, $data);
        flash_msg('success', 'تم تسجيل صرف المستحقات بنجاح.');

        return redirect()->route('system.center.settlements.show', $settlement->id);
    }

    public function cancel($id, TeacherSettlementService $service)
    {
        $settlement = TeacherSettlement::with('teacher')->findOrFail($id);
        $service->cancel($settlement);
        flash_msg('success', 'تم إلغاء كشف المستحقات.');

        return redirect()->route('system.center.settlements.show', $settlement->id);
    }

    public function receipt($id)
    {
        $settlement = TeacherSettlement::with(['teacher', 'createdBy'])->findOrFail($id);

        return view('system.center.settlements.receipt', ['settlement' => $settlement]);
    }
}
