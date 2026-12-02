<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * في السنتر التعليمي الطالب يُسجل غالباً باسمه العربي فقط، وتاريخ الميلاد ليس إلزامياً.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE children MODIFY first_name_en VARCHAR(50) NOT NULL DEFAULT ''");
        DB::statement("ALTER TABLE children MODIFY last_name_en VARCHAR(50) NOT NULL DEFAULT ''");
        DB::statement('ALTER TABLE children MODIFY dob DATE NULL');
        DB::statement("ALTER TABLE guardians MODIFY first_name_en VARCHAR(50) NOT NULL DEFAULT ''");
        DB::statement("ALTER TABLE guardians MODIFY last_name_en VARCHAR(50) NOT NULL DEFAULT ''");
    }

    public function down(): void
    {
        // لا نعيد القيود حتى لا تفشل البيانات المسجلة بدونها
    }
};
