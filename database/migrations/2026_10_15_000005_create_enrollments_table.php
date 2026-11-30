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
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('enrollment_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'completed', 'transferred', 'withdrawn', 'suspended'])->default('active');
            $table->text('notes')->nullable();
            $table->integer('created_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index(['child_id', 'academic_year_id', 'status'], 'idx_enrollment_lookup');
            $table->index(['classroom_id', 'status'], 'idx_enrollment_classroom');
            $table->index('created_by_user_id', 'idx_enrollment_created_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
