<?php

namespace App\Providers;

use App\Auth\DBSessionAuth;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Opcodes\LogViewer\Facades\LogViewer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if($this->app->environment('production')) {
            \URL::forceScheme('https');
            $this->app['request']->server->set('HTTPS', true);
        }

        set_time_limit(0);

        // المنطقة الزمنية حسب دولة المنشأة (مصر / السعودية) من صفحة "إعدادات المنشأة"
        $timezone = \App\Support\CenterProfile::get('timezone');
        if ($timezone && $timezone !== config('app.timezone') && !$this->app->runningUnitTests()) {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        }

        // DBSessionAuth Auth Provider
        Auth::extend('DBSessionAuth', function($app,$name, array $config) {
            $providerData = config('auth.providers.'.$config['provider']);
            return new DBSessionAuth($providerData['model'],$name);
        });

        // عارض السجلات (/system/logs) يكشف أخطاء النظام وبيانات حساسة:
        // متاح فقط لمستخدم مسجل دخول من مجموعة "super admin"
        LogViewer::auth(function ($request) {
            $user = auth('user')->user();

            return $user
                && (int) $user->permission_group_id === \Database\Seeders\SuperAdminPermissionSeeder::SUPER_ADMIN_GROUP_ID;
        });
    }
}
