# حصّة | Hessa — Educational Center Management System

![Hessa — Educational Center Management System Overview](docs/hessa-overview-infographic.jpg)

**حصّة | Hessa** هو نظام ويب متكامل لإدارة السناتر والمراكز التعليمية (من المرحلة الابتدائية حتى الثانوية العامة)، يغطي التشغيل اليومي الكامل في منصة واحدة: الفروع والقاعات، المدرسون واتفاقات المحاسبة، المجموعات الدراسية، جدول المواعيد الأسبوعي مع كشف التعارض، الحصص وتسجيل الحضور بالكود، الطلاب وأولياء الأمور، الفوترة الذكية وسندات القبض، حسابات ومستحقات المدرسين، والتقارير الإدارية.

---

## المميزات الرئيسية (Key Features)

- **الفروع والقاعات (Branches & Rooms):** دعم تعدد الفروع، إدارة القاعات وسعاتها، ومنع تكرار أسماء القاعات داخل نفس الفرع.
- **المدرسون واتفاقات المحاسبة (Teachers & Agreements):** دعم 4 أنماط محاسبة (`بالحصة` مع حد أدنى للحضور، `بالطالب الحاضر`، `نسبة % من التحصيل`، `راتب شهري ثابت`) مع اتفاق افتراضي واتفاق خاص بكل مجموعة وأرشفة تاريخية تلقائية.
- **المجموعات الدراسية (Study Groups):** ربط الصف الدراسي والمادة والمدرس والفرع والقاعة (بفلترة ديناميكية لقاعات الفرع)، سعة مقاعد محمية ضد التزامن، تسعير مرن (`شهر / نصف شهر / حصة`)، وتسجيل ونقل وانسحاب موثّق بالسبب.
- **جدول المواعيد الأسبوعي وكشف التعارض (Weekly Schedules & Conflict Detection):** جدول أسبوعي مرئي (السبت ← الجمعة) يمنع تلقائياً تعارض القاعة أو تعارض المدرس في نفس اليوم والوقت.
- **الحصص والحضور بالكود (Session Attendance):** فتح حصص، تسجيل حضور سريع بكود الطالب (`STU-...` / باركود)، كشف حضور (`حاضر / متأخر / غائب / بعذر`)، مؤشر استيفاء الحد الأدنى لحضور المدرس، وإرسال تنبيه غياب تلقائي لأولياء الأمور.
- **الطلاب وأولياء الأمور (Students & Guardians):** ملف طالب يدعم التسجيل في عدة مجموعات، ربط تلقائي للأخوات بنفس ولي الأمر عبر رقم الهاتف، وسجل تاريخي كامل (`History`).
- **المالية والفوترة الذكية (Smart Billing & Finance):** سحب تلقائي لولي الأمر المسؤول وأسعار مجموعات الطالب داخل شاشة الفاتورة، سندات قبض بتوزيع مرن على فاتورة أو أكثر، طباعة الفواتير والإيصالات بهوية السنتر، وتقارير مالية وأعمار ذمم.
- **حسابات وتسويات المدرسين (Teacher Settlements):** احتساب تلقائي لمستحقات المدرس خلال أي فترة بناءً على الحصص المكتملة والاتفاق الساري، إضافة مكافآت/خصومات، تسجيل الصرف، وطباعة سند صرف رسمي (`TST-YYYY-XXXX`).
- **الصلاحيات والتقارير وتعدد الدول (RBAC, Reports & Multi-Country):** مجموعات صلاحيات مفصّلة لكل موديول، لوحة قيادة وتقارير مع تصدير CSV محمي، ودعم جاهز لكل من **مصر (`EGP` / `+20`)** و**السعودية (`SAR` / `+966`)** من إعدادات المنشأة.

---

## التقنيات المستخدمة (Tech Stack)

| الطبقة | التقنية |
|---|---|
| **Backend** | PHP 8.5 · Laravel 13 |
| **Database** | MySQL / MariaDB (Transactions & Row-level Locking) |
| **Frontend** | Blade · Bootstrap 5 (Metronic RTL/LTR) · ApexCharts · Yajra DataTables |
| **Audit & Logging** | `spatie/laravel-activitylog` · Auth Sessions Tracking |
| **Testing** | PHPUnit 12 (Feature & Regression Test Suites) |

---

## التثبيت والتشغيل المحلي (Local Setup)

### 1. المتطلبات
- PHP `>= 8.5` مع إضافات (`pdo_mysql`, `mbstring`, `openssl`, `intl`, `gd`)
- Composer
- MySQL / MariaDB

### 2. خطوات التشغيل
```bash
# 1. استنساخ المشروع
git clone <repository-url>
cd education-center

# 2. تثبيت الحزم
composer install

# 3. تجهيز ملف البيئة
cp .env.example .env
php artisan key:generate
```

عدّل إعدادات قاعدة البيانات وهوية السنتر في `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eduation_center
DB_USERNAME=root
DB_PASSWORD=root

BRAND_NAME_AR="حصّة"
BRAND_NAME_EN="Hessa"
BRAND_COLOR="#4F46E5"
CENTER_COUNTRY=eg   # eg (مصر) أو sa (السعودية)
```

```bash
# 4. تشغيل الـ Migrations والبيانات المرجعية والصلاحيات
php artisan migrate --seed

# 5. (اختياري) تعبئة بيانات تجريبية كاملة للديمو
php artisan db:seed --class=DemoSeeder

# 6. تشغيل السيرفر المحلي
php artisan serve
```

افتح النظام على `http://127.0.0.1:8000/system`.

> **حساب الديمو الافتراضي** (عند تفعيل `DEMO_MODE=true` وتشغيل `DemoSeeder`):
> - البريد: `demo@demo.com`
> - كلمة المرور: `demo1234`
> - لإعادة تصفير بيانات الديمو: `php artisan demo:reset`

---

## تشغيل الاختبارات (Running Tests)

يتضمن المشروع اختبارات Feature و Regression تغطي موديولات السنتر، الفوترة، المدفوعات، الصلاحيات، منع التعارض، الحضور، وتسويات المدرسين:

```bash
# تجهيز قاعدة بيانات الاختبار (mysql_testing)
php artisan migrate --database=mysql_testing --force

# تشغيل اختبارات موديولات السنتر والانحدار
php vendor/phpunit/phpunit/phpunit --testdox \
  tests/Feature/CenterFoundationTest.php \
  tests/Feature/Sprint1BlockersRegressionTest.php \
  tests/Feature/Sprint2IntegrationRegressionTest.php \
  tests/Feature/Sprint3UxHygieneRegressionTest.php \
  tests/Feature/Sprint4CenterOperationsTest.php
```

---

## هيكل المشروع (Project Structure)

```text
app/
├── Models/                     # StudyGroup, Teacher, TeacherAgreement, GroupEnrollment,
│                               # GroupSchedule, GroupSession, SessionAttendance, TeacherSettlement, ...
├── Modules/System/
│   ├── Center/                 # BranchController, RoomController, TeacherController, GroupController,
│   │                           # StudentController, ScheduleController, SessionController, SettlementController
│   ├── Permissions.php         # تعريف مجموعات الصلاحيات (RBAC)
│   └── ...                     # InvoiceController, PaymentController, ReportController, Dashboard, ...
├── Services/
│   ├── Center/                 # GroupEnrollmentService, TeacherAgreementService, ScheduleService,
│   │                           # SessionAttendanceService, TeacherSettlementService
│   └── ...                     # DashboardService, InvoiceService, PaymentService, ReportService, ...
└── Support/
    ├── CenterProfile.php       # ملف تعريف الدولة والعملة والضريبة وبيانات المنشأة
    └── History.php             # توثيق السجل التاريخي على ملفات الطلاب والمجموعات والمدرسين

database/
├── migrations/                 # جداول الأساس، السنتر، الجداول الأسبوعية، الحصص، والتسويات
└── seeders/                    # EducationalFoundationSeeder, SuperAdminPermissionSeeder, CenterDemoSeeder, DemoSeeder

resources/views/system/
├── center/                     # واجهات السنتر (branches, rooms, teachers, groups, students, schedules, sessions, settlements)
└── ...                         # dashboard, invoice, payment, fee, guardian, communication, reports, settings

routes/
└── system.php                  # جميع مسارات لوحة التحكم (/system/* و /system/center/*)
```

---

## التوثيق والملفات المرفقة (Documentation)

- [خطة وخريطة المشروع التفصيلية (Architecture + ER Diagram + Roadmap)](docs/project-map-and-plan-ar.md)
- [العرض الفني الجاهز للعملاء](docs/technical-proposal-ar.md)
- [دليل التثبيت والنشر](docs/deployment-ar.md)
- [توثيق الموديول المالي](docs/financial-module-ar.md)
- [توثيق الإشعارات والتواصل](docs/notifications-module-ar.md)
- [توثيق لوحة التحكم والتقارير](docs/dashboards-reports-module-ar.md)
