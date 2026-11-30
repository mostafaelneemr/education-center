<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('child_attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('child_attendances', 'enrollment_id')) {
                $table->foreignId('enrollment_id')
                    ->nullable()
                    ->after('classroom_id')
                    ->constrained('enrollments')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }

            if (!Schema::hasColumn('child_attendances', 'deleted_at')) {
                $table->softDeletes()->after('remarks');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('child_attendances', function (Blueprint $table) {
            if (Schema::hasColumn('child_attendances', 'enrollment_id')) {
                $table->dropForeign(['enrollment_id']);
                $table->dropColumn('enrollment_id');
            }

            if (Schema::hasColumn('child_attendances', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
