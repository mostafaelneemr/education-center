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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 50)->unique('uk_payments_number');
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('payment_date');
            $table->decimal('amount', 10, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'pos_card', 'cheque', 'other']);
            $table->string('reference_number', 100)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_last4', 10)->nullable();
            $table->date('transfer_date')->nullable();
            $table->string('transfer_slip_path', 255)->nullable();
            $table->enum('status', ['completed', 'pending_verification', 'rejected', 'refunded'])->default('completed');
            $table->integer('received_by_user_id');
            $table->integer('verified_by_user_id')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('received_by_user_id')->references('id')->on('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('verified_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();

            $table->index(['guardian_id', 'payment_date'], 'idx_payments_guardian_date');
            $table->index(['payment_method', 'status'], 'idx_payments_method_status');
            $table->index('received_by_user_id', 'idx_payments_received_by');
            $table->index('verified_by_user_id', 'idx_payments_verified_by');
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete()->cascadeOnUpdate();
            $table->decimal('allocated_amount', 10, 2);
            $table->date('allocation_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['payment_id', 'invoice_id'], 'uk_payment_invoice');
            $table->index('invoice_id', 'idx_allocations_invoice');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
    }
};
