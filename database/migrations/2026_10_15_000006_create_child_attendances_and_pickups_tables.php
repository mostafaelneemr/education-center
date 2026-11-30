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
        Schema::create('child_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'absent', 'late', 'excused', 'sick'])->default('present');
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->integer('check_in_by_user_id')->nullable();
            $table->integer('check_out_by_user_id')->nullable();
            $table->decimal('body_temperature', 4, 1)->nullable();
            $table->text('health_observations')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('check_in_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('check_out_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->unique(['child_id', 'attendance_date'], 'uk_child_date_attendance');
            $table->index(['classroom_id', 'attendance_date'], 'idx_attendance_classroom_date');
            $table->index('status', 'idx_attendance_status');
            $table->index('check_in_by_user_id', 'idx_attendance_checkin_user');
            $table->index('check_out_by_user_id', 'idx_attendance_checkout_user');
        });

        Schema::create('child_pickup_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('attendance_id')->nullable()->constrained('child_attendances')->nullOnDelete()->cascadeOnUpdate();
            $table->date('pickup_date');
            $table->time('pickup_time');
            $table->enum('pickup_person_type', ['guardian', 'authorized_pickup', 'emergency_contact', 'other']);
            $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('authorized_pickup_id')->nullable()->constrained('child_authorized_pickups')->nullOnDelete()->cascadeOnUpdate();
            $table->string('person_name', 100);
            $table->string('person_national_id', 30)->nullable();
            $table->string('person_phone', 30)->nullable();
            $table->integer('dispatched_by_user_id');
            $table->enum('verification_method', ['pin_code', 'id_card', 'photo_match', 'staff_recognition'])->default('id_card');
            $table->string('signature_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('dispatched_by_user_id')->references('id')->on('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->index(['child_id', 'pickup_date'], 'idx_pickup_child_date');
            $table->index('guardian_id', 'idx_pickup_guardian');
            $table->index('authorized_pickup_id', 'idx_pickup_authorized');
            $table->index('dispatched_by_user_id', 'idx_pickup_dispatched_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('child_pickup_records');
        Schema::dropIfExists('child_attendances');
    }
};
