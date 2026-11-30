<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\SuperAdminPermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * إنشاء حساب المدير الأول لنسخة عميل جديد.
 *
 * php artisan system:create-admin --name="مدير الحضانة" --email=admin@client.com
 * (تُطلب كلمة المرور بشكل تفاعلي إن لم تُمرَّر عبر --password)
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'system:create-admin
                            {--name= : اسم المدير}
                            {--email= : البريد الإلكتروني للدخول}
                            {--mobile= : رقم الجوال (اختياري)}
                            {--password= : كلمة المرور (يفضل تركها لتُطلب بشكل آمن)}
                            {--force-reset : إجبار المدير على تغيير كلمة المرور عند أول دخول}';

    protected $description = 'Create the first super-admin user for a new client installation.';

    public function handle(): int
    {
        $name     = $this->option('name') ?: $this->ask('Admin name');
        $email    = $this->option('email') ?: $this->ask('Admin email');
        $password = $this->option('password') ?: $this->secret('Password (min 8 characters)');

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name'     => 'required|string|max:32',
                'email'    => 'required|email|max:96|unique:users,email',
                'password' => 'required|string|min:8',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return Command::FAILURE;
        }

        $user = User::create([
            'name'                 => $name,
            'email'                => $email,
            'mobile'               => $this->option('mobile'),
            'password'             => Hash::make($password),
            'status'               => 1,
            'permission_group_id'  => SuperAdminPermissionSeeder::SUPER_ADMIN_GROUP_ID,
            'default_language'     => 'ar',
            'force_reset_password' => $this->option('force-reset') ? 1 : 0,
        ]);

        $this->info("Admin user #{$user->id} ({$user->email}) created.");

        return Command::SUCCESS;
    }
}
