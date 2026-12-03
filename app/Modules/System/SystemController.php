<?php

namespace App\Modules\System;

use App\Http\Controllers\Controller;

use App\Models\Driver;
use App\Models\Order;
use Datatables;
use App\Notifications\General;

class SystemController extends Controller{

    protected $viewData = [
        'breadcrumb'=> []
    ];

    public function __construct(){

        $this->middleware(['auth:user','check_password_reset']);
    }

    protected function view($file,array $data = [], $mergeData = []){
        return view('system.'.$file,$data, $mergeData);
    }

    /**
     * تعيين عنوان الصفحة الحالي
     */
    public function pageTitle(string $title): void
    {
        $this->viewData['pageTitle'] = __($title);
    }

    /**
     * إضافة عنصر إلى مسار التنقل (Breadcrumb)
     */
    public function breadcrumb(string $text, string $url = ''): void
    {
        $data = ['text' => __($text)];
        if (!empty($url)) {
            $data['url'] = \Illuminate\Support\Facades\Route::has($url) ? route($url) : url($url);
        }
        $this->viewData['breadcrumb'][] = $data;
    }

    protected function response($status,$code = '200',$message = 'Done',$data = []) {

        return response([
            'status'=> $status,
            'code'=> $code,
            'message'=> $message,
            'data'=> $data
        ], $code);

    }

    protected function success($message = 'Done',$data = []) {
        return $this->response(true,200,$message,(Array)$data);
    }

    protected function fail($message = 'Done',$data = []) {
        return $this->response(false,400,$message,(Array)$data);
    }

    protected function respondSuccess(\Illuminate\Http\Request $request, string $message, ?string $redirectUrl = null, array $data = [])
    {
        flash_msg('success', $message);

        if ($redirectUrl !== null && !isset($data['url'])) {
            $data['url'] = $redirectUrl;
        }

        if ($request->expectsJson() || $request->ajax()) {
            return $this->success($message, $data);
        }

        return $redirectUrl ? redirect()->to($redirectUrl) : back();
    }

    protected function respondFail(\Illuminate\Http\Request $request, string $message)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return $this->fail($message);
        }

        flash_msg('danger', $message);

        return back()->withInput();
    }


    public function dashboard(\Illuminate\Http\Request $request){

        $this->viewData['breadcrumb'][] = [
            'text'=> __('Dashboard')
        ];
        $this->viewData['pageTitle'] = __('Dashboard');
         return $this->view('dashboard',$this->viewData);
    }

    public function ux(\Illuminate\Http\Request $request){

        $this->viewData['breadcrumb'][] = [
            'text'=> __('UX')
        ];
        $this->viewData['pageTitle'] = __('UX');
        return $this->view('ux',$this->viewData);
    }


}
