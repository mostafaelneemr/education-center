<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

/**
 * إعادة نسخة الديمو لحالتها الأصلية (حذف كل ما أضافه الزوار وإعادة البيانات التجريبية).
 * يعمل فقط عند DEMO_MODE=true حتى لا يُشغَّل بالخطأ على سيرفر عميل حقيقي.
 */
class ResetDemoCommand extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Wipe the demo database and reload the sample data (DEMO_MODE only).';

    public function handle(): int
    {
        if (!config('demo.enabled')) {
            $this->error('DEMO_MODE is not enabled. Refusing to wipe this database.');
            return Command::FAILURE;
        }

        // نحتفظ بدولة المنشأة التي اختارها الزائر (مصر / السعودية) بعد مسح البيانات
        $country = \App\Support\CenterProfile::country();

        $this->call('migrate:fresh', ['--force' => true, '--seed' => true]);

        \App\Support\CenterProfile::flush();
        \App\Support\CenterProfile::save(\App\Support\CenterProfile::KEY_COUNTRY, $country);

        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        $this->info('Demo data has been reset.');

        return Command::SUCCESS;
    }
}
