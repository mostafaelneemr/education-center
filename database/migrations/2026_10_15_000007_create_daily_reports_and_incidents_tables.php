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
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('report_date');
            $table->integer('recorded_by_user_id');
            $table->enum('overall_mood', ['very_happy', 'happy', 'calm', 'fussy', 'tired', 'sad', 'sick'])->default('happy');
            $table->time('nap_start_time')->nullable();
            $table->time('nap_end_time')->nullable();
            $table->enum('nap_quality', ['peaceful', 'restless', 'short', 'did_not_sleep'])->nullable();
            $table->text('potty_diaper_summary')->nullable();
            $table->text('activities_summary_ar')->nullable();
            $table->text('activities_summary_en')->nullable();
            $table->text('learning_notes_ar')->nullable();
            $table->text('learning_notes_en')->nullable();
            $table->text('special_instructions_for_parent')->nullable();
            $table->boolean('is_published_to_parents')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->foreign('recorded_by_user_id')->references('id')->on('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->unique(['child_id', 'report_date'], 'uk_daily_report_child_date');
            $table->index(['classroom_id', 'report_date'], 'idx_daily_report_classroom_date');
            $table->index('recorded_by_user_id', 'idx_daily_report_recorded_by');
        });

        Schema::create('daily_report_meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_report_id')->constrained('daily_reports')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('meal_type', ['breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'bottle_feed']);
            $table->time('meal_time')->nullable();
            $table->string('food_offered_ar', 150);
            $table->string('food_offered_en', 150);
            $table->enum('intake_portion', ['all', 'most', 'half', 'little', 'refused'])->default('all');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('daily_report_id', 'idx_meals_report');
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->nullOnDelete()->cascadeOnUpdate();
            $table->date('incident_date');
            $table->time('incident_time');
            $table->string('location_ar', 100);
            $table->string('location_en', 100);
            $table->enum('incident_type', [
                'scrape_cut',
                'fall',
                'bump_bruise',
                'bite',
                'allergic_reaction',
                'choking',
                'burn',
                'fever_illness',
                'other'
            ]);
            $table->enum('severity', ['minor', 'moderate', 'severe', 'critical'])->default('minor');
            $table->text('description_ar');
            $table->text('description_en');
            $table->text('first_aid_administered_ar')->nullable();
            $table->text('first_aid_administered_en')->nullable();
            $table->integer('first_aid_provider_user_id')->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->timestamp('parent_notified_at')->nullable();
            $table->enum('parent_notification_method', ['phone_call', 'in_person', 'whatsapp_sms', 'portal_app'])->nullable();
            $table->text('parent_feedback')->nullable();
            $table->integer('witness_user_id')->nullable();
            $table->integer('reported_by_user_id');
            $table->integer('supervisor_reviewed_by_user_id')->nullable();
            $table->text('supervisor_action_notes')->nullable();
            $table->enum('status', ['reported', 'parent_acknowledged', 'under_review', 'resolved'])->default('reported');
            $table->timestamps();

            $table->foreign('first_aid_provider_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('witness_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('reported_by_user_id')->references('id')->on('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('supervisor_reviewed_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();

            $table->index(['child_id', 'incident_date'], 'idx_incidents_child_date');
            $table->index(['severity', 'status'], 'idx_incidents_severity');
            $table->index('reported_by_user_id', 'idx_incidents_reported_by');
            $table->index('first_aid_provider_user_id', 'idx_incidents_first_aid_by');
            $table->index('supervisor_reviewed_by_user_id', 'idx_incidents_supervisor');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('daily_report_meals');
        Schema::dropIfExists('daily_reports');
    }
};
