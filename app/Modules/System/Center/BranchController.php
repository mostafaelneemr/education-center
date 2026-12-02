<?php

namespace App\Modules\System\Center;

use App\Models\Branch;
use App\Modules\System\SystemController;
use Illuminate\Http\Request;

class BranchController extends SystemController
{
    public function index()
    {
        $this->viewData['pageTitle'] = 'الفروع';
        $this->viewData['branches'] = Branch::withCount(['rooms', 'groups'])->orderBy('id')->get();

        return $this->view('center.branches.index', $this->viewData);
    }

    public function create()
    {
        $this->viewData['pageTitle'] = 'إضافة فرع';

        return $this->view('center.branches.form', $this->viewData);
    }

    public function store(Request $request)
    {
        Branch::create($this->validated($request));
        flash_msg('success', 'تم إضافة الفرع.');

        return redirect()->route('system.center.branches.index');
    }

    public function edit($id)
    {
        $this->viewData['pageTitle'] = 'تعديل فرع';
        $this->viewData['branch'] = Branch::findOrFail($id);

        return $this->view('center.branches.form', $this->viewData);
    }

    public function update(Request $request, $id)
    {
        Branch::findOrFail($id)->update($this->validated($request));
        flash_msg('success', 'تم تحديث الفرع.');

        return redirect()->route('system.center.branches.index');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'    => 'required|string|max:150',
            'address' => 'nullable|string|max:255',
            'phone'   => 'nullable|string|max:30',
            'notes'   => 'nullable|string|max:2000',
        ], [], ['name' => 'اسم الفرع', 'address' => 'العنوان', 'phone' => 'الهاتف']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
