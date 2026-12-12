# نظام استعارة الكتب — Laravel Backend

الواجهة الخلفية (Backend) لتطبيق استعارة الكتب: **API موحّدة** يخدمها تطبيق Flutter للمستعيرين ولوحة تحكم الويب لصاحب المكتبة.

مشروع مادة لغات البرمجة — جامعة دمشق 2026-2027.

| | |
|---|---|
| الإطار | Laravel 13 · PHP 8.4 |
| قاعدة البيانات | MySQL 8 |
| المصادقة | Laravel Sanctum (Bearer Tokens) |
| الاختبارات | PHPUnit — 160+ اختبار على MySQL |
| التوثيق | [Postman Collection](docs/postman/book-borrowing-api.postman_collection.json) |

---

## المحتويات
1. [المتطلبات](#المتطلبات)
2. [التثبيت](#التثبيت)
3. [التشغيل](#التشغيل)
4. [الحسابات التجريبية](#الحسابات-التجريبية)
5. [الاختبارات](#الاختبارات)
6. [توثيق الـ API](#توثيق-الـ-api)
7. [بنية المشروع](#بنية-المشروع)
8. [قواعد العمل الأساسية](#قواعد-العمل-الأساسية)
9. [ملاحظات للنشر](#ملاحظات-للنشر-production)

ملفات مرافقة: [متغيرات البيئة](docs/ENVIRONMENT.md) · [مخطط قاعدة البيانات (ERD)](docs/ERD.md)

---

## المتطلبات

- **PHP 8.3+** (مُختبر على 8.4) مع الإضافات: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `gd` (لاختبار رفع الصور)
- **Composer 2**
- **MySQL 8** (أو MariaDB 10.6+)

على Windows يكفي تثبيت [Laragon](https://laragon.org/) الذي يوفّر PHP وMySQL وComposer.

> ⚠️ المشروع يعتمد على **MySQL** وليس SQLite، لأن حماية المخزون من الطلبات المتزامنة تستخدم أقفال الصفوف (`SELECT ... FOR UPDATE`) غير المدعومة في SQLite.

---

## التثبيت

```bash
# 1) تثبيت الحزم
composer install

# 2) ملف الإعدادات
cp .env.example .env
php artisan key:generate
```

عدّل في `.env` بيانات قاعدة البيانات (انظر [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md)):

```dotenv
DB_DATABASE=book_borrowing
DB_USERNAME=root
DB_PASSWORD=
```

ثم أنشئ قاعدة البيانات وجهّزها:

```sql
CREATE DATABASE book_borrowing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
# 3) الجداول + البيانات التجريبية (حساب صاحب المكتبة، 4 تصنيفات، 11 كتاباً، مستعير تجريبي)
php artisan migrate --seed

# 4) رابط عرض صور أغلفة الكتب
php artisan storage:link
```

---

## التشغيل

```bash
php artisan serve
```

الـ API متاحة على: `http://localhost:8000/api/v1`

### تذكيرات مواعيد الإرجاع (Scheduler)
التذكيرات اليومية (الساعة 09:00) تحتاج تشغيل الـ Scheduler في نافذة منفصلة:

```bash
php artisan schedule:work
```

أو تشغيلها يدوياً في أي وقت (آمن للتكرار، كل تذكير يُرسل مرة واحدة فقط لكل كتاب):

```bash
php artisan library:send-return-reminders
```

### Flutter على المحاكي أو الجهاز
- محاكي Android: استخدم `http://10.0.2.2:8000/api/v1` بدلاً من `localhost`.
- جهاز حقيقي على نفس الشبكة: `php artisan serve --host=0.0.0.0` ثم استخدم عنوان IP الحاسوب، مثل `http://192.168.1.10:8000/api/v1`.

### الـ Queue (اختياري)
الإشعارات تعمل فوراً (`QUEUE_CONNECTION=sync`). لنقلها إلى معالجة خلفية: اضبط `QUEUE_CONNECTION=database` وشغّل `php artisan queue:work`.

---

## الحسابات التجريبية

| الدور | الموبايل | كلمة المرور |
|---|---|---|
| صاحب المكتبة (Admin) | `0999999999` | `Admin@12345` |
| مستعير (Borrower) | `0911111111` | `Password@123` |

حساب صاحب المكتبة يُنشأ من الـ Seeder فقط (قيمه في `.env`: `ADMIN_PHONE`, `ADMIN_PASSWORD`). التسجيل العام ينشئ مستعيرين فقط.

---

## الاختبارات

الاختبارات تعمل على قاعدة MySQL **منفصلة** اسمها `book_borrowing_test` (معرّفة في `phpunit.xml`):

```sql
CREATE DATABASE book_borrowing_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan test              # كل الاختبارات
php artisan test --compact    # مخرجات مختصرة
php artisan test --filter=OrderLifecycleTest
```

| المجموعة | الملف |
|---|---|
| التسجيل والدخول والخروج وحد المحاولات | `tests/Feature/Api/AuthTest.php` |
| الملف الشخصي | `tests/Feature/Api/ProfileTest.php` |
| التصنيفات | `tests/Feature/Api/CategoryTest.php` |
| الكتب والبحث والتصفية | `tests/Feature/Api/BookTest.php` |
| إنشاء الطلبات والتحقق والعزل بين المستخدمين | `tests/Feature/Api/OrderTest.php` |
| الحالات، خصم المخزون، الدفع، الإرجاع | `tests/Feature/Api/OrderLifecycleTest.php` |
| **التزامن الحقيقي** (عدة عمليات PHP متوازية) | `tests/Feature/ConcurrentInventoryTest.php` |
| المفضلة | `tests/Feature/Api/FavoriteTest.php` |
| الإشعارات | `tests/Feature/Api/NotificationTest.php` |
| تذكيرات الإرجاع | `tests/Feature/ReturnReminderTest.php` |
| التقارير | `tests/Feature/Api/ReportTest.php` |
| العربية/الإنجليزية | `tests/Feature/Api/LocalizationTest.php` · `tests/Unit/TranslationParityTest.php` |
| تدقيق صلاحيات كل المسارات | `tests/Feature/RouteSecurityTest.php` |
| قيود قاعدة البيانات والـ Seeders | `tests/Feature/DatabaseIntegrityTest.php` |

---

## توثيق الـ API

| الملف | الاستخدام |
|---|---|
| [`docs/API.md`](docs/API.md) | **للقراءة والفهم**: كل الـ Endpoints مع الشرح والأمثلة، تُقرأ في VS Code أو GitHub بدون Postman |
| [`docs/postman/book-borrowing-api.postman_collection.json`](docs/postman/book-borrowing-api.postman_collection.json) | **للتجربة**: مجموعة Postman جاهزة للتشغيل |
| `docs/postman/book-borrowing-local.postman_environment.json` | بيئة Postman: الخادم على نفس الجهاز |
| `docs/postman/book-borrowing-android-emulator.postman_environment.json` | بيئة Postman: عنوان محاكي Android (`10.0.2.2`) |

1. Postman ← **Import** ← اسحب ملف المجموعة وملف البيئة، ثم اختر البيئة من أعلى يمين Postman.
2. نفّذ «تسجيل الدخول (مستعير)» و«تسجيل الدخول (صاحب المكتبة)»؛ تُحفظ الـ Tokens تلقائياً.
3. لكل طلب: وصف بالعربية، الصلاحية، جدول الحقول، رموز الحالة، وأمثلة نجاح وأخطاء حقيقية.

الأمثلة مولّدة من استجابات الخادم الفعلية. بعد أي تعديل على الـ API أعد توليدها:

```bash
php docs/postman/generate.php
```

> يعيد السكربت بناء قاعدة **الاختبار** (`book_borrowing_test`) فقط، ولا يلمس قاعدة التطوير.

### ملخص سريع
- كل الطلبات: `Accept: application/json` و`Accept-Language: ar|en`.
- الطلبات المحمية: `Authorization: Bearer {token}`.
- شكل الاستجابة: `{ success, message, data, meta? }` أو `{ success: false, message, errors, code }`.

---

## بنية المشروع

```
app/
├── Console/Commands/      SendReturnReminders (المهمة اليومية)
├── Enums/                 OrderStatus, PaymentStatus, PaymentMethod, ReminderType, UserRole
├── Exceptions/            BusinessException + ApiExceptionRenderer (شكل الأخطاء الموحّد)
├── Http/
│   ├── Controllers/Api/V1/        وحدات التحكم (رفيعة: تستقبل وتردّ فقط)
│   │   └── Admin/                 عمليات صاحب المكتبة
│   ├── Middleware/        SetLocale (اللغة), EnsureUserHasRole (الدور)
│   ├── Requests/          Form Requests (التحقق من المدخلات)
│   └── Resources/         API Resources (شكل المخرجات)
├── Models/                Eloquent Models والعلاقات
├── Notifications/         إشعارات قاعدة البيانات
├── Policies/              OrderPolicy (ملكية الطلبات)
├── Services/              منطق العمل
│   ├── OrderService           إنشاء الطلب وحساب الأسعار
│   ├── OrderStatusService     آلة الحالات والدفع
│   ├── InventoryService       خصم وإرجاع المخزون (مع الأقفال)
│   ├── ReturnReminderService  تذكيرات الإرجاع
│   ├── ReportService          التقارير
│   ├── BookService / AuthService
└── Support/               ApiResponse, PhoneNumber
config/library.php         قواعد العمل القابلة للضبط
lang/{ar,en}/              الرسائل والتحقق والإشعارات والحالات
routes/api.php             مسارات /api/v1
routes/console.php         جدولة التذكيرات
docs/                      Postman, ERD, متغيرات البيئة
```

**طبقات الطلب:**
`Middleware (اللغة، المصادقة، الدور)` ← `Form Request (التحقق)` ← `Controller` ← `Policy (الملكية)` ← `Service (منطق العمل + Transactions)` ← `Model` ← `Resource` ← `ApiResponse`

---

## قواعد العمل الأساسية

### دورة حياة الطلب
```
preparing (قيد التحضير) ──[صاحب المكتبة]──► sent (تم الإرسال) ──[صاحب المكتبة أو المستعير]──► received (مستلمة)
                                          │
                                          └─ يُخصم المخزون هنا تلقائياً، مرة واحدة فقط
```
- للأمام فقط وخطوة واحدة؛ لا قفز ولا رجوع.
- المستعير يستطيع فقط **تأكيد الاستلام** (`sent → received`).
- حالة الدفع (`unpaid` / `paid`) مستقلة، ويغيّرها صاحب المكتبة في الاتجاهين.

### الطلب
- كتاب واحد أو أكثر، **ولكل كتاب كمية وموعد إرجاع مستقل**.
- الأسعار والإجمالي **يحسبها الخادم**؛ سعر كل كتاب يُحفظ لحظة الطلب.
- عند الإنشاء يُفحص المخزون الحالي فقط (لا حجز ولا خصم).
- الحدود (قابلة للضبط): 10 كتب للطلب، 3 نسخ للكتاب، 30 يوماً للإرجاع.

### المخزون
- الخصم عند `sent` داخل **Transaction** مع **أقفال صفوف** على الطلب والكتب.
- **كل شيء أو لا شيء**: إن نقص كتاب واحد لا يُخصم شيء.
- لا يمكن أن يصبح المخزون سالباً (فحص قبل الخصم + عمود `UNSIGNED`).
- لا خصم مكرر: الحالة و`stock_deducted_at` تُفحص بعد القفل.
- تسجيل إرجاع كتاب يعيد نسخه للمخزون.

### الإشعارات
| الحدث | المستلم |
|---|---|
| طلب جديد | كل حسابات صاحب المكتبة |
| تغيير حالة الطلب (من صاحب المكتبة) | المستعير |
| قبل 1–3 أيام من موعد الإرجاع / يوم الموعد / بعد التأخر | المستعير (كل تذكير مرة واحدة لكل كتاب) |

النص يُترجم لحظة القراءة حسب `Accept-Language`. القنوات قابلة للتوسعة (FCM) عبر `LIBRARY_NOTIFICATION_CHANNELS`.

### التقارير
- **النسخ المطلوبة**: من الطلبات التي أُنشئت في الفترة (أي حالة).
- **النسخ المستعارة**: من الطلبات التي أُرسلت في الفترة (خرجت فعلاً من المخزون).

---

## ملاحظات للنشر (Production)

- `APP_ENV=production` و`APP_DEBUG=false` (مع `true` تظهر تفاصيل الأخطاء الداخلية في الاستجابات).
- **غيّر** `ADMIN_PASSWORD` قبل تشغيل الـ Seeder، أو غيّر كلمة المرور من `PUT /profile/password` بعد أول دخول.
- أضف مهمة Cron للتذكيرات:
  ```
  * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
  ```
- `php artisan config:cache route:cache event:cache` لتحسين الأداء.
- استخدم HTTPS؛ الـ Tokens تُرسل في الترويسات.

---

## أدوات التطوير
- **Laravel Boost** (حزمة `--dev` فقط): إرشادات ومهارات لمساعد البرمجة بالذكاء الاصطناعي، لا تدخل في تشغيل التطبيق.
- **Pint** لتنسيق الكود: `vendor/bin/pint`.
