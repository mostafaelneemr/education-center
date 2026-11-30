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
        // 1. Educational Stages
        Schema::create('educational_stages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->unsignedInteger('order_index')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'order_index'], 'idx_stages_active_order');
        });

        // 2. Grade Levels
        Schema::create('grade_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->unsignedTinyInteger('year_number')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['educational_stage_id', 'is_active'], 'idx_grade_levels_stage_active');
        });

        // 3. Curriculum Tracks
        Schema::create('curriculum_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('country_code', 10)->nullable()->default('EGY');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active', 'idx_curriculum_tracks_active');
        });

        // 4. Subjects
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('department', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active', 'idx_subjects_active');
        });

        // 5. Grade Subjects (Subject + Grade + Curriculum Track Mapping)
        Schema::create('grade_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('curriculum_track_id')->constrained('curriculum_tracks')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete()->cascadeOnUpdate();
            $table->decimal('full_marks', 8, 2)->nullable();
            $table->decimal('pass_marks', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['grade_level_id', 'curriculum_track_id', 'subject_id'], 'uk_grade_track_subject');
        });

        // 6. Study Groups (Academic Class Sections)
        Schema::create('study_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('grade_subject_id')->constrained('grade_subjects')->cascadeOnDelete()->cascadeOnUpdate();
            // user_id references users.id (which is signed int(11) in existing database)
            $table->integer('teacher_user_id')->nullable();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete()->cascadeOnUpdate();
            $table->unsignedInteger('max_capacity')->default(20);
            $table->enum('gender_restriction', ['all', 'male', 'female'])->default('all');
            $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('teacher_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index(['academic_year_id', 'status'], 'idx_study_groups_year_status');
            $table->index('grade_subject_id', 'idx_study_groups_grade_subject');
            $table->index('teacher_user_id', 'idx_study_groups_teacher');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('study_groups');
        Schema::dropIfExists('grade_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('curriculum_tracks');
        Schema::dropIfExists('grade_levels');
        Schema::dropIfExists('educational_stages');
    }
};
