<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Upgrade fee_plans with package fields
        Schema::table('fee_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_plans', 'included_days')) {
                $table->unsignedSmallInteger('included_days')->nullable()->after('hours_per_day');
            }
            if (!Schema::hasColumn('fee_plans', 'included_hours')) {
                $table->decimal('included_hours', 8, 2)->nullable()->after('included_days');
            }
            if (!Schema::hasColumn('fee_plans', 'validity_days')) {
                $table->unsignedSmallInteger('validity_days')->nullable()->after('included_hours');
            }
            if (!Schema::hasColumn('fee_plans', 'registration_fee')) {
                $table->decimal('registration_fee', 10, 2)->default(0.00)->after('base_fee');
            }
            if (!Schema::hasColumn('fee_plans', 'currency')) {
                $table->string('currency', 10)->default('SAR')->after('registration_fee');
            }
        });

        // Convert plan_type enum to varchar(50) to support all package and monthly types
        DB::statement("ALTER TABLE fee_plans MODIFY COLUMN plan_type VARCHAR(50) NOT NULL DEFAULT 'monthly'");

        // 2. Upgrade child_subscriptions with package balance, agreed price, and enrollment_id
        Schema::table('child_subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('child_subscriptions', 'enrollment_id')) {
                $table->foreignId('enrollment_id')
                    ->nullable()
                    ->after('fee_plan_id')
                    ->constrained('enrollments')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }
            if (!Schema::hasColumn('child_subscriptions', 'agreed_price')) {
                $table->decimal('agreed_price', 10, 2)->nullable()->after('end_date');
            }
            if (!Schema::hasColumn('child_subscriptions', 'initial_quantity')) {
                $table->decimal('initial_quantity', 8, 2)->nullable()->after('agreed_price');
            }
            if (!Schema::hasColumn('child_subscriptions', 'remaining_quantity')) {
                $table->decimal('remaining_quantity', 8, 2)->nullable()->after('initial_quantity');
            }
            if (!Schema::hasColumn('child_subscriptions', 'deleted_at')) {
                $table->softDeletes()->after('notes');
            }
        });

        // Make guardian_id and academic_year_id nullable in child_subscriptions for maximum resilience
        DB::statement("ALTER TABLE child_subscriptions MODIFY COLUMN guardian_id BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE child_subscriptions MODIFY COLUMN academic_year_id BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE child_subscriptions MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'active'");

        // 3. Create subscription_usage_ledgers table for auditable balance changes
        if (!Schema::hasTable('subscription_usage_ledgers')) {
            Schema::create('subscription_usage_ledgers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subscription_id')->constrained('child_subscriptions')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('attendance_id')->nullable()->constrained('child_attendances')->nullOnDelete()->cascadeOnUpdate();
                $table->decimal('usage_quantity', 8, 2);
                $table->enum('unit', ['day', 'hour', 'minute'])->default('day');
                $table->date('transaction_date');
                $table->string('description', 255)->nullable();
                $table->boolean('is_reversal')->default(false);
                $table->unsignedBigInteger('reversal_of_id')->nullable();
                $table->integer('created_by_user_id')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
                $table->index(['subscription_id', 'transaction_date'], 'idx_usage_sub_date');
                $table->index(['subscription_id', 'attendance_id'], 'idx_usage_sub_att');
                $table->index('is_reversal', 'idx_usage_reversal');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_usage_ledgers');

        Schema::table('child_subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('child_subscriptions', 'enrollment_id')) {
                $table->dropForeign(['enrollment_id']);
                $table->dropColumn('enrollment_id');
            }
            if (Schema::hasColumn('child_subscriptions', 'agreed_price')) {
                $table->dropColumn(['agreed_price', 'initial_quantity', 'remaining_quantity']);
            }
            if (Schema::hasColumn('child_subscriptions', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('fee_plans', function (Blueprint $table) {
            $table->dropColumn(['included_days', 'included_hours', 'validity_days', 'registration_fee', 'currency']);
        });
    }
};
