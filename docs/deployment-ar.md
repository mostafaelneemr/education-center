# دليل التثبيت: نسخة عميل جديد + سيرفر الديمو

كل عميل (حضانة / سنتر) له نسخة مستقلة: دومين خاص + قاعدة بيانات خاصة + ملف `.env` خاص.

## 1. تثبيت نسخة لعميل جديد

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env            # ثم عدّل البيانات بالأسفل
php artisan key:generate
php artisan migrate --seed --force
php artisan system:create-admin --name="مدير الحضانة" --email=admin@client.com --force-reset
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

`migrate --seed` على قاعدة بيانات فارغة يقوم بـ:
- تحميل الجداول الأساسية من `database/schema/base.sql` (المستخدمون، الصلاحيات، الإعدادات، الدول والمدن) بدون أي بيانات شخصية.
- إنشاء جداول كل الموديولات.
- تسجيل صلاحيات كل الشاشات لمجموعة "super admin".

`system:create-admin` يطلب كلمة المرور بشكل آمن، و`--force-reset` يجبر العميل على تغييرها أول دخول.

### إعدادات `.env` المهمة لكل عميل
```
APP_NAME="اسم الحضانة"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://client-domain.com
DB_DATABASE=client_db
DB_USERNAME=...
DB_PASSWORD=...
TRUSTED_PROXIES=*        # لو السيرفر خلف Load Balancer (مثل AWS Elastic Beanstalk)
```

### المهام المجدولة (إلزامي)
أضف سطر cron واحد على السيرفر، وإلا لن تنتهي الاشتراكات المنتهية تلقائياً:
```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

### دولة المنشأة (مصر / السعودية)
- من لوحة التحكم: **الإعدادات ← إعدادات المنشأة**. تغيير الدولة يضبط العملة للباقات الجديدة، ضريبة القيمة المضافة على فواتير الاشتراكات (0% مصر / 15% السعودية افتراضياً وقابلة للتعديل)، صيغة الجوال، مسمى رقم الهوية، الجنسية الافتراضية، العطلة الأسبوعية، والمنطقة الزمنية.
- في نفس الصفحة: اسم المنشأة وعنوانها وهاتفها والرقم الضريبي، وتظهر على الفاتورة المطبوعة.
- القيمة الافتراضية قبل ضبطها من الصفحة: `CENTER_COUNTRY=eg` أو `sa` في `.env`.
- بعد تحديث نسخة قائمة شغّل `php artisan db:seed --class=SuperAdminPermissionSeeder --force` لإضافة صلاحية الصفحة الجديدة للمدير.

### الهوية (الاسم والشعار)
- الاسم واللون من `.env`: `BRAND_NAME_AR` و`BRAND_NAME_EN` و`BRAND_COLOR` و`BRAND_COLOR_LIGHT`.
- الشعار والأيقونة في `public/branding/`: استبدل `logo-mark.svg` و`favicon.svg` و`favicon.ico` و`apple-touch-icon.png` بملفات بنفس الأسماء.
- اجعل `APP_ENV=production` على أي سيرفر يراه العملاء؛ أي قيمة `local` تلوّن الهيدر بالبرتقالي كتنبيه للمطور.

## 2. سيرفر الديمو للعملاء المحتملين

نفس خطوات التثبيت، مع إضافة في `.env`:
```
DEMO_MODE=true
DEMO_EMAIL=demo@demo.com
DEMO_PASSWORD=demo1234
CENTER_COUNTRY=eg        # أو sa لنسخة ديمو سعودية (العملة والأسماء والضريبة تتبع الدولة)
```
ثم:
```bash
php artisan demo:reset
```

- صفحة الدخول تعرض بيانات الدخول التجريبية تلقائياً.
- البيانات التجريبية: 3 فصول، 3 باقات، 8 أولياء أمور، 11 طفل، فواتير مسددة/جزئية/غير مسددة، وحضور آخر أسبوعين.
- كل البيانات تُمسح وتُعاد كل 6 ساعات (يتطلب سطر cron بالأعلى).
- الأمر `demo:reset` يرفض العمل إذا لم يكن `DEMO_MODE=true` حتى لا يمسح بيانات عميل حقيقي بالخطأ.

**تحذير:** لا تضع `DEMO_MODE=true` أبداً على سيرفر عميل حقيقي.
