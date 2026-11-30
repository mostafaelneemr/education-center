<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Upgrade fee_plans with grace period and academic stage/group links
        Schema::table('fee_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_plans', 'grace_period_days')) {
                $table->unsignedSmallInteger('grace_period_days')->default(0)->after('validity_days');
            }
            if (!Schema::hasColumn('fee_plans', 'age_group_id')) {
                $table->foreignId('age_group_id')->nullable()->after('currency')->constrained('age_groups')->nullOnDelete()->cascadeOnUpdate();
            }
            if (!Schema::hasColumn('fee_plans', 'educational_stage_id')) {
                $table->foreignId('educational_stage_id')->nullable()->after('age_group_id')->constrained('educational_stages')->nullOnDelete()->cascadeOnUpdate();
            }
        });

        // 2. Upgrade child_subscriptions with lifecycle and financial status
        Schema::table('child_subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('child_subscriptions', 'payment_status')) {
                $table->string('payment_status', 30)->default('unpaid')->after('status');
            }
            if (!Schema::hasColumn('child_subscriptions', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('child_subscriptions', 'resumed_at')) {
                $table->timestamp('resumed_at')->nullable()->after('suspended_at');
            }
            if (!Schema::hasColumn('child_subscriptions', 'suspension_reason')) {
                $table->string('suspension_reason', 255)->nullable()->after('resumed_at');
            }
            if (!Schema::hasColumn('child_subscriptions', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('suspension_reason');
            }
            if (!Schema::hasColumn('child_subscriptions', 'cancellation_reason')) {
                $table->string('cancellation_reason', 255)->nullable()->after('cancelled_at');
            }
        });

        // 3. Upgrade subscription_usage_ledgers
        Schema::table('subscription_usage_ledgers', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_usage_ledgers', 'reversal_reason')) {
                $table->string('reversal_reason', 255)->nullable()->after('reversal_of_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscription_usage_ledgers', function (Blueprint $table) {
            if (Schema::hasColumn('subscription_usage_ledgers', 'reversal_reason')) {
                $table->dropColumn('reversal_reason');
            }
        });

        Schema::table('child_subscriptions', function (Blueprint $table) {
            $cols = ['payment_status', 'suspended_at', 'resumed_at', 'suspension_reason', 'cancelled_at', 'cancellation_reason'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('child_subscriptions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('fee_plans', function (Blueprint $table) {
            if (Schema::hasColumn('fee_plans', 'educational_stage_id')) {
                $table->dropForeign(['educational_stage_id']);
                $table->dropColumn('educational_stage_id');
            }
            if (Schema::hasColumn('fee_plans', 'age_group_id')) {
                $table->dropForeign(['age_group_id']);
                $table->dropColumn('age_group_id');
            }
            if (Schema::hasColumn('fee_plans', 'grace_period_days')) {
                $table->dropColumn('grace_period_days');
            }
        });
    }
};
