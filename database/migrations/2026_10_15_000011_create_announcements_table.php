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
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title_ar', 200);
            $table->string('title_en', 200);
            $table->text('content_ar');
            $table->text('content_en');
            $table->enum('type', ['general', 'emergency', 'event', 'holiday', 'classroom_specific', 'fee_reminder'])->default('general');
            $table->enum('target_audience', ['all', 'guardians', 'staff', 'specific_classroom'])->default('all');
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->cascadeOnUpdate();
            $table->dateTime('publish_date');
            $table->dateTime('expire_date')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->enum('status', ['draft', 'published', 'archived'])->default('published');
            $table->string('attachment_path', 255)->nullable();
            $table->integer('created_by_user_id');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by_user_id')->references('id')->on('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->index(['target_audience', 'status', 'publish_date'], 'idx_announcements_audience_status');
            $table->index('classroom_id', 'idx_announcements_classroom');
            $table->index('academic_year_id', 'idx_announcements_academic_year');
            $table->index('created_by_user_id', 'idx_announcements_created_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
