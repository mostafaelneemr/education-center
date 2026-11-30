<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ترحيل إنشاء جداول الإشعارات والمراسلات والتواصل مع أولياء الأمور
 * (Notifications and Parent Communications Migration)
 *
 * يشمل هذا الترحيل:
 * 1. جدول `notifications`: الجدول القياسي لقناة الإشعارات الداخلية (Database Notification Channel) في Laravel.
 * 2. جدول `communication_templates`: قوالب الرسائل الجاهزة متعددة اللغات مع المتغيرات المعتمدة (Placeholders).
 * 3. جدول `parent_communications`: السجل التاريخي لكافة المراسلات الصادرة لأولياء الأمور مع قيد فريد (Idempotency Key).
 * 4. جدول `notification_settings`: إعدادات وتفضيلات تفعيل الإشعارات الآلية للمركز.
 * 5. إضافة تفضيلات قنوات التواصل على جدول `guardians`.
 */
return new class extends Migration
{
    /**
     * تشغيل الترحيل
     */
    public function up(): void
    {
        // 1. جدول إشعارات النظام الداخلية (Laravel Database Notifications)
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary()->comment('المعرف الفريد للإشعار بنظام UUID');
                $table->string('type')->comment('اسم فئة الإشعار Notification Class');
                $table->morphs('notifiable'); // notifiable_type, notifiable_id
                $table->text('data')->comment('البيانات المخزنة بصيغة JSON');
                $table->timestamp('read_at')->nullable()->comment('تاريخ ووقت قراءة الإشعار');
                $table->timestamps();
            });
        }

        // 2. جدول قوالب الرسائل (Communication Templates)
        if (!Schema::hasTable('communication_templates')) {
            Schema::create('communication_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->comment('اسم القالب التعريفي');
                $table->string('code', 50)->unique()->comment('كود فريد للقالب للربط البرمجي');
                $table->enum('category', ['general', 'attendance', 'subscription', 'finance', 'urgent'])
                      ->default('general')->comment('تصنيف القالب');
                $table->enum('channel', ['all', 'in_app', 'email', 'sms', 'whatsapp'])
                      ->default('all')->comment('قناة الإرسال المستهدفة');
                $table->string('language', 10)->default('ar')->comment('لغة القالب: ar أو en');
                $table->string('subject', 255)->nullable()->comment('عنوان الرسالة في حال البريد أو الإشعار الداخلي');
                $table->text('body')->comment('نص الرسالة متضمناً المتغيرات المحصورة بين أقواس');
                $table->text('placeholders')->nullable()->comment('قائمة المتغيرات المعتمدة بصيغة JSON');
                $table->boolean('is_active')->default(true)->comment('حالة تفعيل القالب');
                $table->unsignedInteger('created_by_user_id')->nullable()->comment('معرف الموظف المنشئ');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['category', 'is_active'], 'idx_templates_cat_active');
            });
        }

        // 3. جدول مراسلات أولياء الأمور (Parent Communications History)
        if (!Schema::hasTable('parent_communications')) {
            Schema::create('parent_communications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('guardian_id')->comment('معرف ولي الأمر المستلم');
                $table->unsignedBigInteger('child_id')->nullable()->comment('معرف الطالب المعني بالرسالة إن وجد');
                $table->unsignedInteger('sender_user_id')->nullable()->comment('معرف الموظف الذي أرسل أو أصدر الرسالة');
                $table->unsignedBigInteger('template_id')->nullable()->comment('معرف القالب المستخدم إن وجد');
                $table->enum('channel', ['in_app', 'email', 'sms', 'whatsapp'])
                      ->default('in_app')->comment('قناة الإرسال المستخدمة');
                $table->string('category', 50)->default('general')->comment('تصنيف الرسالة');
                $table->string('subject', 255)->comment('عنوان أو موضوع المراسلة');
                $table->text('message_body')->comment('النص النهائي المرسل');
                $table->string('recipient_contact', 255)->nullable()->comment('وسيلة الاتصال المستخدمة: بريد إلكتروني أو رقم جوال');
                $table->enum('status', ['pending', 'queued', 'sent', 'delivered', 'failed'])
                      ->default('sent')->comment('حالة تسليم الرسالة');
                $table->string('idempotency_key', 100)->nullable()->unique()->comment('مفتاح منع التكرار البرمجي');
                $table->text('error_message')->nullable()->comment('رسالة الخطأ في حال فشل الإرسال');
                $table->timestamp('sent_at')->nullable()->comment('وقت إتمام الإرسال الفعلي');
                $table->timestamp('delivered_at')->nullable()->comment('وقت تأكيد التسليم عند دعم المزود');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['guardian_id', 'status'], 'idx_comm_guardian_status');
                $table->index('child_id', 'idx_comm_child');
                $table->index('sent_at', 'idx_comm_sent_at');
            });
        }

        // 4. جدول إعدادات الإشعارات وتفضيلات النظام (Notification Settings)
        if (!Schema::hasTable('notification_settings')) {
            Schema::create('notification_settings', function (Blueprint $table) {
                $table->id();
                $table->string('setting_key', 100)->unique()->comment('مفتاح الإعداد');
                $table->text('setting_value')->nullable()->comment('قيمة الإعداد');
                $table->string('description_ar', 255)->nullable()->comment('شرح الإعداد بالعربية');
                $table->string('category', 50)->default('general')->comment('تصنيف الإعداد');
                $table->timestamps();
            });
        }

        // 5. إضافة تفضيلات القنوات والاستلام لجدول أولياء الأمور
        Schema::table('guardians', function (Blueprint $table) {
            if (!Schema::hasColumn('guardians', 'channel_preference')) {
                $table->string('channel_preference', 30)->default('all')->after('preferred_language')->comment('تفضيل القناة: all, email, sms');
            }
            if (!Schema::hasColumn('guardians', 'opt_out_email')) {
                $table->boolean('opt_out_email')->default(false)->after('channel_preference')->comment('إلغاء الاشتراك في رسائل البريد');
            }
            if (!Schema::hasColumn('guardians', 'opt_out_sms')) {
                $table->boolean('opt_out_sms')->default(false)->after('opt_out_email')->comment('إلغاء الاشتراك في الرسائل النصية');
            }
        });
    }

    /**
     * التراجع عن الترحيل
     */
    public function down(): void
    {
        Schema::table('guardians', function (Blueprint $table) {
            if (Schema::hasColumn('guardians', 'opt_out_sms')) {
                $table->dropColumn('opt_out_sms');
            }
            if (Schema::hasColumn('guardians', 'opt_out_email')) {
                $table->dropColumn('opt_out_email');
            }
            if (Schema::hasColumn('guardians', 'channel_preference')) {
                $table->dropColumn('channel_preference');
            }
        });

        Schema::dropIfExists('notification_settings');
        Schema::dropIfExists('parent_communications');
        Schema::dropIfExists('communication_templates');
        Schema::dropIfExists('notifications');
    }
};
