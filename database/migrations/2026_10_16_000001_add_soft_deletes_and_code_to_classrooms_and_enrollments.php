<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add softDeletes and room_number index to classrooms if not exists
        Schema::table('classrooms', function (Blueprint $table) {
            if (!Schema::hasColumn('classrooms', 'deleted_at')) {
                $table->softDeletes()->after('updated_at');
            }
        });

        // 2. Add enrollment_code, softDeletes, and expand status enum on enrollments
        Schema::table('enrollments', function (Blueprint $table) {
            if (!Schema::hasColumn('enrollments', 'enrollment_code')) {
                $table->string('enrollment_code', 50)->nullable()->unique('uk_enrollment_code')->after('id');
            }
            if (!Schema::hasColumn('enrollments', 'deleted_at')) {
                $table->softDeletes()->after('updated_at');
            }
        });

        // Expand status enum to include 'pending' and 'cancelled' in a backward-compatible manner
        DB::statement("ALTER TABLE `enrollments` MODIFY COLUMN `status` ENUM('pending', 'active', 'completed', 'transferred', 'withdrawn', 'cancelled') NOT NULL DEFAULT 'active'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('enrollments', 'enrollment_code')) {
                $table->dropUnique('uk_enrollment_code');
                $table->dropColumn('enrollment_code');
            }
            if (Schema::hasColumn('enrollments', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        DB::statement("ALTER TABLE `enrollments` MODIFY COLUMN `status` ENUM('active', 'completed', 'transferred', 'withdrawn', 'suspended') NOT NULL DEFAULT 'active'");

        Schema::table('classrooms', function (Blueprint $table) {
            if (Schema::hasColumn('classrooms', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
