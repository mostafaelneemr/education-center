<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * تحميل الجداول الأساسية للنظام (المستخدمون، الصلاحيات، الإعدادات، اللغات، الدول والمدن)
 * من الملف database/schema/base.sql عند التثبيت على قاعدة بيانات فارغة.
 *
 * هذا يسمح بتجهيز نسخة جديدة لأي عميل بأمر واحد:
 *     php artisan migrate --seed
 *
 * لا يحتوي الملف على أي مستخدمين أو بيانات شخصية؛ حساب المدير الأول يُنشأ عبر
 *     php artisan system:create-admin
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            // قاعدة بيانات قائمة بالفعل: لا شيء لتحميله
            return;
        }

        DB::unprepared(file_get_contents(database_path('schema/base.sql')));
    }

    public function down(): void
    {
        // لا يتم حذف الجداول الأساسية تلقائياً لحماية البيانات
    }
};
