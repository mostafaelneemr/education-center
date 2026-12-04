<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * عمليات السنتر التعليمي (المرحلة الثانية / Sprint 4):
 * - جداول مواعيد المجموعات الأسبوعية (group_schedules)
 * - حصص المجموعات (group_sessions)
 * - حضور وغياب الطلاب بالحصة (session_attendances)
 * - كشوف حساب وتسويات المدرسين (teacher_settlements)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_group_id')->constrained('study_groups')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete()->cascadeOnUpdate();
            // 0 = الأحد ... 6 = السبت (متوافق مع Carbon::dayOfWeek)
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['day_of_week', 'room_id', 'is_active'], 'idx_schedule_room_day');
            $table->index(['day_of_week', 'teacher_id', 'is_active'], 'idx_schedule_teacher_day');
        });

        Schema::create('group_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_group_id')->constrained('study_groups')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('group_schedule_id')->nullable()->constrained('group_schedules')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete()->cascadeOnUpdate();
            $table->date('session_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->string('topic', 255)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['study_group_id', 'session_date'], 'idx_sessions_group_date');
            $table->index(['teacher_id', 'session_date', 'status'], 'idx_sessions_teacher_date');
        });

        Schema::create('session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_session_id')->constrained('group_sessions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('group_enrollment_id')->nullable()->constrained('group_enrollments')->nullOnDelete()->cascadeOnUpdate();
            $table->enum('status', ['present', 'late', 'absent', 'excused'])->default('present');
            $table->timestamp('checked_in_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->unsignedInteger('marked_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['group_session_id', 'child_id'], 'uq_session_attendance_student');
            $table->index(['child_id', 'status'], 'idx_session_attendance_child');
        });

        Schema::create('teacher_settlements', function (Blueprint $table) {
            $table->id();
            $table->string('settlement_number', 40)->unique();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('period_from');
            $table->date('period_to');
            $table->unsignedInteger('sessions_count')->default(0);
            $table->unsignedInteger('present_students_count')->default(0);
            $table->decimal('gross_amount', 12, 2)->default(0);
            $table->decimal('bonuses', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->enum('status', ['draft', 'paid', 'cancelled'])->default('draft');
            $table->date('paid_at')->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->json('breakdown')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['teacher_id', 'period_from', 'period_to'], 'idx_settlements_teacher_period');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_settlements');
        Schema::dropIfExists('session_attendances');
        Schema::dropIfExists('group_sessions');
        Schema::dropIfExists('group_schedules');
    }
};
