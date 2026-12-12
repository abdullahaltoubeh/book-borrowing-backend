<div dir="rtl">

# مرجع الـ API — نظام استعارة الكتب (v1)

> مولّد تلقائياً من `docs/postman/generate.php` — كل الأمثلة استجابات حقيقية من الخادم. لا تعدّل هذا الملف يدوياً.

## استيراد المجموعة في Postman
1. افتح Postman ← **Import** ← اسحب الملفات من `docs/postman/`:
   - `book-borrowing-api.postman_collection.json` (المجموعة)
   - `book-borrowing-local.postman_environment.json` (للعمل على نفس الجهاز)
   - `book-borrowing-android-emulator.postman_environment.json` (اختياري: نفس عنوان محاكي Android)
2. اختر البيئة من القائمة أعلى يمين Postman.
3. شغّل الخادم: `php artisan serve`.
4. نفّذ «تسجيل الدخول (مستعير)» ثم «تسجيل الدخول (صاحب المكتبة)» من مجلد 01؛ تُحفظ الـ Tokens تلقائياً.
5. لتغيير اللغة: عدّل المتغير `lang` إلى `en`.

## الفهرس
- **01 · المصادقة (Authentication)**
  - [`POST` تسجيل حساب مستعير — Register](#ep-1e004f76)
  - [`POST` تسجيل الدخول (مستعير) — Login](#ep-ea535079)
  - [`POST` تسجيل الدخول (صاحب المكتبة) — Login as Admin](#ep-47dded53)
  - [`POST` تسجيل الخروج — Logout](#ep-1236c6c6)
- **02 · الملف الشخصي (Profile)**
  - [`GET` عرض الملف الشخصي — Show profile](#ep-92e1f1aa)
  - [`PUT` تعديل الملف الشخصي — Update profile](#ep-1234058f)
  - [`PUT` تغيير كلمة المرور — Change password](#ep-00391540)
- **03 · التصنيفات (Categories)**
  - [`GET` قائمة التصنيفات — List categories](#ep-48a89fe8)
  - [`GET` تفاصيل تصنيف — Show category](#ep-451a9145)
- **04 · الكتب (Books)**
  - [`GET` قائمة الكتب والبحث — List / search books](#ep-043dc9b5)
  - [`GET` تفاصيل كتاب — Show book](#ep-969daf45)
- **05 · طلبات الاستعارة (Borrower Orders)**
  - [`POST` إنشاء طلب استعارة — Create order](#ep-bb441cfd)
  - [`PATCH` تأكيد الاستلام — Confirm receipt](#ep-ebf20d7b)
  - [`GET` طلباتي والأرشيف — My orders](#ep-2efa4e2b)
  - [`GET` تفاصيل طلب — Show order](#ep-d27159be)
- **06 · المفضلة (Favorites)**
  - [`POST` إضافة إلى المفضلة — Add favorite](#ep-64349be7)
  - [`GET` قائمة المفضلة — List favorites](#ep-a677b709)
  - [`DELETE` إزالة من المفضلة — Remove favorite](#ep-358f566a)
- **07 · الإشعارات (Notifications)**
  - [`GET` قائمة الإشعارات — List notifications](#ep-0e99ddc5)
  - [`GET` عدد غير المقروءة — Unread count](#ep-ed7f7a15)
  - [`PATCH` تعليم إشعار كمقروء — Mark as read](#ep-e10e37b4)
  - [`PATCH` تعليم الكل كمقروء — Mark all as read](#ep-6521f96f)
- **08 · إدارة التصنيفات (Admin Categories)**
  - [`POST` إضافة تصنيف — Create category](#ep-390b46c0)
  - [`PUT` تعديل تصنيف — Update category](#ep-8c42eba1)
  - [`DELETE` حذف تصنيف — Delete category](#ep-0d09977b)
- **09 · إدارة الكتب (Admin Books)**
  - [`POST` إضافة كتاب — Create book](#ep-2de819b7)
  - [`POST` إضافة كتاب مع صورة غلاف — Create book (multipart)](#ep-e5c919e3)
  - [`PUT` تعديل كتاب — Update book](#ep-d7c8f889)
  - [`PATCH` تعديل الكمية المتوفرة — Update stock](#ep-50158ab4)
  - [`DELETE` حذف كتاب — Delete book](#ep-b6d3511b)
- **10 · إدارة الطلبات (Admin Orders)**
  - [`PATCH` تغيير حالة الطلب — Update order status](#ep-6225819c)
  - [`GET` كل الطلبات — List orders](#ep-245fdd05)
  - [`GET` تفاصيل طلب مع بيانات المستعير — Show order](#ep-bd49325d)
  - [`PATCH` تغيير حالة الدفع — Update payment status](#ep-e8921ed9)
  - [`PATCH` تسجيل إرجاع كتاب — Return order item](#ep-509ebda8)
- **11 · التقارير (Admin Reports)**
  - [`GET` ملخص عام — Summary](#ep-20b4445d)
  - [`GET` تقرير الكتب المستعارة — Borrowed books](#ep-69235934)
  - [`GET` تقرير الطلبات — Orders](#ep-bb02d23e)
  - [`GET` الكتب الأكثر استعارة — Top books](#ep-22a1f0d2)
  - [`GET` إحصائيات الدفع — Payments](#ep-b4308154)

---

## نظرة عامة

واجهة برمجية موحّدة لتطبيق Flutter (المستعير) ولوحة التحكم (صاحب المكتبة).

## البدء السريع
1. اضبط المتغير `base_url` (افتراضياً `http://localhost:8000/api/v1`).
2. نفّذ **تسجيل الدخول (مستعير)** ثم **تسجيل الدخول (صاحب المكتبة)**؛ يُحفظ الـ Token تلقائياً في `borrower_token` و`admin_token`.
3. كل الطلبات الأخرى تستخدم الـ Token المناسب تلقائياً (مجلدات Admin تستخدم `admin_token`).
4. نفّذ **إنشاء طلب استعارة**؛ يُحفظ `order_id` و`order_item_id` لاستخدامهما في بقية الطلبات.

حسابات تجريبية (من الـ Seeder): مستعير `0911111111` / `Password@123` — صاحب المكتبة `0999999999` / `Admin@12345`.

## المصادقة (Authentication)
`Authorization: Bearer {token}` — Laravel Sanctum. الـ Token يُعاد من `register` و`login`.

## اللغة (Localization)
أرسل `Accept-Language: ar` أو `en` (افتراضياً `ar`). تتأثر به: الرسائل، أخطاء التحقق وأسماء الحقول، تسميات الحالات (`label`)، ونصوص الإشعارات. القيم البرمجية (`value`, `code`) ثابتة لا تتغير باللغة.

## شكل الاستجابة الموحّد
```json
{ "success": true, "message": "...", "data": { }, "meta": { } }
```
`meta` يظهر مع القوائم المقسّمة صفحات: `current_page`, `last_page`, `per_page`, `total`, `from`, `to`.

```json
{ "success": false, "message": "...", "errors": { "field": ["..."] }, "code": "VALIDATION_ERROR" }
```

## رموز الحالة
| HTTP | المعنى |
|---|---|
| 200 / 201 | نجاح / تم الإنشاء |
| 401 | غير مسجّل دخول أو بيانات دخول خاطئة |
| 403 | الدور لا يملك الصلاحية |
| 404 | غير موجود (أو يخص مستخدماً آخر) |
| 409 | تعارض مع قاعدة عمل (حالة، مخزون، تكرار) |
| 422 | خطأ في المدخلات |
| 429 | تجاوز حد الطلبات (الدخول: 5/دقيقة، عام: 60/دقيقة) |
| 500 | خطأ في الخادم |

## أكواد الأخطاء (`code`)
اعتمد على `code` برمجياً، واعرض `message` للمستخدم.

| code | HTTP | المعنى |
|---|---|---|
| `VALIDATION_ERROR` | 422 | مدخلات غير صالحة؛ التفاصيل في `errors` |
| `UNAUTHENTICATED` | 401 | Token مفقود أو غير صالح |
| `INVALID_CREDENTIALS` | 401 | رقم أو كلمة مرور خاطئة |
| `FORBIDDEN` | 403 | لا صلاحية |
| `NOT_FOUND` | 404 | غير موجود |
| `TOO_MANY_REQUESTS` | 429 | محاولات كثيرة |
| `INSUFFICIENT_STOCK` | 422 / 409 | الكمية غير كافية (عند إنشاء الطلب / عند الإرسال) |
| `INVALID_STATUS_TRANSITION` | 409 | انتقال حالة غير مسموح |
| `STOCK_ALREADY_DEDUCTED` | 409 | خُصم مخزون الطلب مسبقاً |
| `PAYMENT_STATUS_UNCHANGED` | 409 | حالة الدفع نفسها مسبقاً |
| `CATEGORY_HAS_BOOKS` | 409 | لا يُحذف تصنيف فيه كتب |
| `BOOK_HAS_PENDING_ORDERS` | 409 | لا يُحذف كتاب ضمن طلب قيد التحضير |
| `ITEM_NOT_BORROWED` | 409 | لا إرجاع قبل إرسال الطلب |
| `ITEM_ALREADY_RETURNED` | 409 | الكتاب مُرجع مسبقاً |
| `SERVER_ERROR` | 500 | خطأ غير متوقع |

## دورة حياة الطلب
`preparing` (قيد التحضير) → `sent` (تم الإرسال، **يُخصم المخزون هنا**) → `received` (مستلمة)

- صاحب المكتبة يملك كل الانتقالات؛ المستعير يستطيع فقط تأكيد الاستلام (`sent → received`).
- لكل كتاب في الطلب موعد إرجاع مستقل، وتذكيرات مستقلة.

## التواريخ والأرقام
- التواريخ بصيغة ISO-8601 (`2026-12-12T10:00:00+03:00`)، ومواعيد الإرجاع `Y-m-d`.
- المنطقة الزمنية للخادم: `Asia/Damascus`.
- المبالغ أرقام عشرية (`price`, `total_amount`).

> الأمثلة المحفوظة في كل طلب مولّدة من استجابات حقيقية للخادم (`docs/postman/generate.php`).

---

## 01 · المصادقة (Authentication)

التسجيل برقم الموبايل، الدخول، الخروج. الدخول موحّد للمستعير وصاحب المكتبة.

<a id="ep-1e004f76"></a>
### تسجيل حساب مستعير — Register

<div dir="ltr">

```http
POST /api/v1/auth/register
Authorization: (none — public endpoint)
Accept-Language: ar
```

</div>

إنشاء حساب مستعير جديد برقم الموبايل. يعيد Token جاهزاً للاستخدام مباشرة (لا حاجة لتسجيل دخول بعده).

**الصلاحية:** عام (بدون Token). محدود بـ 5 محاولات في الدقيقة لكل رقم وعنوان IP.

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `name` | string, مطلوب, 2–100 | الاسم |
| `phone` | string, مطلوب, فريد | رقم موبايل سوري بأي صيغة: `0933333333` أو `+963933333333` أو `00963933333333`. يُخزَّن بالصيغة الدولية |
| `password` | string, مطلوب, 8+ ويحتوي حرفاً ورقماً | كلمة المرور |
| `password_confirmation` | string, مطلوب | تأكيد كلمة المرور |
| `locale` | ar \| en, اختياري | لغة المستخدم المفضلة |
| `device_name` | string, اختياري | اسم الجهاز (يظهر كاسم للـ Token) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 201 | تم إنشاء الحساب |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |
| 429 | تجاوز عدد المحاولات (`TOO_MANY_REQUESTS`) |

#### ملاحظات
- الحساب المُنشأ يكون دائماً **مستعيراً**؛ إرسال `role` يُتجاهل. حساب صاحب المكتبة يُنشأ من الـ Seeder فقط.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "name": "سامي الأحمد",
    "phone": "0933333333",
    "password": "Secret123",
    "password_confirmation": "Secret123",
    "locale": "ar",
    "device_name": "pixel-8"
}
```

</div>

<details>
<summary><b>201 · تم إنشاء الحساب</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم إنشاء الحساب بنجاح.",
    "data": {
        "token": "12|Xy9pQ2...redacted-example-token",
        "token_type": "Bearer",
        "user": {
            "id": 3,
            "name": "سامي الأحمد",
            "phone": "+963933333333",
            "role": {
                "value": "borrower",
                "label": "مستعير"
            },
            "locale": "ar",
            "address": null,
            "city": null,
            "phone_verified": false,
            "created_at": "2026-12-12T15:50:49+03:00"
        }
    }
}
```

</div>
</details>

<details>
<summary><b>422 · رقم مستخدم مسبقاً أو غير صالح</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "name": [
            "عدد حروف الاسم يجب أن يكون 2 حروف على الأقل."
        ],
        "phone": [
            "قيمة رقم الموبايل مستخدمة مسبقاً."
        ],
        "password": [
            "تأكيد حقل كلمة المرور غير متطابق.",
            "عدد حروف كلمة المرور يجب أن يكون 8 حروف على الأقل.",
            "… (1 more)"
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<details>
<summary><b>422 · Validation (English)</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "The given data was invalid.",
    "errors": {
        "name": [
            "The name field is required."
        ],
        "phone": [
            "The mobile number must be a valid Syrian mobile number (e.g. 0991234567)."
        ],
        "password": [
            "The password field is required."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<a id="ep-ea535079"></a>
### تسجيل الدخول (مستعير) — Login

<div dir="ltr">

```http
POST /api/v1/auth/login
Authorization: (none — public endpoint)
Accept-Language: ar
```

</div>

تسجيل الدخول برقم الموبايل وكلمة المرور، للمستعير ولصاحب المكتبة على حدٍّ سواء. استخدم `data.user.role.value` لتوجيه المستخدم للواجهة المناسبة.

**الصلاحية:** عام (بدون Token). محدود بـ 5 محاولات في الدقيقة لكل رقم وعنوان IP.

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `phone` | string, مطلوب | رقم الموبايل بأي صيغة مقبولة |
| `password` | string, مطلوب | كلمة المرور |
| `device_name` | string, اختياري | اسم الجهاز |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجح الدخول |
| 401 | رقم أو كلمة مرور خاطئة (`INVALID_CREDENTIALS`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |
| 429 | تجاوز عدد المحاولات |

#### ملاحظات
- أرسل الـ Token في كل طلب لاحق: `Authorization: Bearer {token}`.
- في Postman: هذا الطلب يحفظ الـ Token تلقائياً في المتغير `borrower_token`.
- حساب تجريبي: `0911111111` / `Password@123`.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "phone": "0911111111",
    "password": "Password@123",
    "device_name": "pixel-8"
}
```

</div>

<details>
<summary><b>200 · دخول مستعير</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تسجيل الدخول بنجاح.",
    "data": {
        "token": "12|Xy9pQ2...redacted-example-token",
        "token_type": "Bearer",
        "user": {
            "id": 2,
            "name": "Demo Borrower",
            "phone": "+963911111111",
            "role": {
                "value": "borrower",
                "label": "مستعير"
            },
            "locale": "ar",
            "address": "Mazzeh, Street 10",
            "city": "Damascus",
            "phone_verified": false,
            "created_at": "2026-12-12T15:50:48+03:00"
        }
    }
}
```

</div>
</details>

<details>
<summary><b>401 · بيانات دخول خاطئة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "رقم الموبايل أو كلمة المرور غير صحيحة.",
    "errors": [],
    "code": "INVALID_CREDENTIALS"
}
```

</div>
</details>

<a id="ep-47dded53"></a>
### تسجيل الدخول (صاحب المكتبة) — Login as Admin

<div dir="ltr">

```http
POST /api/v1/auth/login
Authorization: (none — public endpoint)
Accept-Language: ar
```

</div>

نفس endpoint الدخول، بحساب صاحب المكتبة (للوحة التحكم).

**الصلاحية:** عام (بدون Token).

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجح الدخول |
| 401 | بيانات خاطئة |

#### ملاحظات
- يحفظ الـ Token تلقائياً في `admin_token`.
- الحساب الافتراضي من `.env`: `ADMIN_PHONE` / `ADMIN_PASSWORD` (افتراضياً `0999999999` / `Admin@12345`).


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "phone": "0999999999",
    "password": "Admin@12345",
    "device_name": "dashboard"
}
```

</div>

<details>
<summary><b>200 · دخول صاحب المكتبة</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تسجيل الدخول بنجاح.",
    "data": {
        "token": "12|Xy9pQ2...redacted-example-token",
        "token_type": "Bearer",
        "user": {
            "id": 1,
            "name": "Library Owner",
            "phone": "+963999999999",
            "role": {
                "value": "admin",
                "label": "صاحب المكتبة"
            },
            "locale": "ar",
            "address": null,
            "city": null,
            "phone_verified": true,
            "created_at": "2026-12-12T15:50:48+03:00"
        }
    }
}
```

</div>
</details>

<a id="ep-1236c6c6"></a>
### تسجيل الخروج — Logout

<div dir="ltr">

```http
POST /api/v1/auth/logout
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

يلغي الـ Token المستخدم في هذا الطلب فقط؛ الأجهزة الأخرى تبقى مسجّلة.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم الخروج |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |


<details>
<summary><b>200 · تم تسجيل الخروج</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تسجيل الخروج بنجاح.",
    "data": null
}
```

</div>
</details>

<details>
<summary><b>401 · بدون Token</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "يجب تسجيل الدخول أولاً.",
    "errors": [],
    "code": "UNAUTHENTICATED"
}
```

</div>
</details>

---

## 02 · الملف الشخصي (Profile)

بيانات المستخدم الحالي وتعديلها وتغيير كلمة المرور.

<a id="ep-92e1f1aa"></a>
### عرض الملف الشخصي — Show profile

<div dir="ltr">

```http
GET /api/v1/profile
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

بيانات المستخدم الحالي (يُستخدم أيضاً للتحقق من صلاحية الـ Token عند فتح التطبيق).

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |


<details>
<summary><b>200 · بيانات المستخدم</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "id": 2,
        "name": "Demo Borrower",
        "phone": "+963911111111",
        "role": {
            "value": "borrower",
            "label": "مستعير"
        },
        "locale": "ar",
        "address": "Mazzeh, Street 10",
        "city": "Damascus",
        "phone_verified": false,
        "created_at": "2026-12-12T15:50:48+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>401 · Token غير صالح</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "You must be logged in.",
    "errors": [],
    "code": "UNAUTHENTICATED"
}
```

</div>
</details>

<a id="ep-1234058f"></a>
### تعديل الملف الشخصي — Update profile

<div dir="ltr">

```http
PUT /api/v1/profile
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

تعديل جزئي: أرسل الحقول التي تريد تغييرها فقط.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `name` | string, 2–100 | الاسم |
| `address` | string \| null, ≤500 | العنوان الافتراضي |
| `city` | string \| null, ≤100 | المدينة |
| `locale` | ar \| en | اللغة المفضلة |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التعديل |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- رقم الموبايل هو هوية الحساب ولا يمكن تغييره من هنا، وكذلك الدور (`role`).


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "name": "Demo Borrower",
    "address": "المزة، شارع 10",
    "city": "دمشق",
    "locale": "ar"
}
```

</div>

<details>
<summary><b>200 · تم التعديل</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تحديث الملف الشخصي بنجاح.",
    "data": {
        "id": 2,
        "name": "Demo Borrower",
        "phone": "+963911111111",
        "role": {
            "value": "borrower",
            "label": "مستعير"
        },
        "locale": "ar",
        "address": "المزة، شارع 10",
        "city": "دمشق",
        "phone_verified": false,
        "created_at": "2026-12-12T15:50:48+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>422 · لغة غير مدعومة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "locale": [
            "القيمة المختارة لحقل اللغة غير صالحة."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<a id="ep-00391540"></a>
### تغيير كلمة المرور — Change password

<div dir="ltr">

```http
PUT /api/v1/profile/password
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

تغيير كلمة المرور. **يُسجَّل خروج جميع الأجهزة الأخرى** ويبقى الجهاز الحالي فقط.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `current_password` | string, مطلوب | كلمة المرور الحالية |
| `password` | string, مطلوب, 8+ حرف ورقم, مختلفة عن الحالية | كلمة المرور الجديدة |
| `password_confirmation` | string, مطلوب | تأكيد الجديدة |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التغيير |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "current_password": "Secret123",
    "password": "NewSecret123",
    "password_confirmation": "NewSecret123"
}
```

</div>

<details>
<summary><b>200 · تم التغيير</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تغيير كلمة المرور بنجاح.",
    "data": null
}
```

</div>
</details>

<details>
<summary><b>422 · كلمة المرور الحالية خاطئة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "current_password": [
            "كلمة المرور غير صحيحة."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

---

## 03 · التصنيفات (Categories)

استعراض التصنيفات (للطرفين).

<a id="ep-48a89fe8"></a>
### قائمة التصنيفات — List categories

<div dir="ltr">

```http
GET /api/v1/categories
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

كل التصنيفات (بدون Pagination) مع عدد الكتب في كل تصنيف. `name` يأتي بلغة الطلب، و`name_ar`/`name_en` للتعديل في لوحة التحكم.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `search` | string, اختياري | بحث في الاسم العربي أو الإنجليزي |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |


<details>
<summary><b>200 · بالعربية</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 3,
            "name": "تاريخ",
            "name_ar": "تاريخ",
            "name_en": "History",
            "description": "History and civilizations",
            "books_count": 2
        },
        {
            "id": 4,
            "name": "تنمية ذاتية",
            "name_ar": "تنمية ذاتية",
            "name_en": "Self Development",
            "description": "Personal growth",
            "books_count": 2
        },
        "… (2 more)"
    ]
}
```

</div>
</details>

<details>
<summary><b>200 · In English</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "Operation completed successfully.",
    "data": [
        {
            "id": 2,
            "name": "Computer Science",
            "name_ar": "علوم الحاسوب",
            "name_en": "Computer Science",
            "description": "Programming and software engineering",
            "books_count": 3
        },
        {
            "id": 3,
            "name": "History",
            "name_ar": "تاريخ",
            "name_en": "History",
            "description": "History and civilizations",
            "books_count": 2
        },
        "… (2 more)"
    ]
}
```

</div>
</details>

<details>
<summary><b>200 · بحث "تاريخ"</b></summary>

<div dir="ltr">

`/api/v1/categories?search=تاريخ`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 3,
            "name": "تاريخ",
            "name_ar": "تاريخ",
            "name_en": "History",
            "description": "History and civilizations",
            "books_count": 2
        }
    ]
}
```

</div>
</details>

<a id="ep-451a9145"></a>
### تفاصيل تصنيف — Show category

<div dir="ltr">

```http
GET /api/v1/categories/{{category_id}}
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

تفاصيل تصنيف واحد. لعرض كتبه استخدم `GET /books?category_id={id}`.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "id": 2,
        "name": "علوم الحاسوب",
        "name_ar": "علوم الحاسوب",
        "name_en": "Computer Science",
        "description": "Programming and software engineering",
        "books_count": 3
    }
}
```

</div>
</details>

<details>
<summary><b>404 · غير موجود</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "العنصر المطلوب غير موجود.",
    "errors": [],
    "code": "NOT_FOUND"
}
```

</div>
</details>

---

## 04 · الكتب (Books)

استعراض الكتب والبحث والتصفية والتفاصيل (للطرفين).

<a id="ep-043dc9b5"></a>
### قائمة الكتب والبحث — List / search books

<div dir="ltr">

```http
GET /api/v1/books?search=الحاسوب
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

قائمة الكتب مع **Pagination** والبحث والتصفية. متاحة للمستعير ولصاحب المكتبة.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `search` | string, ≤100 | بحث في **اسم الكتاب أو المؤلف أو اسم التصنيف** (عربي/إنجليزي) |
| `category_id` | integer | كتب تصنيف محدد |
| `author` | string | تصفية باسم المؤلف (جزء من الاسم) |
| `available_only` | 1 \| 0 | المتوفر فقط (الكمية > 0) |
| `sort` | latest \| title \| price_asc \| price_desc | الترتيب (افتراضياً latest) |
| `per_page` | 1–50 | عدد العناصر في الصفحة (افتراضياً 15) |
| `page` | integer | رقم الصفحة |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- `meta` يحتوي معلومات الصفحات: `current_page`, `last_page`, `per_page`, `total`.
- `is_favorite` يظهر للمستعير فقط.
- `available_quantity` هي الكمية المتوفرة الآن على الرف.


<details>
<summary><b>200 · بحث "الحاسوب" (يطابق اسم التصنيف)</b></summary>

<div dir="ltr">

`/api/v1/books?search=الحاسوب`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 7,
            "title": "مقدمة في الخوارزميات",
            "author": "توماس كورمن",
            "description": "مقدمة في الخوارزميات — توماس كورمن",
            "available_quantity": 3,
            "is_available": true,
            "price": 5000,
            "cover_image_url": null,
            "category": {
                "id": 2,
                "name": "علوم الحاسوب",
                "name_ar": "علوم الحاسوب",
                "name_en": "Computer Science",
                "description": "Programming and software engineering"
            },
            "is_favorite": false,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:48+03:00"
        },
        {
            "id": 6,
            "title": "The Pragmatic Programmer",
            "author": "Andrew Hunt",
            "description": "The Pragmatic Programmer — Andrew Hunt",
            "available_quantity": 2,
            "is_available": true,
            "price": 4200,
            "cover_image_url": null,
            "category": {
                "id": 2,
                "name": "علوم الحاسوب",
                "name_ar": "علوم الحاسوب",
                "name_en": "Computer Science",
                "description": "Programming and software engineering"
            },
            "is_favorite": false,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:48+03:00"
        },
        "… (1 more)"
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 3,
        "from": 1,
        "to": 3
    }
}
```

</div>
</details>

<details>
<summary><b>200 · كتب تصنيف مع Pagination</b></summary>

<div dir="ltr">

`/api/v1/books?category_id=1&per_page=2`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 4,
            "title": "1984",
            "author": "George Orwell",
            "description": "1984 — George Orwell",
            "available_quantity": 0,
            "is_available": false,
            "price": 2000,
            "cover_image_url": null,
            "category": {
                "id": 1,
                "name": "روايات",
                "name_ar": "روايات",
                "name_en": "Novels",
                "description": "Arabic and world novels"
            },
            "is_favorite": false,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:48+03:00"
        },
        {
            "id": 3,
            "title": "One Hundred Years of Solitude",
            "author": "Gabriel García Márquez",
            "description": "One Hundred Years of Solitude — Gabriel García Márquez",
            "available_quantity": 4,
            "is_available": true,
            "price": 2500,
            "cover_image_url": null,
            "category": {
                "id": 1,
                "name": "روايات",
                "name_ar": "روايات",
                "name_en": "Novels",
                "description": "Arabic and world novels"
            },
            "is_favorite": false,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:48+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 2,
        "per_page": 2,
        "total": 4,
        "from": 1,
        "to": 2
    }
}
```

</div>
</details>

<details>
<summary><b>200 · بحث باسم المؤلف</b></summary>

<div dir="ltr">

`/api/v1/books?search=كنفاني`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 1,
            "title": "رجال في الشمس",
            "author": "غسان كنفاني",
            "description": "رجال في الشمس — غسان كنفاني",
            "available_quantity": 5,
            "is_available": true,
            "price": 1500,
            "cover_image_url": null,
            "category": {
                "id": 1,
                "name": "روايات",
                "name_ar": "روايات",
                "name_en": "Novels",
                "description": "Arabic and world novels"
            },
            "is_favorite": false,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:48+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 1,
        "from": 1,
        "to": 1
    }
}
```

</div>
</details>

<details>
<summary><b>422 · معاملات غير صالحة</b></summary>

<div dir="ltr">

`/api/v1/books?sort=random&per_page=500`

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "sort": [
            "القيمة المختارة لحقل sort غير صالحة."
        ],
        "per_page": [
            "قيمة عدد العناصر في الصفحة يجب ألا تتجاوز 50."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<a id="ep-969daf45"></a>
### تفاصيل كتاب — Show book

<div dir="ltr">

```http
GET /api/v1/books/{{book_id}}
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

كل تفاصيل الكتاب: الاسم، المؤلف، التصنيف، الوصف، السعر، **الكمية المتوفرة**، وصورة الغلاف.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 404 | غير موجود أو محذوف |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "id": 5,
        "title": "Clean Code",
        "author": "Robert C. Martin",
        "description": "Clean Code — Robert C. Martin",
        "available_quantity": 6,
        "is_available": true,
        "price": 4500,
        "cover_image_url": null,
        "category": {
            "id": 2,
            "name": "علوم الحاسوب",
            "name_ar": "علوم الحاسوب",
            "name_en": "Computer Science",
            "description": "Programming and software engineering"
        },
        "is_favorite": true,
        "created_at": "2026-12-12T15:50:48+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>200 · In English</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "Operation completed successfully.",
    "data": {
        "id": 5,
        "title": "Clean Code",
        "author": "Robert C. Martin",
        "description": "Clean Code — Robert C. Martin",
        "available_quantity": 6,
        "is_available": true,
        "price": 4500,
        "cover_image_url": null,
        "category": {
            "id": 2,
            "name": "Computer Science",
            "name_ar": "علوم الحاسوب",
            "name_en": "Computer Science",
            "description": "Programming and software engineering"
        },
        "is_favorite": true,
        "created_at": "2026-12-12T15:50:48+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>404 · غير موجود</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "The requested resource was not found.",
    "errors": [],
    "code": "NOT_FOUND"
}
```

</div>
</details>

---

## 05 · طلبات الاستعارة (Borrower Orders)

عمليات المستعير على طلباته: إنشاء، استعراض، أرشيف، تفاصيل، تأكيد استلام.

<a id="ep-bb441cfd"></a>
### إنشاء طلب استعارة — Create order

<div dir="ltr">

```http
POST /api/v1/orders
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

إنشاء طلب استعارة يضم **كتاباً أو أكثر، ولكل كتاب كميته وموعد إرجاعه الخاص**، مع الموقع ومعلومات الدفع.

يبدأ الطلب بحالة `preparing` (قيد التحضير) و`unpaid`، ويصل إشعار لصاحب المكتبة.

**الصلاحية:** مستعير (Borrower) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `items` | array, مطلوب, 1–10 عناصر | الكتب المطلوبة |
| `items[].book_id` | integer, مطلوب, غير مكرر | رقم الكتاب |
| `items[].quantity` | integer, مطلوب, 1–3 | عدد النسخ |
| `items[].return_date` | date Y-m-d, مطلوب | موعد إرجاع **هذا الكتاب**: بعد اليوم وخلال 30 يوماً |
| `delivery_address` | string, مطلوب, ≤500 | عنوان التوصيل |
| `delivery_city` | string, مطلوب, ≤100 | المدينة |
| `latitude / longitude` | number, اختياري (معاً) | الإحداثيات من GPS |
| `payment_method` | cash_on_delivery \| bank_transfer \| e_wallet | طريقة الدفع |
| `payment_reference` | string, ≤100 | **مطلوب** مع `bank_transfer` و`e_wallet` (رقم الحوالة/العملية) |
| `notes` | string, اختياري, ≤1000 | ملاحظات |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 201 | تم إنشاء الطلب |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | صاحب المكتبة لا يستطيع إنشاء طلبات |
| 422 | `VALIDATION_ERROR` أو `INSUFFICIENT_STOCK` إذا كانت الكمية المتوفرة الآن غير كافية |

#### ملاحظات
- **الأسعار والإجمالي يحسبها الخادم** من قاعدة البيانات؛ أي سعر يرسله التطبيق يُتجاهل.
- **لا يُخصم المخزون عند إنشاء الطلب**، بل عندما يغيّر صاحب المكتبة الحالة إلى «تم الإرسال».
- الحدود (10 كتب، 3 نسخ، 30 يوماً) قابلة للتعديل من `.env`.
- في Postman: يحفظ `order_id` و`order_item_id` تلقائياً.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "items": [
        {
            "book_id": 5,
            "quantity": 2,
            "return_date": "2026-12-19"
        },
        {
            "book_id": 6,
            "quantity": 1,
            "return_date": "2026-12-14"
        }
    ],
    "delivery_address": "المزة، شارع 10، بناء 4",
    "delivery_city": "دمشق",
    "latitude": 33.5138,
    "longitude": 36.2765,
    "payment_method": "cash_on_delivery",
    "payment_reference": null,
    "notes": "الرجاء الاتصال قبل الوصول"
}
```

</div>

<details>
<summary><b>201 · تم إنشاء الطلب</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم إرسال طلب الاستعارة بنجاح.",
    "data": {
        "id": 1,
        "order_number": "ORD-20261212-FTSD5X",
        "status": {
            "value": "preparing",
            "label": "قيد التحضير"
        },
        "payment_status": {
            "value": "unpaid",
            "label": "غير مدفوع"
        },
        "payment": {
            "method": {
                "value": "cash_on_delivery",
                "label": "الدفع عند الاستلام"
            },
            "reference": null
        },
        "delivery": {
            "address": "المزة، شارع 10، بناء 4",
            "city": "دمشق",
            "latitude": 33.5138,
            "longitude": 36.2765
        },
        "notes": "الرجاء الاتصال قبل الوصول",
        "total_amount": 13200,
        "items_count": 2,
        "items": [
            {
                "id": 1,
                "book": {
                    "id": 5,
                    "title": "Clean Code",
                    "author": "Robert C. Martin",
                    "description": "Clean Code — Robert C. Martin",
                    "available_quantity": 6,
                    "is_available": true,
                    "price": 4500,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:48+03:00"
                },
                "quantity": 2,
                "unit_price": 4500,
                "subtotal": 9000,
                "return_date": "2026-12-19",
                "days_remaining": 7,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            },
            {
                "id": 2,
                "book": {
                    "id": 6,
                    "title": "The Pragmatic Programmer",
                    "author": "Andrew Hunt",
                    "description": "The Pragmatic Programmer — Andrew Hunt",
                    "available_quantity": 2,
                    "is_available": true,
                    "price": 4200,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:48+03:00"
                },
                "quantity": 1,
                "unit_price": 4200,
                "subtotal": 4200,
                "return_date": "2026-12-14",
                "days_remaining": 2,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            }
        ],
        "borrower": {
            "id": 2,
            "name": "Demo Borrower",
            "phone": "+963911111111",
            "role": {
                "value": "borrower",
                "label": "مستعير"
            },
            "locale": "ar",
            "address": "المزة، شارع 10",
            "city": "دمشق",
            "phone_verified": false,
            "created_at": "2026-12-12T15:50:48+03:00"
        },
        "sent_at": null,
        "received_at": null,
        "paid_at": null,
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>422 · حقول ناقصة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "items": [
            "حقل الكتب المطلوبة مطلوب."
        ],
        "delivery_address": [
            "حقل عنوان التوصيل مطلوب."
        ],
        "delivery_city": [
            "حقل مدينة التوصيل مطلوب."
        ],
        "payment_method": [
            "حقل طريقة الدفع مطلوب."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<details>
<summary><b>422 · أخطاء في عناصر الطلب</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "payment_reference": [
            "حقل الرقم المرجعي للدفع مطلوب."
        ],
        "items.0.book_id": [
            "لا يمكن تكرار الكتاب نفسه داخل الطلب."
        ],
        "items.1.book_id": [
            "لا يمكن تكرار الكتاب نفسه داخل الطلب."
        ],
        "items.0.quantity": [
            "قيمة الكمية يجب ألا تتجاوز 3."
        ],
        "items.0.return_date": [
            "حقل موعد الإرجاع يجب أن يكون تاريخاً بعد 2026-12-12."
        ],
        "items.1.return_date": [
            "حقل موعد الإرجاع يجب أن يكون تاريخاً قبل أو يساوي 2027-01-11."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<details>
<summary><b>422 · الكتاب غير متوفر (INSUFFICIENT_STOCK)</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "الكمية المتوفرة غير كافية لبعض الكتب.",
    "errors": {
        "items.0.quantity": [
            "الكتاب «1984» غير متاح حالياً."
        ]
    },
    "code": "INSUFFICIENT_STOCK"
}
```

</div>
</details>

<details>
<summary><b>403 · صاحب المكتبة لا يطلب</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "ليس لديك صلاحية لتنفيذ هذه العملية.",
    "errors": [],
    "code": "FORBIDDEN"
}
```

</div>
</details>

<a id="ep-ebf20d7b"></a>
### تأكيد الاستلام — Confirm receipt

<div dir="ltr">

```http
PATCH /api/v1/orders/{{order_id}}/confirm-receipt
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

يؤكد المستعير وصول طلبه: `sent` ← `received`. هذا هو التغيير الوحيد الذي يملكه المستعير على حالة الطلب.

**الصلاحية:** مستعير (Borrower) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التأكيد |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 404 | الطلب غير موجود أو يخص مستخدماً آخر |
| 409 | الطلب ليس بحالة «تم الإرسال» (`INVALID_STATUS_TRANSITION`) |


<details>
<summary><b>200 · تم تأكيد الاستلام</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تأكيد استلام الطلب.",
    "data": {
        "id": 1,
        "order_number": "ORD-20261212-FTSD5X",
        "status": {
            "value": "received",
            "label": "مستلمة"
        },
        "payment_status": {
            "value": "unpaid",
            "label": "غير مدفوع"
        },
        "payment": {
            "method": {
                "value": "cash_on_delivery",
                "label": "الدفع عند الاستلام"
            },
            "reference": null
        },
        "delivery": {
            "address": "المزة، شارع 10، بناء 4",
            "city": "دمشق",
            "latitude": 33.5138,
            "longitude": 36.2765
        },
        "notes": "الرجاء الاتصال قبل الوصول",
        "total_amount": 13200,
        "items_count": 2,
        "items": [
            {
                "id": 1,
                "book": {
                    "id": 5,
                    "title": "Clean Code",
                    "author": "Robert C. Martin",
                    "description": "Clean Code — Robert C. Martin",
                    "available_quantity": 4,
                    "is_available": true,
                    "price": 4500,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 2,
                "unit_price": 4500,
                "subtotal": 9000,
                "return_date": "2026-12-19",
                "days_remaining": 7,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            },
            {
                "id": 2,
                "book": {
                    "id": 6,
                    "title": "The Pragmatic Programmer",
                    "author": "Andrew Hunt",
                    "description": "The Pragmatic Programmer — Andrew Hunt",
                    "available_quantity": 1,
                    "is_available": true,
                    "price": 4200,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 1,
                "unit_price": 4200,
                "subtotal": 4200,
                "return_date": "2026-12-14",
                "days_remaining": 2,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            }
        ],
        "sent_at": "2026-12-12T15:50:50+03:00",
        "received_at": "2026-12-12T15:50:50+03:00",
        "paid_at": null,
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>409 · الطلب لم يُرسل بعد</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "لا يمكن تغيير حالة الطلب من \"قيد التحضير\" إلى \"مستلمة\".",
    "errors": [],
    "code": "INVALID_STATUS_TRANSITION"
}
```

</div>
</details>

<a id="ep-2efa4e2b"></a>
### طلباتي والأرشيف — My orders

<div dir="ltr">

```http
GET /api/v1/orders
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

طلبات المستخدم الحالي فقط، الأحدث أولاً، مع Pagination.

**الصلاحية:** مستعير (Borrower) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `status` | preparing \| sent \| received | تصفية حسب الحالة |
| `archived` | 1 \| 0 | `1` = **أرشيف الاستعارات السابقة** (المستلمة)، `0` = الطلبات الحالية |
| `per_page` | 1–50 | عدد العناصر |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |


<details>
<summary><b>200 · كل طلباتي</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 1,
            "order_number": "ORD-20261212-FTSD5X",
            "status": {
                "value": "received",
                "label": "مستلمة"
            },
            "payment_status": {
                "value": "unpaid",
                "label": "غير مدفوع"
            },
            "payment": {
                "method": {
                    "value": "cash_on_delivery",
                    "label": "الدفع عند الاستلام"
                },
                "reference": null
            },
            "delivery": {
                "address": "المزة، شارع 10، بناء 4",
                "city": "دمشق",
                "latitude": 33.5138,
                "longitude": 36.2765
            },
            "notes": "الرجاء الاتصال قبل الوصول",
            "total_amount": 13200,
            "items_count": 2,
            "items": [
                {
                    "id": 1,
                    "book": {
                        "id": 5,
                        "title": "Clean Code",
                        "author": "Robert C. Martin",
                        "description": "Clean Code — Robert C. Martin",
                        "available_quantity": 4,
                        "is_available": true,
                        "price": 4500,
                        "cover_image_url": null,
                        "created_at": "2026-12-12T15:50:48+03:00",
                        "updated_at": "2026-12-12T15:50:50+03:00"
                    },
                    "quantity": 2,
                    "unit_price": 4500,
                    "subtotal": 9000,
                    "return_date": "2026-12-19",
                    "days_remaining": 7,
                    "is_overdue": false,
                    "is_returned": false,
                    "returned_at": null
                },
                {
                    "id": 2,
                    "book": {
                        "id": 6,
                        "title": "The Pragmatic Programmer",
                        "author": "Andrew Hunt",
                        "description": "The Pragmatic Programmer — Andrew Hunt",
                        "available_quantity": 1,
                        "is_available": true,
                        "price": 4200,
                        "cover_image_url": null,
                        "created_at": "2026-12-12T15:50:48+03:00",
                        "updated_at": "2026-12-12T15:50:50+03:00"
                    },
                    "quantity": 1,
                    "unit_price": 4200,
                    "subtotal": 4200,
                    "return_date": "2026-12-14",
                    "days_remaining": 2,
                    "is_overdue": false,
                    "is_returned": false,
                    "returned_at": null
                }
            ],
            "sent_at": "2026-12-12T15:50:50+03:00",
            "received_at": "2026-12-12T15:50:50+03:00",
            "paid_at": null,
            "created_at": "2026-12-12T15:50:50+03:00",
            "updated_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 1,
        "from": 1,
        "to": 1
    }
}
```

</div>
</details>

<details>
<summary><b>200 · الأرشيف</b></summary>

<div dir="ltr">

`/api/v1/orders?archived=1`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 1,
            "order_number": "ORD-20261212-FTSD5X",
            "status": {
                "value": "received",
                "label": "مستلمة"
            },
            "payment_status": {
                "value": "unpaid",
                "label": "غير مدفوع"
            },
            "payment": {
                "method": {
                    "value": "cash_on_delivery",
                    "label": "الدفع عند الاستلام"
                },
                "reference": null
            },
            "delivery": {
                "address": "المزة، شارع 10، بناء 4",
                "city": "دمشق",
                "latitude": 33.5138,
                "longitude": 36.2765
            },
            "notes": "الرجاء الاتصال قبل الوصول",
            "total_amount": 13200,
            "items_count": 2,
            "items": [
                {
                    "id": 1,
                    "book": {
                        "id": 5,
                        "title": "Clean Code",
                        "author": "Robert C. Martin",
                        "description": "Clean Code — Robert C. Martin",
                        "available_quantity": 4,
                        "is_available": true,
                        "price": 4500,
                        "cover_image_url": null,
                        "created_at": "2026-12-12T15:50:48+03:00",
                        "updated_at": "2026-12-12T15:50:50+03:00"
                    },
                    "quantity": 2,
                    "unit_price": 4500,
                    "subtotal": 9000,
                    "return_date": "2026-12-19",
                    "days_remaining": 7,
                    "is_overdue": false,
                    "is_returned": false,
                    "returned_at": null
                },
                {
                    "id": 2,
                    "book": {
                        "id": 6,
                        "title": "The Pragmatic Programmer",
                        "author": "Andrew Hunt",
                        "description": "The Pragmatic Programmer — Andrew Hunt",
                        "available_quantity": 1,
                        "is_available": true,
                        "price": 4200,
                        "cover_image_url": null,
                        "created_at": "2026-12-12T15:50:48+03:00",
                        "updated_at": "2026-12-12T15:50:50+03:00"
                    },
                    "quantity": 1,
                    "unit_price": 4200,
                    "subtotal": 4200,
                    "return_date": "2026-12-14",
                    "days_remaining": 2,
                    "is_overdue": false,
                    "is_returned": false,
                    "returned_at": null
                }
            ],
            "sent_at": "2026-12-12T15:50:50+03:00",
            "received_at": "2026-12-12T15:50:50+03:00",
            "paid_at": null,
            "created_at": "2026-12-12T15:50:50+03:00",
            "updated_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 1,
        "from": 1,
        "to": 1
    }
}
```

</div>
</details>

<a id="ep-d27159be"></a>
### تفاصيل طلب — Show order

<div dir="ltr">

```http
GET /api/v1/orders/{{order_id}}
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

تفاصيل الطلب مع كتبه. لكل كتاب: `return_date` و`days_remaining` (سالب عند التأخر) و`is_overdue` و`is_returned`.

**الصلاحية:** مستعير (Borrower) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 404 | غير موجود، **أو يخص مستخدماً آخر** (لا يُكشف وجوده) |


<details>
<summary><b>200 · طلب مستلم</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "id": 1,
        "order_number": "ORD-20261212-FTSD5X",
        "status": {
            "value": "received",
            "label": "مستلمة"
        },
        "payment_status": {
            "value": "unpaid",
            "label": "غير مدفوع"
        },
        "payment": {
            "method": {
                "value": "cash_on_delivery",
                "label": "الدفع عند الاستلام"
            },
            "reference": null
        },
        "delivery": {
            "address": "المزة، شارع 10، بناء 4",
            "city": "دمشق",
            "latitude": 33.5138,
            "longitude": 36.2765
        },
        "notes": "الرجاء الاتصال قبل الوصول",
        "total_amount": 13200,
        "items_count": 2,
        "items": [
            {
                "id": 1,
                "book": {
                    "id": 5,
                    "title": "Clean Code",
                    "author": "Robert C. Martin",
                    "description": "Clean Code — Robert C. Martin",
                    "available_quantity": 4,
                    "is_available": true,
                    "price": 4500,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 2,
                "unit_price": 4500,
                "subtotal": 9000,
                "return_date": "2026-12-19",
                "days_remaining": 7,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            },
            {
                "id": 2,
                "book": {
                    "id": 6,
                    "title": "The Pragmatic Programmer",
                    "author": "Andrew Hunt",
                    "description": "The Pragmatic Programmer — Andrew Hunt",
                    "available_quantity": 1,
                    "is_available": true,
                    "price": 4200,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 1,
                "unit_price": 4200,
                "subtotal": 4200,
                "return_date": "2026-12-14",
                "days_remaining": 2,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            }
        ],
        "sent_at": "2026-12-12T15:50:50+03:00",
        "received_at": "2026-12-12T15:50:50+03:00",
        "paid_at": null,
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>200 · تفاصيل طلب قيد التحضير</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "id": 1,
        "order_number": "ORD-20261212-FTSD5X",
        "status": {
            "value": "preparing",
            "label": "قيد التحضير"
        },
        "payment_status": {
            "value": "unpaid",
            "label": "غير مدفوع"
        },
        "payment": {
            "method": {
                "value": "cash_on_delivery",
                "label": "الدفع عند الاستلام"
            },
            "reference": null
        },
        "delivery": {
            "address": "المزة، شارع 10، بناء 4",
            "city": "دمشق",
            "latitude": 33.5138,
            "longitude": 36.2765
        },
        "notes": "الرجاء الاتصال قبل الوصول",
        "total_amount": 13200,
        "items_count": 2,
        "items": [
            {
                "id": 1,
                "book": {
                    "id": 5,
                    "title": "Clean Code",
                    "author": "Robert C. Martin",
                    "description": "Clean Code — Robert C. Martin",
                    "available_quantity": 6,
                    "is_available": true,
                    "price": 4500,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:48+03:00"
                },
                "quantity": 2,
                "unit_price": 4500,
                "subtotal": 9000,
                "return_date": "2026-12-19",
                "days_remaining": 7,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            },
            {
                "id": 2,
                "book": {
                    "id": 6,
                    "title": "The Pragmatic Programmer",
                    "author": "Andrew Hunt",
                    "description": "The Pragmatic Programmer — Andrew Hunt",
                    "available_quantity": 2,
                    "is_available": true,
                    "price": 4200,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:48+03:00"
                },
                "quantity": 1,
                "unit_price": 4200,
                "subtotal": 4200,
                "return_date": "2026-12-14",
                "days_remaining": 2,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            }
        ],
        "sent_at": null,
        "received_at": null,
        "paid_at": null,
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>404 · طلب مستخدم آخر</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "العنصر المطلوب غير موجود.",
    "errors": [],
    "code": "NOT_FOUND"
}
```

</div>
</details>

---

## 06 · المفضلة (Favorites)

قائمة الكتب المفضلة للمستعير.

<a id="ep-64349be7"></a>
### إضافة إلى المفضلة — Add favorite

<div dir="ltr">

```http
POST /api/v1/favorites/{{book_id}}
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

إضافة كتاب إلى المفضلة. **آمنة للتكرار**: إضافة الكتاب نفسه مرتين لا تنشئ سجلاً ثانياً.

**الصلاحية:** مستعير (Borrower) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تمت الإضافة |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | صاحب المكتبة ليس لديه مفضلة |
| 404 | العنصر غير موجود (`NOT_FOUND`) |


<details>
<summary><b>200 · أُضيف إلى المفضلة</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تمت إضافة الكتاب إلى المفضلة.",
    "data": {
        "id": 5,
        "title": "Clean Code",
        "author": "Robert C. Martin",
        "description": "Clean Code — Robert C. Martin",
        "available_quantity": 6,
        "is_available": true,
        "price": 4500,
        "cover_image_url": null,
        "category": {
            "id": 2,
            "name": "علوم الحاسوب",
            "name_ar": "علوم الحاسوب",
            "name_en": "Computer Science",
            "description": "Programming and software engineering"
        },
        "is_favorite": true,
        "created_at": "2026-12-12T15:50:48+03:00",
        "updated_at": "2026-12-12T15:50:48+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>404 · كتاب غير موجود</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "العنصر المطلوب غير موجود.",
    "errors": [],
    "code": "NOT_FOUND"
}
```

</div>
</details>

<a id="ep-a677b709"></a>
### قائمة المفضلة — List favorites

<div dir="ltr">

```http
GET /api/v1/favorites
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

الكتب المفضلة، الأحدث إضافةً أولاً، مع Pagination.

**الصلاحية:** مستعير (Borrower) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `per_page` | 1–50 | عدد العناصر |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 1,
            "title": "رجال في الشمس",
            "author": "غسان كنفاني",
            "description": "رجال في الشمس — غسان كنفاني",
            "available_quantity": 5,
            "is_available": true,
            "price": 1500,
            "cover_image_url": null,
            "category": {
                "id": 1,
                "name": "روايات",
                "name_ar": "روايات",
                "name_en": "Novels",
                "description": "Arabic and world novels"
            },
            "is_favorite": true,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:48+03:00"
        },
        {
            "id": 5,
            "title": "Clean Code",
            "author": "Robert C. Martin",
            "description": "Clean Code — Robert C. Martin",
            "available_quantity": 6,
            "is_available": true,
            "price": 4500,
            "cover_image_url": null,
            "category": {
                "id": 2,
                "name": "علوم الحاسوب",
                "name_ar": "علوم الحاسوب",
                "name_en": "Computer Science",
                "description": "Programming and software engineering"
            },
            "is_favorite": true,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 2,
        "from": 1,
        "to": 2
    }
}
```

</div>
</details>

<a id="ep-358f566a"></a>
### إزالة من المفضلة — Remove favorite

<div dir="ltr">

```http
DELETE /api/v1/favorites/{{book_id}}
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

إزالة كتاب من المفضلة.

**الصلاحية:** مستعير (Borrower) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تمت الإزالة |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |


<details>
<summary><b>200 · تمت الإزالة</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تمت إزالة الكتاب من المفضلة.",
    "data": null
}
```

</div>
</details>

---

## 07 · الإشعارات (Notifications)

إشعارات داخل التطبيق للطرفين.

<a id="ep-0e99ddc5"></a>
### قائمة الإشعارات — List notifications

<div dir="ltr">

```http
GET /api/v1/notifications
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

إشعارات المستخدم الحالي، الأحدث أولاً. **العنوان والنص يُترجمان حسب `Accept-Language` لحظة القراءة.**

| `kind` | المستلم | متى |
|---|---|---|
| `new_order` | صاحب المكتبة | وصول طلب جديد |
| `order_status_changed` | المستعير | تغيير حالة طلبه |
| `return_due_soon` | المستعير | قبل 1–3 أيام من موعد إرجاع كتاب |
| `return_due_today` | المستعير | يوم موعد الإرجاع |
| `return_overdue` | المستعير | بعد تجاوز الموعد |

`data` يحتوي معرّفات للتنقل، مثل `order_id` لفتح شاشة الطلب.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `unread_only` | 1 \| 0 | غير المقروءة فقط |
| `per_page` | 1–50 | عدد العناصر (افتراضياً 20) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |

#### ملاحظات
- كل تذكير يُرسل **مرة واحدة فقط** لكل كتاب (مهمة يومية الساعة 09:00).


<details>
<summary><b>200 · إشعارات المستعير (تغيير حالة + تذكير)</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": "0aa14509-b60e-4b9d-b41d-32bd8fd73b15",
            "kind": "return_due_soon",
            "title": "اقتراب موعد الإرجاع",
            "body": "تبقى 2 يوم لإرجاع كتاب «The Pragmatic Programmer». موعد الإرجاع: 2026-12-14.",
            "data": {
                "order_id": 1,
                "order_item_id": 2,
                "order_number": "ORD-20261212-FTSD5X",
                "book": "The Pragmatic Programmer",
                "date": "2026-12-14",
                "days": 2
            },
            "is_read": false,
            "read_at": null,
            "created_at": "2026-12-12T15:50:50+03:00"
        },
        {
            "id": "fb29c7f5-6f0c-4d66-915e-8f44f59f6a15",
            "kind": "order_status_changed",
            "title": "تحديث حالة الطلب",
            "body": "تم تغيير حالة طلبك رقم ORD-20261212-FTSD5X إلى \"تم الإرسال\".",
            "data": {
                "order_id": 1,
                "order_number": "ORD-20261212-FTSD5X",
                "status": "sent"
            },
            "is_read": false,
            "read_at": null,
            "created_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 20,
        "total": 2,
        "from": 1,
        "to": 2
    }
}
```

</div>
</details>

<details>
<summary><b>200 · Borrower notifications (English)</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "Operation completed successfully.",
    "data": [
        {
            "id": "0aa14509-b60e-4b9d-b41d-32bd8fd73b15",
            "kind": "return_due_soon",
            "title": "Return date approaching",
            "body": "2 day(s) left to return \"The Pragmatic Programmer\". Return date: 2026-12-14.",
            "data": {
                "order_id": 1,
                "order_item_id": 2,
                "order_number": "ORD-20261212-FTSD5X",
                "book": "The Pragmatic Programmer",
                "date": "2026-12-14",
                "days": 2
            },
            "is_read": false,
            "read_at": null,
            "created_at": "2026-12-12T15:50:50+03:00"
        },
        {
            "id": "fb29c7f5-6f0c-4d66-915e-8f44f59f6a15",
            "kind": "order_status_changed",
            "title": "Order status updated",
            "body": "Your order ORD-20261212-FTSD5X is now \"Sent\".",
            "data": {
                "order_id": 1,
                "order_number": "ORD-20261212-FTSD5X",
                "status": "sent"
            },
            "is_read": false,
            "read_at": null,
            "created_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 20,
        "total": 2,
        "from": 1,
        "to": 2
    }
}
```

</div>
</details>

<details>
<summary><b>200 · إشعارات صاحب المكتبة (طلب جديد)</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": "bc3e4aa0-0b3e-4444-a7fe-092b9765f402",
            "kind": "new_order",
            "title": "طلب استعارة جديد",
            "body": "أرسل سامي الأحمد طلب استعارة جديد رقم ORD-20261212-N9LHMQ يحتوي على 1 كتاب.",
            "data": {
                "order_id": 2,
                "order_number": "ORD-20261212-N9LHMQ",
                "name": "سامي الأحمد",
                "count": 1
            },
            "is_read": false,
            "read_at": null,
            "created_at": "2026-12-12T15:50:50+03:00"
        },
        {
            "id": "c57fc9dc-0cb2-4c58-825e-5b7d4cd96589",
            "kind": "new_order",
            "title": "طلب استعارة جديد",
            "body": "أرسل Demo Borrower طلب استعارة جديد رقم ORD-20261212-FTSD5X يحتوي على 2 كتاب.",
            "data": {
                "order_id": 1,
                "order_number": "ORD-20261212-FTSD5X",
                "name": "Demo Borrower",
                "count": 2
            },
            "is_read": false,
            "read_at": null,
            "created_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 20,
        "total": 2,
        "from": 1,
        "to": 2
    }
}
```

</div>
</details>

<a id="ep-ed7f7a15"></a>
### عدد غير المقروءة — Unread count

<div dir="ltr">

```http
GET /api/v1/notifications/unread-count
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

عدد الإشعارات غير المقروءة (للشارة على أيقونة الجرس).

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "unread_count": 2
    }
}
```

</div>
</details>

<a id="ep-e10e37b4"></a>
### تعليم إشعار كمقروء — Mark as read

<div dir="ltr">

```http
PATCH /api/v1/notifications/{{notification_id}}/read
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

تعليم إشعار واحد كمقروء. `id` هو UUID من قائمة الإشعارات.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 404 | غير موجود أو يخص مستخدماً آخر |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تعليم الإشعار كمقروء.",
    "data": {
        "id": "0aa14509-b60e-4b9d-b41d-32bd8fd73b15",
        "kind": "return_due_soon",
        "title": "اقتراب موعد الإرجاع",
        "body": "تبقى 2 يوم لإرجاع كتاب «The Pragmatic Programmer». موعد الإرجاع: 2026-12-14.",
        "data": {
            "order_id": 1,
            "order_item_id": 2,
            "order_number": "ORD-20261212-FTSD5X",
            "book": "The Pragmatic Programmer",
            "date": "2026-12-14",
            "days": 2
        },
        "is_read": true,
        "read_at": "2026-12-12T15:50:50+03:00",
        "created_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>404 · إشعار مستخدم آخر</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "العنصر المطلوب غير موجود.",
    "errors": [],
    "code": "NOT_FOUND"
}
```

</div>
</details>

<a id="ep-6521f96f"></a>
### تعليم الكل كمقروء — Mark all as read

<div dir="ltr">

```http
PATCH /api/v1/notifications/read-all
Authorization: Bearer {token}
Accept-Language: ar
```

</div>

تعليم كل إشعارات المستخدم كمقروءة.

**الصلاحية:** أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تعليم جميع الإشعارات كمقروءة.",
    "data": null
}
```

</div>
</details>

---

## 08 · إدارة التصنيفات (Admin Categories)

خاص بصاحب المكتبة.

<a id="ep-390b46c0"></a>
### إضافة تصنيف — Create category

<div dir="ltr">

```http
POST /api/v1/admin/categories
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

إضافة تصنيف باسمين عربي وإنجليزي.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `name_ar` | string, مطلوب, فريد, ≤100 | الاسم بالعربية |
| `name_en` | string, مطلوب, فريد, ≤100 | الاسم بالإنجليزية |
| `description` | string, اختياري, ≤1000 | الوصف |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 201 | تمت الإضافة |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- يحفظ `new_category_id` تلقائياً.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "name_ar": "فلسفة",
    "name_en": "Philosophy",
    "description": "كتب الفلسفة والمنطق"
}
```

</div>

<details>
<summary><b>201 · تمت الإضافة</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تمت إضافة التصنيف بنجاح.",
    "data": {
        "id": 5,
        "name": "فلسفة",
        "name_ar": "فلسفة",
        "name_en": "Philosophy",
        "description": "كتب الفلسفة والمنطق"
    }
}
```

</div>
</details>

<details>
<summary><b>422 · اسم مكرر</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "name_ar": [
            "قيمة الاسم بالعربية مستخدمة مسبقاً."
        ],
        "name_en": [
            "قيمة الاسم بالإنجليزية مستخدمة مسبقاً."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<details>
<summary><b>403 · مستعير</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "ليس لديك صلاحية لتنفيذ هذه العملية.",
    "errors": [],
    "code": "FORBIDDEN"
}
```

</div>
</details>

<a id="ep-8c42eba1"></a>
### تعديل تصنيف — Update category

<div dir="ltr">

```http
PUT /api/v1/admin/categories/{{new_category_id}}
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

تعديل جزئي لتصنيف (أرسل الحقول المراد تغييرها فقط).

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `name_ar` | string, فريد |  |
| `name_en` | string, فريد |  |
| `description` | string \| null |  |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التعديل |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "name_en": "Philosophy & Logic"
}
```

</div>

<details>
<summary><b>200 · تم التعديل</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تعديل التصنيف بنجاح.",
    "data": {
        "id": 5,
        "name": "فلسفة",
        "name_ar": "فلسفة",
        "name_en": "Philosophy & Logic",
        "description": "كتب الفلسفة والمنطق"
    }
}
```

</div>
</details>

<a id="ep-0d09977b"></a>
### حذف تصنيف — Delete category

<div dir="ltr">

```http
DELETE /api/v1/admin/categories/{{new_category_id}}
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

حذف تصنيف **فارغ** فقط؛ التصنيف الذي فيه كتب (حتى المحذوفة) لا يُحذف حفاظاً على سجل الطلبات.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم الحذف |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 409 | التصنيف يحتوي كتباً (`CATEGORY_HAS_BOOKS`) |


<details>
<summary><b>409 · يحتوي كتباً</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "لا يمكن حذف تصنيف يحتوي على كتب.",
    "errors": [],
    "code": "CATEGORY_HAS_BOOKS"
}
```

</div>
</details>

<details>
<summary><b>200 · تم الحذف</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم حذف التصنيف بنجاح.",
    "data": null
}
```

</div>
</details>

---

## 09 · إدارة الكتب (Admin Books)

خاص بصاحب المكتبة: إضافة وتعديل وحذف الكتب والمخزون.

<a id="ep-2de819b7"></a>
### إضافة كتاب — Create book

<div dir="ltr">

```http
POST /api/v1/admin/books
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

إضافة كتاب بكل التفاصيل المطلوبة: الاسم، التصنيف، المؤلف، الكمية المتوفرة، السعر، الوصف.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `title` | string, مطلوب, ≤255 | اسم الكتاب |
| `author` | string, مطلوب, ≤255 | اسم المؤلف |
| `category_id` | integer, مطلوب | التصنيف |
| `quantity` | integer, مطلوب, ≥0 | الكمية المتوفرة |
| `price` | number, مطلوب, ≥0, منزلتان عشريتان | سعر الاستعارة للنسخة |
| `description` | string, اختياري, ≤5000 | وصف الكتاب |
| `cover_image` | ملف صورة jpg/png/webp ≤2MB, اختياري | صورة الغلاف (multipart فقط) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 201 | تمت الإضافة |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- لإرفاق صورة غلاف استخدم الطلب التالي (multipart/form-data).
- يحفظ `new_book_id` تلقائياً.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "title": "الأمير",
    "author": "نيكولو مكيافيلي",
    "category_id": 3,
    "quantity": 4,
    "price": 2200,
    "description": "كتاب كلاسيكي في الفكر السياسي."
}
```

</div>

<details>
<summary><b>201 · تمت الإضافة</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تمت إضافة الكتاب بنجاح.",
    "data": {
        "id": 12,
        "title": "الأمير",
        "author": "نيكولو مكيافيلي",
        "description": "كتاب كلاسيكي في الفكر السياسي.",
        "available_quantity": 4,
        "is_available": true,
        "price": 2200,
        "cover_image_url": null,
        "category": {
            "id": 3,
            "name": "تاريخ",
            "name_ar": "تاريخ",
            "name_en": "History",
            "description": "History and civilizations"
        },
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>422 · حقول ناقصة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "title": [
            "حقل اسم الكتاب مطلوب."
        ],
        "author": [
            "حقل اسم المؤلف مطلوب."
        ],
        "category_id": [
            "حقل التصنيف مطلوب."
        ],
        "quantity": [
            "حقل الكمية مطلوب."
        ],
        "price": [
            "حقل السعر مطلوب."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<details>
<summary><b>422 · قيم غير صالحة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "category_id": [
            "القيمة المختارة لحقل التصنيف غير موجودة."
        ],
        "quantity": [
            "قيمة الكمية يجب أن تكون 0 على الأقل."
        ],
        "price": [
            "قيمة السعر يجب أن تكون 0 على الأقل."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<a id="ep-e5c919e3"></a>
### إضافة كتاب مع صورة غلاف — Create book (multipart)

<div dir="ltr">

```http
POST /api/v1/admin/books
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

نفس إضافة الكتاب لكن بصيغة `multipart/form-data` لرفع صورة الغلاف. اختر ملفاً في الحقل `cover_image`.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 201 | تمت الإضافة |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- رابط الصورة يعود في `cover_image_url` (يتطلب تشغيل `php artisan storage:link` على الخادم).


**الطلب (multipart/form-data):**

| الحقل | القيمة |
|---|---|
| `title` | كليلة ودمنة |
| `author` | ابن المقفع |
| `category_id` | 1 |
| `quantity` | 3 |
| `price` | 1500 |
| `description` | حكايات على لسان الحيوان. |
| `cover_image` | (ملف صورة) |

<a id="ep-d7c8f889"></a>
### تعديل كتاب — Update book

<div dir="ltr">

```http
PUT /api/v1/admin/books/{{new_book_id}}
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

تعديل جزئي: أرسل الحقول المراد تغييرها فقط. تغيير السعر لا يؤثر على الطلبات السابقة (السعر محفوظ وقت الطلب).

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `title` | string, مطلوب, ≤255 | اسم الكتاب |
| `author` | string, مطلوب, ≤255 | اسم المؤلف |
| `category_id` | integer, مطلوب | التصنيف |
| `quantity` | integer, مطلوب, ≥0 | الكمية المتوفرة |
| `price` | number, مطلوب, ≥0, منزلتان عشريتان | سعر الاستعارة للنسخة |
| `description` | string, اختياري, ≤5000 | وصف الكتاب |
| `cover_image` | ملف صورة jpg/png/webp ≤2MB, اختياري | صورة الغلاف (multipart فقط) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التعديل |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- **مع صورة:** PHP لا يقرأ ملفات `multipart` في `PUT`، لذا أرسل `POST` إلى الرابط نفسه مع الحقل `_method=PUT`.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "price": 2500,
    "quantity": 6
}
```

</div>

<details>
<summary><b>200 · تم التعديل</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تعديل الكتاب بنجاح.",
    "data": {
        "id": 12,
        "title": "الأمير",
        "author": "نيكولو مكيافيلي",
        "description": "كتاب كلاسيكي في الفكر السياسي.",
        "available_quantity": 6,
        "is_available": true,
        "price": 2500,
        "cover_image_url": null,
        "category": {
            "id": 3,
            "name": "تاريخ",
            "name_ar": "تاريخ",
            "name_en": "History",
            "description": "History and civilizations"
        },
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<a id="ep-50158ab4"></a>
### تعديل الكمية المتوفرة — Update stock

<div dir="ltr">

```http
PATCH /api/v1/admin/books/{{new_book_id}}/stock
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

ضبط الكمية المتوفرة على الرف بقيمة مطلقة (مثلاً بعد جرد أو شراء نسخ جديدة).

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `quantity` | integer, مطلوب, ≥0 | الكمية الجديدة |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التعديل |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "quantity": 10
}
```

</div>

<details>
<summary><b>200 · تم التعديل</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تعديل الكمية المتوفرة بنجاح.",
    "data": {
        "id": 12,
        "title": "الأمير",
        "author": "نيكولو مكيافيلي",
        "description": "كتاب كلاسيكي في الفكر السياسي.",
        "available_quantity": 10,
        "is_available": true,
        "price": 2500,
        "cover_image_url": null,
        "category": {
            "id": 3,
            "name": "تاريخ",
            "name_ar": "تاريخ",
            "name_en": "History",
            "description": "History and civilizations"
        },
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>422 · كمية سالبة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "quantity": [
            "قيمة الكمية يجب أن تكون 0 على الأقل."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<a id="ep-b6d3511b"></a>
### حذف كتاب — Delete book

<div dir="ltr">

```http
DELETE /api/v1/admin/books/{{new_book_id}}
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

حذف ناعم (Soft Delete): يختفي الكتاب من الكتالوج، ويبقى ظاهراً في الطلبات السابقة.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم الحذف |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 409 | الكتاب ضمن طلب قيد التحضير (`BOOK_HAS_PENDING_ORDERS`) |


<details>
<summary><b>409 · ضمن طلب قيد التحضير</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "لا يمكن حذف كتاب موجود في طلبات قيد التحضير.",
    "errors": [],
    "code": "BOOK_HAS_PENDING_ORDERS"
}
```

</div>
</details>

<details>
<summary><b>200 · تم الحذف</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم حذف الكتاب بنجاح.",
    "data": null
}
```

</div>
</details>

---

## 10 · إدارة الطلبات (Admin Orders)

خاص بصاحب المكتبة: كل الطلبات، تغيير الحالة (مع خصم المخزون)، الدفع، الإرجاع.

<a id="ep-6225819c"></a>
### تغيير حالة الطلب — Update order status

<div dir="ltr">

```http
PATCH /api/v1/admin/orders/{{order_id}}/status
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

تغيير حالة الطلب وفق المسار الوحيد المسموح:

`preparing` (قيد التحضير) ← `sent` (تم الإرسال) ← `received` (مستلمة)

**عند الانتقال إلى `sent` يُخصم المخزون تلقائياً** لكل كتب الطلب، ويصل إشعار للمستعير.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `status` | sent \| received, مطلوب | الحالة الجديدة (خطوة واحدة للأمام) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التغيير |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 409 | `INVALID_STATUS_TRANSITION` (انتقال غير مسموح أو مكرر) أو `INSUFFICIENT_STOCK` (لا يكفي المخزون عند الإرسال) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- لا قفز (`preparing` ← `received`) ولا رجوع للخلف.
- الخصم **كل شيء أو لا شيء**: إن نقص كتاب واحد لا يُخصم أي كتاب ويبقى الطلب قيد التحضير.
- في خطأ `INSUFFICIENT_STOCK` هنا، مفاتيح `errors` بصيغة `order_items.{id}` حيث `id` هو `items[].id` في تفاصيل الطلب.
- محمي من التكرار والطلبات المتزامنة (Row Locking): الإرسال المكرر لا يخصم مرتين.
- في المثال: مخزون الكتاب 5 كان 6 وأصبح 4 بعد الإرسال.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "status": "sent"
}
```

</div>

<details>
<summary><b>200 · تم الإرسال وخُصم المخزون</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تحديث حالة الطلب بنجاح.",
    "data": {
        "id": 1,
        "order_number": "ORD-20261212-FTSD5X",
        "status": {
            "value": "sent",
            "label": "تم الإرسال"
        },
        "payment_status": {
            "value": "unpaid",
            "label": "غير مدفوع"
        },
        "payment": {
            "method": {
                "value": "cash_on_delivery",
                "label": "الدفع عند الاستلام"
            },
            "reference": null
        },
        "delivery": {
            "address": "المزة، شارع 10، بناء 4",
            "city": "دمشق",
            "latitude": 33.5138,
            "longitude": 36.2765
        },
        "notes": "الرجاء الاتصال قبل الوصول",
        "total_amount": 13200,
        "items_count": 2,
        "items": [
            {
                "id": 1,
                "book": {
                    "id": 5,
                    "title": "Clean Code",
                    "author": "Robert C. Martin",
                    "description": "Clean Code — Robert C. Martin",
                    "available_quantity": 4,
                    "is_available": true,
                    "price": 4500,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 2,
                "unit_price": 4500,
                "subtotal": 9000,
                "return_date": "2026-12-19",
                "days_remaining": 7,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            },
            {
                "id": 2,
                "book": {
                    "id": 6,
                    "title": "The Pragmatic Programmer",
                    "author": "Andrew Hunt",
                    "description": "The Pragmatic Programmer — Andrew Hunt",
                    "available_quantity": 1,
                    "is_available": true,
                    "price": 4200,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 1,
                "unit_price": 4200,
                "subtotal": 4200,
                "return_date": "2026-12-14",
                "days_remaining": 2,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            }
        ],
        "borrower": {
            "id": 2,
            "name": "Demo Borrower",
            "phone": "+963911111111",
            "role": {
                "value": "borrower",
                "label": "مستعير"
            },
            "locale": "ar",
            "address": "المزة، شارع 10",
            "city": "دمشق",
            "phone_verified": false,
            "created_at": "2026-12-12T15:50:48+03:00"
        },
        "sent_at": "2026-12-12T15:50:50+03:00",
        "received_at": null,
        "paid_at": null,
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>409 · إرسال مكرر (لا خصم مرتين)</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "لا يمكن تغيير حالة الطلب من \"تم الإرسال\" إلى \"تم الإرسال\".",
    "errors": [],
    "code": "INVALID_STATUS_TRANSITION"
}
```

</div>
</details>

<details>
<summary><b>409 · لا يمكن القفز إلى مستلمة</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "لا يمكن تغيير حالة الطلب من \"قيد التحضير\" إلى \"مستلمة\".",
    "errors": [],
    "code": "INVALID_STATUS_TRANSITION"
}
```

</div>
</details>

<details>
<summary><b>409 · المخزون نقص منذ إنشاء الطلب</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "الكمية المتوفرة غير كافية لبعض الكتب.",
    "errors": {
        "order_items.3": [
            "الكمية المتوفرة من «Sapiens» هي 1 فقط، والمطلوب 2."
        ]
    },
    "code": "INSUFFICIENT_STOCK"
}
```

</div>
</details>

<a id="ep-245fdd05"></a>
### كل الطلبات — List orders

<div dir="ltr">

```http
GET /api/v1/admin/orders
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

كل طلبات الاستعارة مع بيانات المستعير، الأحدث أولاً.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `search` | string | رقم الطلب أو اسم المستعير أو هاتفه |
| `status` | preparing \| sent \| received | حسب حالة الطلب |
| `payment_status` | unpaid \| paid | حسب حالة الدفع |
| `from / to` | date Y-m-d | تاريخ إنشاء الطلب (شامل) |
| `per_page` | 1–50 | عدد العناصر |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |


<details>
<summary><b>200 · كل الطلبات</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 2,
            "order_number": "ORD-20261212-N9LHMQ",
            "status": {
                "value": "preparing",
                "label": "قيد التحضير"
            },
            "payment_status": {
                "value": "unpaid",
                "label": "غير مدفوع"
            },
            "payment": {
                "method": {
                    "value": "bank_transfer",
                    "label": "حوالة بنكية"
                },
                "reference": "TRX-55120"
            },
            "delivery": {
                "address": "Baramkeh",
                "city": "Damascus",
                "latitude": null,
                "longitude": null
            },
            "notes": null,
            "total_amount": 7000,
            "items_count": 1,
            "borrower": {
                "id": 3,
                "name": "سامي الأحمد",
                "phone": "+963933333333",
                "role": {
                    "value": "borrower",
                    "label": "مستعير"
                },
                "locale": "ar",
                "address": null,
                "city": null,
                "phone_verified": false,
                "created_at": "2026-12-12T15:50:49+03:00"
            },
            "sent_at": null,
            "received_at": null,
            "paid_at": null,
            "created_at": "2026-12-12T15:50:50+03:00",
            "updated_at": "2026-12-12T15:50:50+03:00"
        },
        {
            "id": 1,
            "order_number": "ORD-20261212-FTSD5X",
            "status": {
                "value": "received",
                "label": "مستلمة"
            },
            "payment_status": {
                "value": "unpaid",
                "label": "غير مدفوع"
            },
            "payment": {
                "method": {
                    "value": "cash_on_delivery",
                    "label": "الدفع عند الاستلام"
                },
                "reference": null
            },
            "delivery": {
                "address": "المزة، شارع 10، بناء 4",
                "city": "دمشق",
                "latitude": 33.5138,
                "longitude": 36.2765
            },
            "notes": "الرجاء الاتصال قبل الوصول",
            "total_amount": 13200,
            "items_count": 2,
            "borrower": {
                "id": 2,
                "name": "Demo Borrower",
                "phone": "+963911111111",
                "role": {
                    "value": "borrower",
                    "label": "مستعير"
                },
                "locale": "ar",
                "address": "المزة، شارع 10",
                "city": "دمشق",
                "phone_verified": false,
                "created_at": "2026-12-12T15:50:48+03:00"
            },
            "sent_at": "2026-12-12T15:50:50+03:00",
            "received_at": "2026-12-12T15:50:50+03:00",
            "paid_at": null,
            "created_at": "2026-12-12T15:50:50+03:00",
            "updated_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 2,
        "from": 1,
        "to": 2
    }
}
```

</div>
</details>

<details>
<summary><b>200 · قيد التحضير وغير مدفوعة</b></summary>

<div dir="ltr">

`/api/v1/admin/orders?status=preparing&payment_status=unpaid`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": [
        {
            "id": 2,
            "order_number": "ORD-20261212-N9LHMQ",
            "status": {
                "value": "preparing",
                "label": "قيد التحضير"
            },
            "payment_status": {
                "value": "unpaid",
                "label": "غير مدفوع"
            },
            "payment": {
                "method": {
                    "value": "bank_transfer",
                    "label": "حوالة بنكية"
                },
                "reference": "TRX-55120"
            },
            "delivery": {
                "address": "Baramkeh",
                "city": "Damascus",
                "latitude": null,
                "longitude": null
            },
            "notes": null,
            "total_amount": 7000,
            "items_count": 1,
            "borrower": {
                "id": 3,
                "name": "سامي الأحمد",
                "phone": "+963933333333",
                "role": {
                    "value": "borrower",
                    "label": "مستعير"
                },
                "locale": "ar",
                "address": null,
                "city": null,
                "phone_verified": false,
                "created_at": "2026-12-12T15:50:49+03:00"
            },
            "sent_at": null,
            "received_at": null,
            "paid_at": null,
            "created_at": "2026-12-12T15:50:50+03:00",
            "updated_at": "2026-12-12T15:50:50+03:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 1,
        "from": 1,
        "to": 1
    }
}
```

</div>
</details>

<details>
<summary><b>403 · مستعير</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "ليس لديك صلاحية لتنفيذ هذه العملية.",
    "errors": [],
    "code": "FORBIDDEN"
}
```

</div>
</details>

<a id="ep-bd49325d"></a>
### تفاصيل طلب مع بيانات المستعير — Show order

<div dir="ltr">

```http
GET /api/v1/admin/orders/{{order_id}}
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

تفاصيل كاملة: الكتب، الموقع، الدفع، **ومعلومات المستعير** (`borrower`).

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "id": 1,
        "order_number": "ORD-20261212-FTSD5X",
        "status": {
            "value": "received",
            "label": "مستلمة"
        },
        "payment_status": {
            "value": "unpaid",
            "label": "غير مدفوع"
        },
        "payment": {
            "method": {
                "value": "cash_on_delivery",
                "label": "الدفع عند الاستلام"
            },
            "reference": null
        },
        "delivery": {
            "address": "المزة، شارع 10، بناء 4",
            "city": "دمشق",
            "latitude": 33.5138,
            "longitude": 36.2765
        },
        "notes": "الرجاء الاتصال قبل الوصول",
        "total_amount": 13200,
        "items_count": 2,
        "items": [
            {
                "id": 1,
                "book": {
                    "id": 5,
                    "title": "Clean Code",
                    "author": "Robert C. Martin",
                    "description": "Clean Code — Robert C. Martin",
                    "available_quantity": 4,
                    "is_available": true,
                    "price": 4500,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 2,
                "unit_price": 4500,
                "subtotal": 9000,
                "return_date": "2026-12-19",
                "days_remaining": 7,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            },
            {
                "id": 2,
                "book": {
                    "id": 6,
                    "title": "The Pragmatic Programmer",
                    "author": "Andrew Hunt",
                    "description": "The Pragmatic Programmer — Andrew Hunt",
                    "available_quantity": 1,
                    "is_available": true,
                    "price": 4200,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 1,
                "unit_price": 4200,
                "subtotal": 4200,
                "return_date": "2026-12-14",
                "days_remaining": 2,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            }
        ],
        "borrower": {
            "id": 2,
            "name": "Demo Borrower",
            "phone": "+963911111111",
            "role": {
                "value": "borrower",
                "label": "مستعير"
            },
            "locale": "ar",
            "address": "المزة، شارع 10",
            "city": "دمشق",
            "phone_verified": false,
            "created_at": "2026-12-12T15:50:48+03:00"
        },
        "sent_at": "2026-12-12T15:50:50+03:00",
        "received_at": "2026-12-12T15:50:50+03:00",
        "paid_at": null,
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<a id="ep-e8921ed9"></a>
### تغيير حالة الدفع — Update payment status

<div dir="ltr">

```http
PATCH /api/v1/admin/orders/{{order_id}}/payment-status
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

تغيير حالة الدفع (مستقلة عن حالة الطلب)، في الاتجاهين لتصحيح الأخطاء. `paid_at` يُسجَّل عند الدفع ويُفرَّغ عند الإلغاء.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### الحقول
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `payment_status` | unpaid \| paid, مطلوب | الحالة الجديدة |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التغيير |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 409 | الحالة نفسها مسبقاً (`PAYMENT_STATUS_UNCHANGED`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- إدارة حالة الدفع فقط؛ لا توجد بوابة دفع إلكتروني.


**مثال على الطلب (Request Body):**

<div dir="ltr">

```json
{
    "payment_status": "paid"
}
```

</div>

<details>
<summary><b>200 · مدفوع</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تحديث حالة الدفع بنجاح.",
    "data": {
        "id": 1,
        "order_number": "ORD-20261212-FTSD5X",
        "status": {
            "value": "received",
            "label": "مستلمة"
        },
        "payment_status": {
            "value": "paid",
            "label": "مدفوع"
        },
        "payment": {
            "method": {
                "value": "cash_on_delivery",
                "label": "الدفع عند الاستلام"
            },
            "reference": null
        },
        "delivery": {
            "address": "المزة، شارع 10، بناء 4",
            "city": "دمشق",
            "latitude": 33.5138,
            "longitude": 36.2765
        },
        "notes": "الرجاء الاتصال قبل الوصول",
        "total_amount": 13200,
        "items_count": 2,
        "items": [
            {
                "id": 1,
                "book": {
                    "id": 5,
                    "title": "Clean Code",
                    "author": "Robert C. Martin",
                    "description": "Clean Code — Robert C. Martin",
                    "available_quantity": 4,
                    "is_available": true,
                    "price": 4500,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 2,
                "unit_price": 4500,
                "subtotal": 9000,
                "return_date": "2026-12-19",
                "days_remaining": 7,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            },
            {
                "id": 2,
                "book": {
                    "id": 6,
                    "title": "The Pragmatic Programmer",
                    "author": "Andrew Hunt",
                    "description": "The Pragmatic Programmer — Andrew Hunt",
                    "available_quantity": 1,
                    "is_available": true,
                    "price": 4200,
                    "cover_image_url": null,
                    "category": {
                        "id": 2,
                        "name": "علوم الحاسوب",
                        "name_ar": "علوم الحاسوب",
                        "name_en": "Computer Science",
                        "description": "Programming and software engineering"
                    },
                    "created_at": "2026-12-12T15:50:48+03:00",
                    "updated_at": "2026-12-12T15:50:50+03:00"
                },
                "quantity": 1,
                "unit_price": 4200,
                "subtotal": 4200,
                "return_date": "2026-12-14",
                "days_remaining": 2,
                "is_overdue": false,
                "is_returned": false,
                "returned_at": null
            }
        ],
        "borrower": {
            "id": 2,
            "name": "Demo Borrower",
            "phone": "+963911111111",
            "role": {
                "value": "borrower",
                "label": "مستعير"
            },
            "locale": "ar",
            "address": "المزة، شارع 10",
            "city": "دمشق",
            "phone_verified": false,
            "created_at": "2026-12-12T15:50:48+03:00"
        },
        "sent_at": "2026-12-12T15:50:50+03:00",
        "received_at": "2026-12-12T15:50:50+03:00",
        "paid_at": "2026-12-12T15:50:50+03:00",
        "created_at": "2026-12-12T15:50:50+03:00",
        "updated_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>409 · الحالة نفسها</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "حالة الدفع هي \"مدفوع\" مسبقاً.",
    "errors": [],
    "code": "PAYMENT_STATUS_UNCHANGED"
}
```

</div>
</details>

<a id="ep-509ebda8"></a>
### تسجيل إرجاع كتاب — Return order item

<div dir="ltr">

```http
PATCH /api/v1/admin/order-items/{{order_item_id}}/return
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

تسجيل أن المستعير أعاد **كتاباً واحداً** من الطلب: تُعاد نسخه للمخزون وتتوقف تذكيرات إرجاعه.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | تم التسجيل |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 404 | العنصر غير موجود (`NOT_FOUND`) |
| 409 | `ITEM_ALREADY_RETURNED` (مسجّل مسبقاً) أو `ITEM_NOT_BORROWED` (الطلب لم يُرسل بعد) |

#### ملاحظات
- `order_item_id` هو `items[].id` من تفاصيل الطلب.\n- اقتراح إضافي معتمد (ليس من متطلبات ملف المشروع الأصلية).


<details>
<summary><b>200 · تم الإرجاع</b></summary>

<div dir="ltr">

```json
{
    "success": true,
    "message": "تم تسجيل إرجاع الكتاب وإعادته إلى المخزون.",
    "data": {
        "id": 1,
        "book": {
            "id": 5,
            "title": "Clean Code",
            "author": "Robert C. Martin",
            "description": "Clean Code — Robert C. Martin",
            "available_quantity": 6,
            "is_available": true,
            "price": 4500,
            "cover_image_url": null,
            "created_at": "2026-12-12T15:50:48+03:00",
            "updated_at": "2026-12-12T15:50:50+03:00"
        },
        "quantity": 2,
        "unit_price": 4500,
        "subtotal": 9000,
        "return_date": "2026-12-19",
        "days_remaining": null,
        "is_overdue": false,
        "is_returned": true,
        "returned_at": "2026-12-12T15:50:50+03:00"
    }
}
```

</div>
</details>

<details>
<summary><b>409 · مُرجع مسبقاً</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "تم تسجيل إرجاع هذا الكتاب مسبقاً.",
    "errors": [],
    "code": "ITEM_ALREADY_RETURNED"
}
```

</div>
</details>

---

## 11 · التقارير (Admin Reports)

خاص بصاحب المكتبة. كل التقارير تقبل `from` و`to`.

- **النسخ المطلوبة** (`requested_copies`): من الطلبات التي **أُنشئت** في الفترة، بأي حالة.
- **النسخ المستعارة** (`borrowed_copies`): من الطلبات التي **أُرسلت** في الفترة (خرجت فعلاً من المخزون).

<a id="ep-20b4445d"></a>
### ملخص عام — Summary

<div dir="ltr">

```http
GET /api/v1/admin/reports/summary?from=2026-11-13&to=2026-12-12
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

لوحة أرقام للفترة: عدد الطلبات وتوزيعها حسب الحالة، النسخ المطلوبة والمستعارة، الدفع، ولقطة لحظية (`current`) للنسخ المعارة الآن والكتب المتأخرة.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `from` | date Y-m-d, اختياري | بداية الفترة (افتراضياً آخر 30 يوماً) |
| `to` | date Y-m-d, اختياري, ≥ from | نهاية الفترة (شاملة) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- **النسخ المطلوبة** (`requested_copies`): من الطلبات التي **أُنشئت** في الفترة، بأي حالة.
- **النسخ المستعارة** (`borrowed_copies`): من الطلبات التي **أُرسلت** في الفترة (خرجت فعلاً من المخزون).


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

`/api/v1/admin/reports/summary?from=2026-11-13&to=2026-12-12`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "period": {
            "from": "2026-11-13",
            "to": "2026-12-12"
        },
        "orders": {
            "total": 2,
            "by_status": {
                "preparing": 1,
                "sent": 0,
                "received": 1
            }
        },
        "books": {
            "requested_copies": 5,
            "borrowed_copies": 3,
            "borrowed_titles": 2
        },
        "payments": {
            "unpaid": {
                "count": 1,
                "amount": 7000
            },
            "paid": {
                "count": 1,
                "amount": 13200
            }
        },
        "current": {
            "borrowed_copies": 1,
            "overdue_items": 0
        }
    }
}
```

</div>
</details>

<a id="ep-69235934"></a>
### تقرير الكتب المستعارة — Borrowed books

<div dir="ltr">

```http
GET /api/v1/admin/reports/borrowed-books?from=2026-11-13&to=2026-12-12&group_by=day
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

عدد النسخ المستعارة (المرسلة) لكل يوم أو شهر. الفترات الخالية تظهر بأصفار لتُرسم مباشرة كمخطط.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `from` | date Y-m-d, اختياري | بداية الفترة (افتراضياً آخر 30 يوماً) |
| `to` | date Y-m-d, اختياري, ≥ from | نهاية الفترة (شاملة) |
| `group_by` | day \| month | التجميع (افتراضياً day) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- **النسخ المطلوبة** (`requested_copies`): من الطلبات التي **أُنشئت** في الفترة، بأي حالة.
- **النسخ المستعارة** (`borrowed_copies`): من الطلبات التي **أُرسلت** في الفترة (خرجت فعلاً من المخزون).


<details>
<summary><b>200 · يومي (آخر 7 أيام)</b></summary>

<div dir="ltr">

`/api/v1/admin/reports/borrowed-books?from=2026-12-06&to=2026-12-12&group_by=day`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "period": {
            "from": "2026-12-06",
            "to": "2026-12-12"
        },
        "group_by": "day",
        "series": [
            {
                "period": "2026-12-06",
                "orders_count": 0,
                "copies": 0
            },
            {
                "period": "2026-12-07",
                "orders_count": 0,
                "copies": 0
            },
            "… (5 more)"
        ]
    }
}
```

</div>
</details>

<a id="ep-bb02d23e"></a>
### تقرير الطلبات — Orders

<div dir="ltr">

```http
GET /api/v1/admin/reports/orders?from=2026-11-13&to=2026-12-12&group_by=month
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

عدد الطلبات المُنشأة والنسخ المطلوبة لكل يوم أو شهر.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `from` | date Y-m-d, اختياري | بداية الفترة (افتراضياً آخر 30 يوماً) |
| `to` | date Y-m-d, اختياري, ≥ from | نهاية الفترة (شاملة) |
| `group_by` | day \| month | التجميع |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |

#### ملاحظات
- **النسخ المطلوبة** (`requested_copies`): من الطلبات التي **أُنشئت** في الفترة، بأي حالة.
- **النسخ المستعارة** (`borrowed_copies`): من الطلبات التي **أُرسلت** في الفترة (خرجت فعلاً من المخزون).


<details>
<summary><b>200 · شهري</b></summary>

<div dir="ltr">

`/api/v1/admin/reports/orders?from=2026-10-01&to=2026-12-12&group_by=month`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "period": {
            "from": "2026-10-01",
            "to": "2026-12-12"
        },
        "group_by": "month",
        "series": [
            {
                "period": "2026-10",
                "orders_count": 0,
                "requested_copies": 0
            },
            {
                "period": "2026-11",
                "orders_count": 0,
                "requested_copies": 0
            },
            "… (1 more)"
        ]
    }
}
```

</div>
</details>

<details>
<summary><b>422 · فترة غير صالحة</b></summary>

<div dir="ltr">

`/api/v1/admin/reports/orders?from=2026-12-31&to=2026-01-01&group_by=week`

```json
{
    "success": false,
    "message": "البيانات المدخلة غير صالحة.",
    "errors": {
        "to": [
            "حقل تاريخ النهاية يجب أن يكون تاريخاً بعد أو يساوي تاريخ البداية."
        ],
        "group_by": [
            "القيمة المختارة لحقل التجميع غير صالحة."
        ]
    },
    "code": "VALIDATION_ERROR"
}
```

</div>
</details>

<a id="ep-22a1f0d2"></a>
### الكتب الأكثر استعارة — Top books

<div dir="ltr">

```http
GET /api/v1/admin/reports/top-books?from=2026-11-13&to=2026-12-12&limit=10
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

ترتيب الكتب حسب عدد النسخ المرسلة في الفترة.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `from` | date Y-m-d, اختياري | بداية الفترة (افتراضياً آخر 30 يوماً) |
| `to` | date Y-m-d, اختياري, ≥ from | نهاية الفترة (شاملة) |
| `limit` | 1–50 | عدد الكتب (افتراضياً 10) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

`/api/v1/admin/reports/top-books?from=2026-11-13&to=2026-12-12&limit=5`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "period": {
            "from": "2026-11-13",
            "to": "2026-12-12"
        },
        "books": [
            {
                "book_id": 5,
                "title": "Clean Code",
                "author": "Robert C. Martin",
                "borrowed_copies": 2,
                "orders_count": 1
            },
            {
                "book_id": 6,
                "title": "The Pragmatic Programmer",
                "author": "Andrew Hunt",
                "borrowed_copies": 1,
                "orders_count": 1
            }
        ]
    }
}
```

</div>
</details>

<a id="ep-b4308154"></a>
### إحصائيات الدفع — Payments

<div dir="ltr">

```http
GET /api/v1/admin/reports/payments?from=2026-11-13&to=2026-12-12
Authorization: Bearer {admin_token}
Accept-Language: ar
```

</div>

عدد ومبالغ الطلبات (المُنشأة في الفترة) حسب حالة الدفع وحسب طريقة الدفع.

**الصلاحية:** صاحب المكتبة (Admin) — Bearer Token

#### معاملات الاستعلام (Query)
| الحقل | النوع / القيود | الوصف |
|---|---|---|
| `from` | date Y-m-d, اختياري | بداية الفترة (افتراضياً آخر 30 يوماً) |
| `to` | date Y-m-d, اختياري, ≥ from | نهاية الفترة (شاملة) |

#### رموز الحالة (HTTP Status)
| الرمز | المعنى |
|---|---|
| 200 | نجاح |
| 401 | لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`) |
| 403 | الدور لا يملك هذه الصلاحية (`FORBIDDEN`) |
| 422 | خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors` |


<details>
<summary><b>200 · نجاح</b></summary>

<div dir="ltr">

`/api/v1/admin/reports/payments?from=2026-11-13&to=2026-12-12`

```json
{
    "success": true,
    "message": "تم تنفيذ العملية بنجاح.",
    "data": {
        "period": {
            "from": "2026-11-13",
            "to": "2026-12-12"
        },
        "by_status": {
            "unpaid": {
                "count": 1,
                "amount": 7000
            },
            "paid": {
                "count": 1,
                "amount": 13200
            }
        },
        "by_method": {
            "cash_on_delivery": {
                "count": 1,
                "amount": 13200
            },
            "bank_transfer": {
                "count": 1,
                "amount": 7000
            },
            "e_wallet": {
                "count": 0,
                "amount": 0
            }
        }
    }
}
```

</div>
</details>

<details>
<summary><b>403 · مستعير</b></summary>

<div dir="ltr">

```json
{
    "success": false,
    "message": "ليس لديك صلاحية لتنفيذ هذه العملية.",
    "errors": [],
    "code": "FORBIDDEN"
}
```

</div>
</details>

</div>
