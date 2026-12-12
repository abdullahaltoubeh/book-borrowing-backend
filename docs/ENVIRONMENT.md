# متغيرات البيئة (Environment Variables)

تُضبط في ملف `.env` في جذر المشروع (انسخه من `.env.example`). بعد أي تعديل في بيئة الإنتاج نفّذ `php artisan config:cache`.

الرمز ✅ = يجب ضبطه، 🔧 = قيمته الافتراضية مناسبة غالباً.

## التطبيق

| المتغير | مثال / الافتراضي | | الوصف |
|---|---|---|---|
| `APP_NAME` | `"Book Borrowing"` | 🔧 | اسم التطبيق |
| `APP_ENV` | `local` | ✅ | `local` للتطوير، `production` للنشر |
| `APP_KEY` | يُولَّد | ✅ | مفتاح التشفير؛ يُولَّد بـ `php artisan key:generate` ولا يُشارك أبداً |
| `APP_DEBUG` | `true` | ✅ | **`false` في الإنتاج**؛ عند `true` تُعرض تفاصيل الأخطاء الداخلية في استجابات الـ API |
| `APP_URL` | `http://localhost:8000` | ✅ | العنوان الأساسي؛ يُستخدم في روابط صور الأغلفة (`cover_image_url`) |
| `APP_TIMEZONE` | `Asia/Damascus` | 🔧 | المنطقة الزمنية لكل التواريخ، وتحديد «اليوم» في مواعيد الإرجاع والتذكيرات |
| `APP_LOCALE` | `ar` | 🔧 | لغة الاستجابات عندما لا يرسل العميل `Accept-Language` |
| `APP_FALLBACK_LOCALE` | `en` | 🔧 | اللغة البديلة لنص غير مترجم |

## قاعدة البيانات

| المتغير | مثال | | الوصف |
|---|---|---|---|
| `DB_CONNECTION` | `mysql` | ✅ | **يجب أن يكون MySQL** (أقفال الصفوف لحماية المخزون) |
| `DB_HOST` | `127.0.0.1` | ✅ | |
| `DB_PORT` | `3306` | ✅ | |
| `DB_DATABASE` | `book_borrowing` | ✅ | قاعدة التطوير/الإنتاج |
| `DB_USERNAME` | `root` | ✅ | |
| `DB_PASSWORD` | _(فارغ)_ | ✅ | |

> قاعدة الاختبارات (`book_borrowing_test`) معرّفة في `phpunit.xml` وليس في `.env`.

## المصادقة (Sanctum)

| المتغير | الافتراضي | | الوصف |
|---|---|---|---|
| `SANCTUM_TOKEN_EXPIRATION` | `43200` | 🔧 | عمر الـ Token بالدقائق (43200 = 30 يوماً). فارغ = لا ينتهي |
| `BCRYPT_ROUNDS` | `12` | 🔧 | كلفة تشفير كلمات المرور |

## قواعد المكتبة (`config/library.php`)

| المتغير | الافتراضي | الوصف |
|---|---|---|
| `LIBRARY_MAX_ITEMS_PER_ORDER` | `10` | أقصى عدد كتب مختلفة في الطلب الواحد |
| `LIBRARY_MAX_COPIES_PER_BOOK` | `3` | أقصى عدد نسخ من الكتاب نفسه في الطلب |
| `LIBRARY_MAX_BORROW_DAYS` | `30` | أبعد موعد إرجاع مسموح (بالأيام من اليوم) |
| `LIBRARY_REMINDER_DAYS_BEFORE` | `3` | يُرسل تذكير «اقتراب الموعد» خلال هذا العدد من الأيام قبل موعد الإرجاع |
| `LIBRARY_REMINDER_TIME` | `09:00` | وقت تشغيل مهمة التذكيرات يومياً |
| `LIBRARY_NOTIFICATION_CHANNELS` | `database` | قنوات الإشعارات مفصولة بفواصل. `database` = قائمة الإشعارات داخل التطبيق. لإضافة Push لاحقاً: ثبّت قناة FCM ثم مثلاً `database,fcm` |

## حساب صاحب المكتبة الافتراضي (للـ Seeder)

| المتغير | الافتراضي | | الوصف |
|---|---|---|---|
| `ADMIN_NAME` | `"Library Owner"` | 🔧 | |
| `ADMIN_PHONE` | `0999999999` | ✅ | رقم موبايل سوري بأي صيغة |
| `ADMIN_PASSWORD` | `Admin@12345` | ✅ | **غيّرها في الإنتاج** |

تُستخدم عند `php artisan db:seed` فقط. إعادة تشغيل الـ Seeder تحدّث الحساب نفسه ولا تكرره.

## البنية التحتية

| المتغير | الافتراضي | الوصف |
|---|---|---|
| `QUEUE_CONNECTION` | `sync` | `sync` = الإشعارات تُرسل فوراً. `database` = معالجة خلفية (يتطلب `php artisan queue:work`) |
| `CACHE_STORE` | `database` | يُستخدم لحدود المحاولات (Rate Limiting) وقفل المهام المجدولة |
| `SESSION_DRIVER` | `database` | غير مستخدم فعلياً في الـ API (المصادقة بالـ Tokens) |
| `FILESYSTEM_DISK` | `public` | صور الأغلفة تُحفظ دائماً على القرص `public` (`storage/app/public/covers`) |
| `LOG_LEVEL` | `debug` | `error` أو `warning` في الإنتاج |

المتغيرات الأخرى في `.env.example` (`MAIL_*`, `REDIS_*`, `AWS_*`, ...) من قالب Laravel الافتراضي وغير مستخدمة في هذا المشروع.
