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
        Schema::create('child_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('fee_plan_id')->constrained('fee_plans')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->decimal('custom_monthly_fee', 10, 2)->nullable();
            $table->enum('discount_type', ['none', 'percentage', 'fixed'])->default('none');
            $table->decimal('discount_value', 10, 2)->default(0.00);
            $table->string('discount_reason', 255)->nullable();
            $table->enum('status', ['active', 'paused', 'cancelled', 'expired'])->default('active');
            $table->boolean('auto_renew')->default(true);
            $table->text('notes')->nullable();
            $table->integer('created_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index(['child_id', 'status'], 'idx_subscriptions_child');
            $table->index('guardian_id', 'idx_subscriptions_guardian');
            $table->index('fee_plan_id', 'idx_subscriptions_fee_plan');
            $table->index('academic_year_id', 'idx_subscriptions_year');
            $table->index('created_by_user_id', 'idx_subscriptions_created_by');
        });

        Schema::create('child_subscription_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('child_subscriptions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('addon_id')->constrained('fee_package_addons')->restrictOnDelete()->cascadeOnUpdate();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();

            $table->index(['subscription_id', 'addon_id'], 'idx_sub_addons');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique('uk_invoices_number');
            $table->foreignId('subscription_id')->nullable()->constrained('child_subscriptions')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('issue_date');
            $table->date('due_date');
            $table->date('period_start_date')->nullable();
            $table->date('period_end_date')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0.00);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->decimal('tax_amount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('balance_due', 10, 2)->default(0.00);
            $table->enum('status', ['draft', 'unpaid', 'partially_paid', 'paid', 'overdue', 'void', 'cancelled'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->integer('created_by_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index(['guardian_id', 'status'], 'idx_invoices_guardian_status');
            $table->index('child_id', 'idx_invoices_child');
            $table->index('subscription_id', 'idx_invoices_subscription');
            $table->index(['due_date', 'status'], 'idx_invoices_due');
            $table->index('created_by_user_id', 'idx_invoices_created_by');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('fee_plan_id')->nullable()->constrained('fee_plans')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('addon_id')->nullable()->constrained('fee_package_addons')->nullOnDelete()->cascadeOnUpdate();
            $table->enum('item_type', ['plan_fee', 'addon_fee', 'registration_fee', 'late_fee', 'material_fee', 'other'])->default('plan_fee');
            $table->string('description_ar', 255);
            $table->string('description_en', 255);
            $table->decimal('quantity', 8, 2)->default(1.00);
            $table->decimal('unit_price', 10, 2)->default(0.00);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->timestamps();

            $table->index('invoice_id', 'idx_invoice_items_invoice');
            $table->index('fee_plan_id', 'idx_invoice_items_fee_plan');
            $table->index('addon_id', 'idx_invoice_items_addon');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('child_subscription_addons');
        Schema::dropIfExists('child_subscriptions');
    }
};
