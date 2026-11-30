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
        Schema::create('fee_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('code', 50)->unique('uk_fee_plans_code');
            $table->enum('billing_cycle', ['monthly', 'term', 'annual', 'one_time'])->default('monthly');
            $table->enum('plan_type', ['full_time', 'half_day', 'hourly_pack', 'after_school'])->default('full_time');
            $table->unsignedTinyInteger('days_per_week')->default(5);
            $table->decimal('hours_per_day', 4, 2)->default(8.00);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('base_fee', 10, 2)->default(0.00);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'plan_type'], 'idx_fee_plans_active_type');
        });

        Schema::create('fee_package_addons', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('code', 50)->unique('uk_fee_addons_code');
            $table->enum('fee_type', ['recurring_monthly', 'one_time', 'per_hour', 'per_use'])->default('recurring_monthly');
            $table->decimal('default_amount', 10, 2)->default(0.00);
            $table->boolean('is_taxable')->default(false);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index('status', 'idx_addons_status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_package_addons');
        Schema::dropIfExists('fee_plans');
    }
};
