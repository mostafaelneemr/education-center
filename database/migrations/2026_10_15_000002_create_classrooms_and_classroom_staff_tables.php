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
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('age_group_id')->constrained('age_groups')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('room_number', 50)->nullable();
            $table->unsignedSmallInteger('capacity')->default(15);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->timestamps();

            $table->index('age_group_id', 'idx_classrooms_age_group');
            $table->index('status', 'idx_classrooms_status');
        });

        Schema::create('classroom_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete()->cascadeOnUpdate();
            // user_id references users.id (which is signed int(11) in existing database)
            $table->integer('user_id');
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('role', ['lead_teacher', 'assistant_teacher', 'nanny', 'shadow_teacher', 'nurse', 'other'])->default('lead_teacher');
            $table->date('assigned_from');
            $table->date('assigned_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->unique(['classroom_id', 'user_id', 'academic_year_id', 'role'], 'uk_classroom_staff');
            $table->index('user_id', 'idx_classroom_staff_user');
            $table->index('academic_year_id', 'idx_classroom_staff_year');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('classroom_staff');
        Schema::dropIfExists('classrooms');
    }
};
