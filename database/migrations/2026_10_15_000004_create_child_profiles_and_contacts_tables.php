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
        Schema::create('child_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('document_type', [
                'birth_certificate',
                'immunization_card',
                'national_id',
                'passport',
                'medical_report',
                'custody_ruling',
                'photo',
                'registration_form',
                'other'
            ]);
            $table->string('title_ar', 150);
            $table->string('title_en', 150);
            $table->string('file_path', 255);
            $table->unsignedInteger('file_size_kb')->nullable();
            $table->string('mime_type', 50)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->text('notes')->nullable();
            $table->integer('uploaded_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('uploaded_by_user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index(['child_id', 'document_type'], 'idx_documents_child_type');
            $table->index('uploaded_by_user_id', 'idx_documents_uploaded_by');
        });

        Schema::create('child_health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->unique('uk_child_health_record')->constrained('children')->cascadeOnDelete()->cascadeOnUpdate();
            $table->boolean('has_allergies')->default(false);
            $table->text('allergies')->nullable();
            $table->text('medical_conditions')->nullable();
            $table->text('chronic_diseases')->nullable();
            $table->text('regular_medications')->nullable();
            $table->text('dietary_requirements')->nullable();
            $table->string('pediatrician_name', 100)->nullable();
            $table->string('pediatrician_phone', 30)->nullable();
            $table->string('preferred_hospital', 150)->nullable();
            $table->string('insurance_carrier', 100)->nullable();
            $table->string('insurance_policy_number', 50)->nullable();
            $table->text('special_care_instructions')->nullable();
            $table->timestamps();

            $table->index('has_allergies', 'idx_health_allergies');
        });

        Schema::create('child_emergency_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('relationship_ar', 50);
            $table->string('relationship_en', 50);
            $table->string('phone_primary', 30);
            $table->string('phone_secondary', 30)->nullable();
            $table->unsignedTinyInteger('priority_order')->default(1);
            $table->string('address', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['child_id', 'priority_order'], 'idx_emergency_child_priority');
        });

        Schema::create('child_authorized_pickups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('name_ar', 100);
            $table->string('name_en', 100);
            $table->string('relationship_ar', 50);
            $table->string('relationship_en', 50);
            $table->string('national_id_or_iqama', 30)->nullable();
            $table->string('phone', 30);
            $table->string('photo_path', 255)->nullable();
            $table->string('security_pin_code', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['child_id', 'is_active'], 'idx_auth_pickup_child_active');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('child_authorized_pickups');
        Schema::dropIfExists('child_emergency_contacts');
        Schema::dropIfExists('child_health_records');
        Schema::dropIfExists('child_documents');
    }
};
