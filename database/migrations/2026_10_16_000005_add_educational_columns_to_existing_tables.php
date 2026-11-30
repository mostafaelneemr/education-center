<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        // 1. Extend Enrollments with Grade Level and Curriculum Track
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('grade_level_id')->nullable()->after('classroom_id')->constrained('grade_levels')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('curriculum_track_id')->nullable()->after('grade_level_id')->constrained('curriculum_tracks')->nullOnDelete()->cascadeOnUpdate();

            $table->index('grade_level_id', 'idx_enrollments_grade_level');
            $table->index('curriculum_track_id', 'idx_enrollments_curriculum_track');
        });

        // 2. Extend Children with Student Identification and School Info
        Schema::table('children', function (Blueprint $table) {
            $table->string('student_code', 50)->nullable()->unique('uk_children_student_code')->after('id');
            $table->string('school_name', 150)->nullable()->after('nationality');
            $table->string('embassy_seating_number', 50)->nullable()->after('school_name');

            $table->index('school_name', 'idx_children_school_name');
            $table->index('embassy_seating_number', 'idx_children_embassy_seating');
        });

        // 3. Extend Classrooms with Facility Type
        Schema::table('classrooms', function (Blueprint $table) {
            $table->string('facility_type', 50)->default('general_classroom')->after('capacity');
            $table->index('facility_type', 'idx_classrooms_facility_type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['grade_level_id']);
            $table->dropForeign(['curriculum_track_id']);
            $table->dropIndex('idx_enrollments_grade_level');
            $table->dropIndex('idx_enrollments_curriculum_track');
            $table->dropColumn(['grade_level_id', 'curriculum_track_id']);
        });

        Schema::table('children', function (Blueprint $table) {
            $table->dropUnique('uk_children_student_code');
            $table->dropIndex('idx_children_school_name');
            $table->dropIndex('idx_children_embassy_seating');
            $table->dropColumn(['student_code', 'school_name', 'embassy_seating_number']);
        });

        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropIndex('idx_classrooms_facility_type');
            $table->dropColumn(['facility_type']);
        });
    }
};
