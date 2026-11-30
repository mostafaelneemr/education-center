# الدليل الفني للمطورين: النظام المالي وإدارة الفواتير والمدفوعات (Financial Management Module)

## 1. بنية النظام المالي (Architecture Overview)

تم تصميم هذا الموديل المالي ليعمل كقلب محاسبي وتنفيذي موثوق لإدارة الرسوم والمستحقات والتحصيلات في المركز التعليمي / الحضانة، مع التكامل الكامل والمباشر مع الموديولات السابقة (الطلاب، أولياء الأمور، القبول والتسجيل، والاشتراكات والباقات).

### المبادئ التصميمية الأساسية:
1. **الفصل بين تعريف الرسم والالتزام المالي وسند القبض**:
   - `FeePackageAddon`: تعريف مجرد لنوع الرسم وقيمته الافتراضية (دليل الخدمات).
   - `Invoice` & `InvoiceItem`: الالتزام المالي الفعلي المستحق على الطالب وولي أمره وتجميد الأسعار التعاقدية.
   - `Payment` & `PaymentAllocation`: حركة السيولة النقدية أو البنكية الفعلية المحصلة وتوزيعها المحاسبي.
2. **عدم الوثوق بحسابات المتصفح (Server-Side Financial Integrity)**:
   - كافة العمليات الحسابية (المجاميع، الخصومات، الضرائب، الأرصدة) تُحسب وتُعتمد على الخادم حصراً بدقة عشرية (`decimal:2` و `round`), مما يلغي تماماً مشاكل الفاصلة العائمة (Floating Point Inaccuracies).
3. **الأمان المتزامن للترقيم ومنع التضارب (Concurrency Safety)**:
   - توليد أرقام الفواتير (`INV-YYYY-XXXX`) وسندات القبض (`PAY-YYYY-XXXX`) محمي بأقفال قواعد البيانات (`lockForUpdate`) لضمان عدم تكرار الأرقام تحت أي ضغط طلبات متزامنة.
4. **الحفاظ على الأثر المحاسبي وسجل المراجعة (Non-destructive Audit Trail)**:
   - لا يتم حذف سندات القبض المؤكدة مطلقاً من قاعدة البيانات. بدلاً من ذلك، تُطبق عمليات العكس والاسترداد (`Payment Reversal`) المحمية، والتي تعيد مبالغ التخصيصات للأرصدة وتوثق اسم الموظف والتاريخ وسبب العملية.

---

## 2. العلاقات بين الكيانات (Entity Relationships)

```
+--------------------+        1:N         +------------------+
|    FeePlan /       | -----------------> |   InvoiceItem    |
|  FeePackageAddon   |                    +------------------+
+--------------------+                             | N:1
                                                   v
+--------------------+        1:N         +------------------+        1:N         +--------------------+
| ChildSubscription  | -----------------> |     Invoice      | <----------------- | PaymentAllocation  |
+--------------------+                    +------------------+                    +--------------------+
                                                   ^                                       ^
                                                   | N:1                                   | N:1
+--------------------+                             |                              +--------------------+
|       Child        | ----------------------------+                              |      Payment       |
+--------------------+                                                            +--------------------+
                                                                                           | N:1
+--------------------+                                                                     v
|      Guardian      | <-------------------------------------------------------------------+
+--------------------+
```

- **Invoice إلى InvoiceItem**: علاقة `HasMany` برمجية لتفاصيل البنود. يحتفظ كل بند بنسخة مجمدة (`Snapshot`) من الوصف والأسعار وقت الفوترة.
- **Invoice إلى PaymentAllocation**: علاقة `HasMany`. الفاتورة الواحدة قد تستقبل عدة تخصيصات من سندات قبض مختلفة (سداد جزئي أو دفعات مجزأة).
- **Payment إلى PaymentAllocation**: علاقة `HasMany`. سند القبض الواحد يمكن توزيعه على فاتورة أو أكثر في آنٍ واحد (`Many-to-Many` عبر جدول وسيط يحتوي على المبلغ وتاريخ التخصيص).
- **ChildSubscription إلى Invoice**: علاقة `HasMany`. ترتبط الفاتورة بالاشتراك لتوثيق الاستحقاق المالي مع بقاء الحالة التشغيلية (`active/suspended`) مفصولة عن الحالة المالية (`paid/unpaid`).

---

## 3. قواعد إنشاء واحتساب الفواتير (Invoice Creation & Calculation)

### أ. إنشاء فاتورة يدوية:
1. يستقبل `InvoiceService::createInvoice` مصفوفة البنود والكميات وأسعار الوحدات ونسب الخصم والضرائب.
2. يتم احتساب كل سطر على النحو التالي:
   $$\text{Base} = \text{unit\_price} \times \text{quantity}$$
   $$\text{Taxable Base} = \max(0, \text{Base} - \text{discount\_amount})$$
   $$\text{Tax Amount} = \text{Taxable Base} \times \left(\frac{\text{tax\_rate}}{100}\right)$$
   $$\text{Line Total} = \text{Taxable Base} + \text{Tax Amount}$$
3. تُجمع إجماليات الفاتورة:
   $$\text{Total Amount} = \sum \text{Line Total}$$
   $$\text{Balance Due} = \text{Total Amount} - \text{Paid Amount}$$
4. يتم توليد رقم الفاتورة التسلسلي السنوي تلقائياً وتُعين الحالة المبدئية (`unpaid` أو `overdue` إذا كان تاريخ الاستحقاق منقضياً).

### ب. إصدار فاتورة من اشتراك دراسي (`createFromSubscription`):
- **تجميد السعر التعاقدي**: تُصدر الفاتورة بقيمة `$subscription->agreed_price` وليس بالسعر الحالي لكتالوج الباقة في جدول `fee_plans`.
- **صمام الأمان ومنع التكرار (Idempotency)**: يفحص النظام وجود أي فاتورة نشطة سابقة لنفس الاشتراك، ولا يقوم بإنشاء فاتورة مكررة لنفس الاستحقاق إلا إذا تم تحديد خيار صريح بذلك.
- يتم إدراج بنود الخدمات الإضافية الملحقة بالاشتراك تلقائياً كـ `InvoiceItem` إضافي.

---

## 4. تسجيل وتخصيص سندات القبض (Payment Recording & Allocation)

تخضع عملية تسجيل سند القبض (`PaymentService::recordPayment`) للضوابط الصارمة التالية:
1. **معاملة ذرية (DB Transaction)**: أي إخفاق في تخصيص أي فاتورة يلغي حفظ السند بالكامل.
2. **منع تكرار الحوالات**: في التحويلات البنكية، يُشترط أن يكون `reference_number` فريداً عبر التحقق البرمجي لمنع السداد المزدوج لنفس الإشعار البنكي.
3. **قاعدة الحد الأقصى للتخصيص**:
   $$\sum \text{Allocated Amounts} \le \text{Payment Amount}$$
   لا يمكن أن تتجاوز المبالغ الموزعة القيمة الكلية لسند القبض.
4. **قاعدة منع السداد الزائد (Overpayment Prevention)**:
   $$\text{Allocated Amount} \le \text{Invoice Balance Due}$$
   لا يُسمح بتخصيص مبلغ يفوق رصيد الفاتورة المتبقي لتجنب الأرصدة السالبة المشوهة.
5. **تحديث رصيد وحالة الفاتورة**:
   - `paid_amount += allocated_amount`
   - `balance_due = total_amount - paid_amount`
   - إذا أصبح `balance_due == 0` -> تنتقل الحالة تلقائياً إلى `paid`.
   - إذا كان `paid_amount > 0` مع وجود متبقٍ -> تنتقل الحالة إلى `partially_paid`.
6. **مزامنة حالة الاشتراك**:
   - إذا كانت الفاتورة مرتبطة باشتراك دراسي، يتم تحديث `ChildSubscription->payment_status` إلى `paid` أو `partially_paid`.

---

## 5. إلغاء الفواتير وعكس سندات القبض (Cancellations & Reversals)

### أ. إلغاء الفاتورة (`cancelInvoice`):
- يُشترط ألا يكون قد سُدد أي جزء من الفاتورة (`paid_amount == 0`).
- لا يتم حذف الفاتورة بل تُحول حالتها إلى `cancelled` مع توثيق سبب الإلغاء والموظف المسؤول وتاريخ الإلغاء داخل الملاحظات.

### ب. عكس واسترداد سند القبض (`reversePayment`):
- تُطبق فقط على سندات القبض المعتمدة (`completed`).
- يتم الدوران على فواتير التخصيص الأصلية تحت قفل قاعدة البيانات:
  - خصم المبلغ من مدفوعات الفاتورة (`paid_amount -= allocated_amount`).
  - إعادة زيادة الرصيد المستحق (`balance_due = total_amount - paid_amount`).
  - استعادة حالة الفاتورة إلى `unpaid` أو `partially_paid`.
  - مزامنة حالة الاشتراك المرتبط.
- يتم تغيير حالة السند إلى `refunded` وتدوين الأثر المحاسبي في السجل، ولا يُحذف السند من قاعدة البيانات نهائياً.

---

## 6. الصلاحيات والموجهات (Routes & Permissions)

| المسار (Route Name) | الرابط (URI) | الصلاحية المطلوبة | الوظيفة |
| :--- | :--- | :--- | :--- |
| `system.invoice.index` | `/system/invoice` | `view-all-invoices` | استعراض قائمة الفواتير والبحث |
| `system.invoice.create` | `/system/invoice/create` | `create-invoice` | شاشة إصدار فاتورة جديدة |
| `system.invoice.store` | `POST /system/invoice` | `create-invoice` | حفظ وحساب الفاتورة الجديدة |
| `system.invoice.show` | `/system/invoice/{id}` | `view-all-invoices` | تفاصيل الفاتورة وبنودها وسجل سدادها |
| `system.invoice.print` | `/system/invoice/{id}/print` | `view-all-invoices` | طباعة الفاتورة بصيغة رسمية |
| `system.invoice.cancel` | `POST /system/invoice/{id}/cancel` | `cancel-invoice` | إلغاء الفاتورة غير المسددة |
| `system.invoice.create-from-subscription` | `POST /system/invoice/subscription/{id}` | `create-invoice` | فوترة اشتراك دراسي |
| `system.payment.index` | `/system/payment` | `view-all-payments` | قائمة سندات القبض والمقبوضات |
| `system.payment.create` | `/system/payment/create` | `record-payment` | شاشة تسجيل سند قبض وتخصيصه |
| `system.payment.store` | `POST /system/payment` | `record-payment` | تأكيد وحفظ السند وتحديث الفواتير |
| `system.payment.show` | `/system/payment/{id}` | `view-all-payments` | تفاصيل السند والتخصيصات |
| `system.payment.receipt` | `/system/payment/{id}/receipt` | `view-all-payments` | طباعة إيصال السند الرسمي |
| `system.payment.reverse` | `POST /system/payment/{id}/reverse` | `reverse-payment` | عكس واسترداد سند القبض |
| `system.payment.pending-invoices` | `/system/payment/pending-invoices` | `view-all-payments` | جلب الفواتير المستحقة لولي الأمر |
| `system.fee.index` | `/system/fee` | `view-all-fees` | دليل الرسوم والخدمات المقررة |
| `system.fee.create` | `/system/fee/create` | `create-fee` | إضافة رسم جديد |
| `system.fee.store` | `POST /system/fee` | `create-fee` | حفظ الرسم الجديد |
| `system.fee.edit` | `/system/fee/{id}/edit` | `update-fee` | تعديل رسم |
| `system.fee.update` | `PATCH /system/fee/{id}` | `update-fee` | تحديث بيانات الرسم |
| `system.fee.destroy` | `DELETE /system/fee/{id}` | `delete-fee` | حذف رسم غير مستخدم |
| `system.finance.reports` | `/system/finance/reports` | `view-financial-reports` | لوحة المؤشرات وتقارير أعمار الديون |

---

## 7. دليل صيانة وتعديل قواعد العمل (Safe Maintenance Guide)

1. **تعديل نسب الضرائب أو قواعد الخصم**:
   - لا تعدل الأرقام مباشرة في السجلات القديمة. يتم تحديث نسبة الضريبة في بطاقة الرسم `fee_package_addons` أو إدخالها عند إنشاء الفاتورة الجديدة. ستظل الفواتير التاريخية محتفظة بنسبها وأرقامها السابقة عبر بنود `InvoiceItem`.
2. **إضافة وسيلة دفع جديدة**:
   - قم بإضافة القيمة في `Payment::METHOD_*` وفي عمود `payment_method` داخل الترحيل والموديل، مع تحديث واجهة العرض في `renderMethodBadge`.
3. **تغيير سياسة مهلة السداد (Grace Period / Due Date)**:
   - يتم ضبطها في `InvoiceService::createFromSubscription` عبر تعديل عدد الأيام المضافة لتاريخ الإصدار (`addDays(X)`).
4. **تعديل صيغ الترقيم التلقائي**:
   - يمكن تغيير البادئة في `Invoice::generateUniqueInvoiceNumber()` و `Payment::generateUniquePaymentNumber()`. تأكد دائماً من استخدام القفل التنافسي `lockForUpdate()`.
