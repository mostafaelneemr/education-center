<?php

namespace App\Modules\System\Center;

use App\Models\Branch;
use App\Models\Room;
use App\Modules\System\SystemController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoomController extends SystemController
{
    public function index(Request $request)
    {
        $this->viewData['pageTitle'] = 'القاعات';
        $this->viewData['branches'] = Branch::orderBy('id')->pluck('name', 'id');
        $this->viewData['rooms'] = Room::with('branch')->withCount(['groups' => fn ($q) => $q->where('status', 'active')])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->orderBy('branch_id')->orderBy('name')->get();

        return $this->view('center.rooms.index', $this->viewData);
    }

    public function create()
    {
        $this->viewData['pageTitle'] = 'إضافة قاعة';
        $this->viewData['branches'] = Branch::active()->orderBy('id')->pluck('name', 'id');

        return $this->view('center.rooms.form', $this->viewData);
    }

    public function store(Request $request)
    {
        Room::create($this->validated($request));
        flash_msg('success', 'تم إضافة القاعة.');

        return redirect()->route('system.center.rooms.index');
    }

    public function edit($id)
    {
        $this->viewData['pageTitle'] = 'تعديل قاعة';
        $this->viewData['room'] = Room::findOrFail($id);
        $this->viewData['branches'] = Branch::orderBy('id')->pluck('name', 'id');

        return $this->view('center.rooms.form', $this->viewData);
    }

    public function update(Request $request, $id)
    {
        $room = Room::findOrFail($id);
        $room->update($this->validated($request, $room));
        flash_msg('success', 'تم تحديث القاعة.');

        return redirect()->route('system.center.rooms.index');
    }

    private function validated(Request $request, ?Room $room = null): array
    {
        $data = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'name'      => ['required', 'string', 'max:100',
                Rule::unique('rooms', 'name')->where('branch_id', $request->branch_id)->whereNull('deleted_at')->ignore($room?->id)],
            'capacity'  => 'required|integer|min:1|max:1000',
            'notes'     => 'nullable|string|max:2000',
        ], ['name.unique' => 'يوجد قاعة بنفس الاسم في هذا الفرع.'],
           ['branch_id' => 'الفرع', 'name' => 'اسم القاعة', 'capacity' => 'السعة']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
