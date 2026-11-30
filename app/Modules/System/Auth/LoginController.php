<?php

namespace App\Modules\System\Auth;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\Request;
use App\Modules\System\SystemController;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends SystemController
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    function showLoginForm()
    {
        return parent::view('auth.login');
    }

    protected $redirectTo = '/system';

  
    public function __construct()
    {
        $this->middleware('guest:user')->except('logout','updatePassword');
    }

    public function guard()
    {
        return \Auth::guard('user');
    }

    public function login(LoginRequest $request)
    {
        // حماية من تخمين كلمات المرور: 5 محاولات خاطئة لكل (بريد + IP) ثم إيقاف مؤقت
        $throttleKey = Str::lower((string) $request->email) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return $this->response(false, 429, __('Too many login attempts. Please try again in :seconds seconds.', ['seconds' => $seconds]));
        }

        $user = User::where('email', $request->email)->where('status', 1)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return $this->fail(__('Wrong Email or Password'));
        }

        RateLimiter::clear($throttleKey);

        // تجديد معرّف الجلسة لمنع هجمات تثبيت الجلسة (Session Fixation)
        $request->session()->regenerate();
        \Auth::guard('user')->loginUsingId($user->id);

        $defaultRoute = $user->permission_group->new_admin_default_route ?? null;
        $route = $defaultRoute ? route($defaultRoute) : route('system.dashboard');

        return $this->success(__('Logged In successfully'), ['url' => $route]);
    }


    protected function logout(Request $request)
    {
        $this->guard()->logout();
        $request->session()->invalidate();
        return redirect('/system/login');
    }

    public function updatePassword(ResetPasswordRequest $request)
    {
        $user =  auth('user')->user() ;
        $user->update(['force_reset_password' => 0,'password'=>Hash::make($request->password)]);
        return $this->success(__('Password reset successfully!'), ['url' => route('system.dashboard')]);
    }

}
