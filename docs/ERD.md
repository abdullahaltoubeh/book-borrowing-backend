# مخطط قاعدة البيانات (ERD)

قاعدة MySQL مطبّعة (Normalized). المخطط يُعرض مباشرة في GitHub وفي معاينة Markdown في VS Code.

```mermaid
erDiagram
    users ||--o{ orders : "places"
    users ||--o{ favorites : "has"
    users ||--o{ notifications : "receives (morph)"
    users ||--o{ personal_access_tokens : "owns (morph)"
    categories ||--o{ books : "contains"
    books ||--o{ order_items : "appears in"
    books ||--o{ favorites : "favorited in"
    orders ||--|{ order_items : "contains (1..n)"
    order_items ||--o{ return_reminders : "max 1 per type"

    users {
        bigint id PK
        varchar name
        varchar phone UK "normalized +9639XXXXXXXX"
        timestamp phone_verified_at "nullable, future OTP"
        varchar password "hashed"
        enum role "admin | borrower"
        char locale "ar | en"
        varchar address "nullable"
        varchar city "nullable"
        timestamps created_updated
    }

    categories {
        bigint id PK
        varchar name_ar UK
        varchar name_en UK
        text description "nullable"
        timestamps created_updated
    }

    books {
        bigint id PK
        bigint category_id FK "RESTRICT"
        varchar title "indexed"
        varchar author "indexed"
        text description "nullable"
        int_unsigned quantity "available copies, never negative"
        decimal price "10,2"
        varchar cover_image "nullable"
        timestamps created_updated
        timestamp deleted_at "soft delete"
    }

    orders {
        bigint id PK
        varchar order_number UK "ORD-YYYYMMDD-XXXXXX"
        bigint user_id FK "RESTRICT"
        enum status "preparing | sent | received"
        enum payment_status "unpaid | paid"
        varchar delivery_address
        varchar delivery_city
        decimal latitude "nullable"
        decimal longitude "nullable"
        enum payment_method "cash_on_delivery | bank_transfer | e_wallet"
        varchar payment_reference "nullable"
        varchar notes "nullable"
        decimal total_amount "computed by server"
        timestamp stock_deducted_at "idempotency guard"
        timestamp sent_at
        timestamp received_at
        timestamp paid_at
        timestamps created_updated
    }

    order_items {
        bigint id PK
        bigint order_id FK "CASCADE"
        bigint book_id FK "RESTRICT"
        smallint quantity
        decimal unit_price "price snapshot"
        date return_date "per book"
        timestamp returned_at "nullable"
        timestamps created_updated
    }

    favorites {
        bigint id PK
        bigint user_id FK "CASCADE"
        bigint book_id FK "CASCADE"
        timestamps created_updated
    }

    return_reminders {
        bigint id PK
        bigint order_item_id FK "CASCADE"
        enum type "due_soon | due_today | overdue"
        timestamp sent_at
    }

    notifications {
        uuid id PK
        varchar type "kind, e.g. new_order"
        morphs notifiable "user"
        text data "kind + params (JSON)"
        timestamp read_at "nullable"
        timestamps created_updated
    }

    personal_access_tokens {
        bigint id PK
        morphs tokenable "user"
        varchar token UK "SHA-256"
        timestamp last_used_at
        timestamp expires_at
    }
```

## الجداول

| الجدول | يمثّل | ملاحظات |
|---|---|---|
| `users` | المستعيرون وصاحب المكتبة | الدور في عمود `role`؛ الهاتف فريد بصيغة موحّدة |
| `categories` | تصنيفات الكتب | اسم بالعربية وآخر بالإنجليزية، كلاهما فريد |
| `books` | الكتب | `quantity` = النسخ المتوفرة الآن على الرف |
| `orders` | طلب الاستعارة | الموقع ومعلومات الدفع والحالتان |
| `order_items` | كتاب داخل طلب | **الكمية وموعد الإرجاع والسعر لكل كتاب** |
| `favorites` | المفضلة | جدول وسيط بين المستخدم والكتاب |
| `return_reminders` | سجل التذكيرات المرسلة | يمنع تكرار التذكير |
| `notifications` | الإشعارات داخل التطبيق | جدول Laravel القياسي |
| `personal_access_tokens` | Tokens الدخول | جدول Sanctum |

جداول النظام الأخرى: `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `migrations`.

## العلاقات

| العلاقة | النوع | في الكود |
|---|---|---|
| مستخدم ← طلبات | One-to-Many | `User::orders()` / `Order::user()` |
| طلب ← عناصر | One-to-Many (1..n) | `Order::items()` / `OrderItem::order()` |
| كتاب ← عناصر طلبات | One-to-Many | `Book::orderItems()` / `OrderItem::book()` (يشمل المحذوف) |
| تصنيف ← كتب | One-to-Many | `Category::books()` / `Book::category()` |
| مستخدم ↔ كتب (المفضلة) | Many-to-Many | `User::favoriteBooks()` / `Book::favoritedBy()` |
| عنصر طلب ← تذكيرات | One-to-Many (≤ 3) | `OrderItem::reminders()` |
| مستخدم ← إشعارات / Tokens | Polymorphic | `Notifiable` / `HasApiTokens` |

**لماذا `order_items` جدول مستقل بـ Model وليس Pivot بسيطاً؟** لأن العلاقة بين الطلب والكتاب تحمل بيانات خاصة بكل كتاب (الكمية، موعد الإرجاع، السعر وقت الطلب، تاريخ الإرجاع)، ولها تذكيرات مرتبطة بها. بهذا يتحقق شرط «موعد إرجاع لكل كتاب».

## القيود وسياسات الحذف

| القيد | الغرض |
|---|---|
| `users.phone` UNIQUE | لا يُسجَّل الرقم مرتين |
| `categories.name_ar` / `name_en` UNIQUE | لا تكرار للتصنيفات |
| `orders.order_number` UNIQUE | رقم طلب فريد |
| `order_items (order_id, book_id)` UNIQUE | الكتاب لا يتكرر في الطلب نفسه (تُستخدم الكمية) |
| `favorites (user_id, book_id)` UNIQUE | الكتاب لا يتكرر في مفضلة المستخدم |
| `return_reminders (order_item_id, type)` UNIQUE | كل نوع تذكير مرة واحدة لكل كتاب |
| `books.quantity` UNSIGNED | المخزون لا يصبح سالباً على مستوى قاعدة البيانات |
| `books.category_id` RESTRICT | لا يُحذف تصنيف فيه كتب |
| `order_items.book_id` RESTRICT + حذف ناعم للكتب | سجل الطلبات لا ينكسر عند حذف كتاب |
| `orders.user_id` RESTRICT | لا يُحذف مستخدم له طلبات |
| `order_items.order_id` CASCADE | حذف الطلب يحذف عناصره |

## الفهارس (Indexes)

| الفهرس | يخدم |
|---|---|
| `books.title`, `books.author` | البحث والترتيب |
| `orders (user_id, created_at)` | «طلباتي» مرتبة بالأحدث |
| `orders (status, created_at)` | تصفية الطلبات حسب الحالة في لوحة التحكم |
| `orders.payment_status` | التصفية حسب الدفع |
| `orders.created_at`, `orders.sent_at` | التقارير حسب الفترة |
| `order_items.return_date` | مهمة التذكيرات اليومية |
| `users.role` | جلب حسابات صاحب المكتبة للإشعارات |
