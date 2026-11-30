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
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false);
            $table->enum('status', ['upcoming', 'active', 'closed'])->default('upcoming');
            $table->timestamps();

            $table->index(['start_date', 'end_date'], 'idx_academic_years_dates');
            $table->index(['status', 'is_active'], 'idx_academic_years_status');
        });

        Schema::create('age_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->unsignedSmallInteger('min_age_months');
            $table->unsignedSmallInteger('max_age_months');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['min_age_months', 'max_age_months'], 'idx_age_groups_range');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('age_groups');
        Schema::dropIfExists('academic_years');
    }
};
