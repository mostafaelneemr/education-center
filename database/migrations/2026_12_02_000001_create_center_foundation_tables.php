<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * أساس السنتر التعليمي (المرحلة الأولى):
 * الفروع، القاعات، المدرسون واتفاقاتهم، تطوير المجموعات (السعر والسعة والقاعة)،
 * وتسجيل الطالب في أكثر من مجموعة.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('address', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('name', 100);
            $table->unsignedInteger('capacity')->default(20);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 30);
            $table->string('phone_secondary', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('national_id', 30)->nullable();
            $table->string('specialization', 255)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('notes')->nullable();
            $table->unsignedInteger('user_id')->nullable(); // حساب دخول مستقبلاً
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
        });

        Schema::table('study_groups', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('code')->constrained('branches')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('grade_level_id')->nullable()->after('academic_year_id')->constrained('grade_levels')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('subject_id')->nullable()->after('grade_level_id')->constrained('subjects')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('teacher_id')->nullable()->after('teacher_user_id')->constrained('teachers')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('room_id')->nullable()->after('classroom_id')->constrained('rooms')->nullOnDelete()->cascadeOnUpdate();
            $table->unsignedTinyInteger('sessions_per_month')->default(4)->after('max_capacity');
            $table->decimal('monthly_price', 10, 2)->nullable()->after('sessions_per_month');
            $table->decimal('half_month_price', 10, 2)->nullable()->after('monthly_price');
            $table->decimal('session_price', 10, 2)->nullable()->after('half_month_price');
            $table->text('notes')->nullable()->after('status');
        });

        // المجموعة الآن مرتبطة بالصف والمادة مباشرة؛ ربطها بجدول grade_subjects صار اختيارياً
        DB::statement('ALTER TABLE study_groups MODIFY grade_subject_id BIGINT UNSIGNED NULL');

        Schema::create('teacher_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete()->cascadeOnUpdate();
            // null = الاتفاق الافتراضي للمدرس، وإلا اتفاق خاص بمجموعة
            $table->foreignId('study_group_id')->nullable()->constrained('study_groups')->cascadeOnDelete()->cascadeOnUpdate();
            $table->enum('type', ['per_session', 'per_student', 'monthly', 'percentage']);
            $table->decimal('rate', 10, 2);
            $table->unsignedInteger('min_attendance')->default(0);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->timestamps();
            $table->index(['teacher_id', 'study_group_id', 'effective_from'], 'idx_agreements_scope');
        });

        Schema::table('children', function (Blueprint $table) {
            $table->foreignId('grade_level_id')->nullable()->after('status')->constrained('grade_levels')->nullOnDelete()->cascadeOnUpdate();
            $table->string('student_phone', 30)->nullable()->after('grade_level_id');
            $table->foreignId('branch_id')->nullable()->after('student_phone')->constrained('branches')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('group_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_group_id')->constrained('study_groups')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('child_id')->constrained('children')->restrictOnDelete()->cascadeOnUpdate();
            $table->enum('billing_type', ['monthly', 'half_month', 'per_session'])->default('monthly');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'withdrawn', 'transferred', 'completed'])->default('active');
            $table->string('end_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->timestamps();
            $table->index(['study_group_id', 'status'], 'idx_group_enrollments_group');
            $table->index(['child_id', 'status'], 'idx_group_enrollments_child');
        });

        // الفرع الافتراضي: كل سنتر يبدأ بفرع واحد
        DB::table('branches')->insert([
            'name'       => 'الفرع الرئيسي',
            'is_active'  => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('group_enrollments');
        Schema::table('children', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropConstrainedForeignId('grade_level_id');
            $table->dropColumn('student_phone');
        });
        Schema::dropIfExists('teacher_agreements');
        Schema::table('study_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropConstrainedForeignId('grade_level_id');
            $table->dropConstrainedForeignId('subject_id');
            $table->dropConstrainedForeignId('teacher_id');
            $table->dropConstrainedForeignId('room_id');
            $table->dropColumn(['sessions_per_month', 'monthly_price', 'half_month_price', 'session_price', 'notes']);
        });
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('branches');
    }
};
