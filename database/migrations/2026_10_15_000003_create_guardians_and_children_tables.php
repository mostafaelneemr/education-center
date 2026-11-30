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
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            // user_id references users.id (which is signed int(11) in existing database)
            $table->integer('user_id')->nullable();
            $table->string('first_name_ar', 50);
            $table->string('first_name_en', 50);
            $table->string('last_name_ar', 50);
            $table->string('last_name_en', 50);
            $table->string('national_id_or_iqama', 30)->nullable()->unique('uk_guardians_national_id');
            $table->string('phone_primary', 30);
            $table->string('phone_secondary', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('occupation_ar', 100)->nullable();
            $table->string('occupation_en', 100)->nullable();
            $table->string('workplace_ar', 150)->nullable();
            $table->string('workplace_en', 150)->nullable();
            $table->string('address_ar', 255)->nullable();
            $table->string('address_en', 255)->nullable();
            $table->string('preferred_language', 10)->default('ar');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index('phone_primary', 'idx_guardians_phone_primary');
            $table->index('user_id', 'idx_guardians_user_id');
        });

        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->string('first_name_ar', 50);
            $table->string('first_name_en', 50);
            $table->string('second_name_ar', 50)->nullable();
            $table->string('second_name_en', 50)->nullable();
            $table->string('last_name_ar', 50);
            $table->string('last_name_en', 50);
            $table->enum('gender', ['male', 'female']);
            $table->date('dob');
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'unknown'])->default('unknown');
            $table->string('national_id_or_birth_cert_no', 50)->nullable()->unique('uk_children_national_id');
            $table->string('nationality', 100)->default('Saudi');
            $table->string('photo_url', 255)->nullable();
            $table->enum('status', ['inquiry', 'registered', 'enrolled', 'suspended', 'graduated', 'withdrawn'])->default('registered');
            $table->date('admission_date');
            $table->text('notes')->nullable();
            $table->integer('created_by_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index('status', 'idx_children_status');
            $table->index('dob', 'idx_children_dob');
            $table->index(['first_name_ar', 'last_name_ar', 'first_name_en', 'last_name_en'], 'idx_children_names');
            $table->index('created_by_user_id', 'idx_children_created_by');
        });

        Schema::create('child_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('guardian_id')->constrained('guardians')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('relationship', ['father', 'mother', 'brother', 'sister', 'uncle', 'aunt', 'grandparent', 'legal_guardian', 'other']);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_financial_sponsor')->default(false);
            $table->boolean('can_pickup')->default(true);
            $table->boolean('can_access_portal')->default(true);
            $table->timestamps();

            $table->unique(['child_id', 'guardian_id'], 'uk_child_guardian');
            $table->index('child_id', 'idx_cg_child');
            $table->index('guardian_id', 'idx_cg_guardian');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('child_guardians');
        Schema::dropIfExists('children');
        Schema::dropIfExists('guardians');
    }
};
