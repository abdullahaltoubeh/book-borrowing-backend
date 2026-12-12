# مصفوفة تتبّع المتطلبات (Requirements Traceability)

كل متطلب من ملف المشروع (Programming Languages Final Project 2026-2027 — تطبيق استعارة كتب) مع الـ Endpoint الذي يحققه والاختبار الآلي الذي يثبت عمله.

- تشغيل كل الاختبارات: `php artisan test` — **163 اختباراً ناجحاً** (947 تحققاً) على MySQL.
- تشغيل اختبار محدد: `php artisan test --filter=اسم_الاختبار`
- توثيق كل Endpoint مع أمثلة حقيقية: [Postman Collection](postman/book-borrowing-api.postman_collection.json)

الرموز: ✅ منفّذ ومختبر بالكامل في الـ Backend · 🔶 الجزء الخاص بالـ Backend منفّذ، والباقي مسؤولية الواجهات (Flutter / لوحة التحكم)

---

## الطلبات الإجبارية (9 علامات)

| # | المتطلب (من الملف) | العلامة | الحالة | التنفيذ | الاختبارات التي تثبته |
|---|---|:-:|:-:|---|---|
| M1 | السماح للشخص الذي يريد استعارة كتاب بالتسجيل عن طريق رقم الموبايل | 2 | ✅ | `POST /auth/register` — الرقم يُوحَّد إلى `+9639XXXXXXXX` وفريد | `AuthTest::test_borrower_registers_with_mobile_number_and_receives_a_token`<br>`AuthTest::test_the_same_number_cannot_register_twice_in_another_notation`<br>`AuthTest::test_invalid_mobile_numbers_are_rejected_with_an_arabic_message`<br>`AuthTest::test_registration_cannot_create_an_admin` |
| M2 | تسجيل الدخول والخروج من تطبيق الموبايل | 2 | ✅ | `POST /auth/login` · `POST /auth/logout` (Sanctum Tokens) | `AuthTest::test_user_logs_in_with_phone_and_password_in_any_notation`<br>`AuthTest::test_wrong_password_is_rejected_without_revealing_which_field_was_wrong`<br>`AuthTest::test_logout_revokes_only_the_current_token`<br>`AuthTest::test_a_revoked_token_can_no_longer_access_the_api`<br>`AuthTest::test_login_is_rate_limited_per_phone_number` |
| M3 | صاحب المكتبة يضيف كتباً بـ: (a) الاسم (b) التصنيف (c) المؤلف (d) الكمية المتوفرة (e) السعر (f) الوصف | 2 | ✅ | `POST /admin/books` (+ تعديل، حذف، تعديل الكمية، صورة غلاف) | `BookTest::test_admin_adds_a_book_with_every_required_detail` ← يتحقق من الحقول الستة في قاعدة البيانات<br>`BookTest::test_adding_a_book_validates_its_fields`<br>`BookTest::test_admin_updates_a_book`<br>`BookTest::test_admin_sets_the_available_quantity`<br>`BookTest::test_borrower_cannot_manage_books` |
| M4 | الشخص الذي يريد الاستعارة يستعرض الكتب المتوفرة في المكتبة حسب تصنيفها | 3 | ✅ | `GET /categories` · `GET /books?category_id={id}&available_only=1` | `CategoryTest::test_borrower_lists_categories_with_localized_names_and_book_counts`<br>`BookTest::test_borrower_browses_books_by_category`<br>`BookTest::test_books_filter_by_author_and_availability`<br>`BookTest::test_books_are_listed_with_pagination` |

## الطلبات الأساسية (9 علامات)

| # | المتطلب (من الملف) | العلامة | الحالة | التنفيذ | الاختبارات التي تثبته |
|---|---|:-:|:-:|---|---|
| B1 | المستخدم (المستعير **أو صاحب المكتبة**) يبحث عن تصنيف محدد أو كتاب محدد عن طريق اسم الكتاب أو التصنيف | 2 | ✅ | `GET /books?search=` (اسم الكتاب، المؤلف، اسم التصنيف عربي/إنجليزي) · `GET /categories?search=` | `BookTest::test_search_matches_title_author_or_category_name`<br>`BookTest::test_admin_can_search_too`<br>`CategoryTest::test_categories_can_be_searched_in_both_languages` |
| B2 | المستخدم (الطرفان) يختار كتاباً معيناً لرؤية تفاصيله | 2 | ✅ | `GET /books/{id}` | `BookTest::test_book_details_show_available_quantity_and_category`<br>`BookTest::test_unknown_book_returns_not_found_in_the_unified_format` |
| B3 | المستعير يطلب طلبية تتضمن أسماء الكتب **مع تحديد موعد الإرجاع لكل كتاب** | 2 | ✅ | `POST /orders` — جدول `order_items` يحمل `return_date` لكل كتاب | `OrderTest::test_borrower_orders_several_books_each_with_its_own_return_date`<br>`OrderTest::test_each_item_is_validated`<br>`OrderTest::test_prices_and_totals_come_from_the_database_not_the_client`<br>`DatabaseIntegrityTest::test_order_contains_many_books_each_with_its_own_return_date` |
| B4 | المستعير يستعرض الطلبات ويغيّر حالتها (قيد التحضير – تم الإرسال – مستلمة) | 2 | ✅ | `GET /orders` · `GET /orders/{id}` · `PATCH /orders/{id}/confirm-receipt`<br>*(قرار معتمد D1: المستعير يغيّر الحالة بتأكيد الاستلام `sent → received`)* | `OrderTest::test_borrower_lists_only_their_own_orders`<br>`OrderTest::test_borrower_sees_order_details_with_books_and_remaining_days`<br>`OrderLifecycleTest::test_borrower_confirms_receipt_of_their_sent_order`<br>`OrderLifecycleTest::test_borrower_cannot_confirm_receipt_before_the_order_is_sent`<br>`OrderTest::test_borrower_cannot_see_another_users_order` |
| B5 | صاحب المكتبة يستعرض الطلبيات ويغيّر حالتها، ويغيّر حالة الدفع (غير مدفوع – مدفوع) | 1 | ✅ | `GET /admin/orders` · `PATCH /admin/orders/{id}/status` · `PATCH /admin/orders/{id}/payment-status` | `OrderLifecycleTest::test_admin_lists_all_orders_with_borrower_details`<br>`OrderLifecycleTest::test_admin_marks_a_sent_order_as_received`<br>`OrderLifecycleTest::test_an_order_cannot_skip_sent_or_move_backwards`<br>`OrderLifecycleTest::test_admin_changes_payment_status_both_ways`<br>`OrderLifecycleTest::test_admin_filters_orders_by_status_and_payment_status` |
| ملاحظة | **تعديل كميات الكتب المرسلة تلقائياً عند تغيير حالة الطلب إلى «تم الإرسال»** | — | ✅ | `InventoryService::deductForOrder` داخل Transaction مع Row Locking | `OrderLifecycleTest::test_marking_an_order_as_sent_deducts_the_stock_of_every_book`<br>`OrderTest::test_creating_an_order_does_not_deduct_stock`<br>`OrderLifecycleTest::test_sending_the_same_order_twice_deducts_only_once`<br>`OrderLifecycleTest::test_stock_shortage_at_send_time_changes_nothing`<br>`ConcurrentInventoryTest::test_simultaneous_requests_to_send_the_same_order_deduct_stock_once`<br>`ConcurrentInventoryTest::test_simultaneous_orders_never_oversell_the_last_copies` |

## الطلبات الإضافية (9 علامات — يكفي 6 للعلامة التامة)

| # | المتطلب (من الملف) | العلامة | الحالة | التنفيذ | الاختبارات التي تثبته |
|---|---|:-:|:-:|---|---|
| E1 | نظام إشعارات: إشعار للمستعير **بالمدة المتبقية لإرجاع الكتاب**، وإشعار لصاحب المكتبة **بطلب استعارة جديد** | 3 | ✅ | Database Notifications · `GET /notifications` · أمر يومي `library:send-return-reminders` (09:00) | `NotificationTest::test_every_owner_account_is_notified_of_a_new_order`<br>`NotificationTest::test_owner_reads_the_new_order_notification_in_the_requested_language`<br>`ReturnReminderTest::test_the_right_reminder_is_sent_for_the_remaining_time`<br>`ReturnReminderTest::test_borrower_reads_the_remaining_days_in_their_language`<br>`ReturnReminderTest::test_running_the_job_again_does_not_repeat_a_reminder`<br>`ReturnReminderTest::test_each_book_of_an_order_is_reminded_by_its_own_return_date`<br>`ReturnReminderTest::test_the_reminder_command_is_scheduled_daily` |
| E2 | المستعير يضيف كتاباً إلى قائمة المفضلة | 1 | ✅ | `POST/DELETE /favorites/{book}` · `GET /favorites` · `is_favorite` في الكتالوج | `FavoriteTest::test_borrower_adds_a_book_to_favorites`<br>`FavoriteTest::test_adding_the_same_book_twice_keeps_a_single_favorite`<br>`FavoriteTest::test_borrower_lists_only_their_favorites_newest_first`<br>`FavoriteTest::test_catalog_marks_the_borrowers_favorites` |
| E3 | تغيير عربي/إنجليزي لتطبيق الموبايل أو لوحة التحكم (النصوص واتجاه الصفحات RTL/LTR) | 3 | 🔶 | **Backend:** كل الرسائل وأخطاء التحقق وأسماء الحقول وتسميات الحالات ونصوص الإشعارات بلغتين حسب `Accept-Language`.<br>**الواجهات:** تبديل اتجاه الصفحات ونصوص الواجهة | `LocalizationTest::test_client_chooses_the_response_language`<br>`LocalizationTest::test_validation_messages_and_field_names_are_translated`<br>`LocalizationTest::test_status_labels_follow_the_language_while_values_stay_stable`<br>`NotificationTest::test_status_label_in_the_notification_follows_the_reader_language`<br>`TranslationParityTest` (كل نص موجود باللغتين) |
| E4 | عرض تقريرين على الأقل توضح عدد الكتب المستعارة والطلبيات خلال فترة زمنية محددة | 2 | ✅ | 5 تقارير: `GET /admin/reports/{summary, borrowed-books, orders, top-books, payments}?from=&to=` | `ReportTest::test_borrowed_books_report_counts_copies_by_send_date_with_gaps_filled`<br>`ReportTest::test_orders_report_counts_orders_by_creation_date`<br>`ReportTest::test_summary_distinguishes_requested_from_borrowed_copies`<br>`ReportTest::test_borrowed_books_report_groups_by_month`<br>`ReportTest::test_report_parameters_are_validated` |

## متطلبات مذكورة في وصف المشروع وملاحظاته

| المتطلب | الحالة | التنفيذ | الاختبارات |
|---|:-:|---|---|
| استعراض أرشيف الكتب المستعارة سابقاً | ✅ | `GET /orders?archived=1` | `OrderTest::test_borrower_views_current_orders_and_the_archive_separately` |
| إعداد الملف الشخصي | ✅ | `GET/PUT /profile` · `PUT /profile/password` | `ProfileTest` (6 اختبارات) |
| إدارة المخزون | ✅ | خصم تلقائي + `PATCH /admin/books/{id}/stock` + تسجيل الإرجاع | `BookTest::test_admin_sets_the_available_quantity`<br>`OrderLifecycleTest::test_returning_a_book_restores_its_stock_once` |
| إدراج المعلومات اللازمة (الموقع ومعلومات الدفع) لإتمام الطلب | ✅ | `delivery_address`, `delivery_city`, `latitude/longitude`, `payment_method`, `payment_reference` | `OrderTest::test_order_requires_items_location_and_payment_method`<br>`OrderTest::test_electronic_payment_requires_a_reference` |
| تحقيق ربط المشروع بنسبة 75% | 🔶 | الـ Backend جاهز للربط بالكامل مع توثيق Postman؛ الربط نفسه يتم في Flutter ولوحة التحكم | — |

---

## متطلبات الجودة (من وثيقة المهمة التقنية)

| المتطلب | كيف تحقق | الدليل |
|---|---|---|
| صلاحيات حقيقية على مستوى الخادم | Middleware للدور + Policy للملكية؛ الدور يُفحص قبل أي استعلام | `RouteSecurityTest` (يدقق **كل** المسارات تلقائياً) · `OrderPolicyTest::test_permission_matrix` |
| المستعير لا يصل لطلبات غيره | استعلامات مقيدة بالمستخدم؛ طلب الغير يعيد 404 (لا يكشف وجوده) | `OrderTest::test_borrower_cannot_see_another_users_order` · `NotificationTest::test_user_cannot_read_or_mark_another_users_notification` |
| عدم الثقة ببيانات العميل الحساسة | الأسعار والإجمالي والحالات من الخادم؛ Mass Assignment محمي | `OrderTest::test_prices_and_totals_come_from_the_database_not_the_client` · `DatabaseIntegrityTest::test_role_cannot_be_mass_assigned` |
| Transactions وRow Locking للمخزون | `DB::transaction` + `lockForUpdate` بترتيب ثابت | `ConcurrentInventoryTest` — فشل عند إزالة الأقفال مؤقتاً، ونجح بإعادتها |
| مخزون لا يصبح سالباً | فحص بعد القفل + عمود `UNSIGNED` | `DatabaseIntegrityTest::test_book_quantity_can_never_become_negative` |
| عدم تكرار الإشعارات | قيد فريد + `INSERT IGNORE` قبل الإرسال | `ReturnReminderTest::test_one_book_gets_each_reminder_once_over_its_lifetime` |
| استعلامات فعّالة | Eager Loading؛ `preventLazyLoading` مفعّل خارج الإنتاج؛ التقارير بتجميع SQL | كل الاختبارات تعمل مع منع الـ Lazy Loading |
| Rate Limiting | 5 محاولات/دقيقة للدخول والتسجيل، 60/دقيقة عامة | `AuthTest::test_login_is_rate_limited_per_phone_number` |
| استجابات موحّدة ورموز HTTP صحيحة | `ApiResponse` + `ApiExceptionRenderer` + أكواد أخطاء ثابتة | `AuthTest::test_protected_endpoints_require_a_token` (يطابق JSON حرفياً) |
| قاعدة بيانات مترابطة بقيود | مفاتيح أجنبية، قيود فريدة، فهارس، حذف ناعم | `DatabaseIntegrityTest` (12 اختباراً) · [ERD](ERD.md) |

---

## إضافات معتمدة خارج ملف المشروع (اقتراحات وافق عليها صاحب المشروع)

| الإضافة | القرار |
|---|---|
| تسجيل إرجاع كتاب وإعادة نسخه للمخزون | D3 |
| حدود الطلب (10 كتب، 3 نسخ، 30 يوماً) وطرق الدفع الثلاث | D10 |
| تقارير إضافية: الأكثر استعارة، الدفع، الملخص | توسعة لـ E4 |
| صور أغلفة الكتب، بحث وتصفية الطلبات في لوحة التحكم | تحسينات |

## سلوكيات افتراضية بانتظار التأكيد
- تذكير التأخير يُرسل **مرة واحدة** لكل كتاب (وليس يومياً).
- لا يصل المستعير إشعار عندما يؤكد الاستلام بنفسه.
