<?php

/**
 * Generates docs/postman/book-borrowing-api.postman_collection.json
 *
 * Every example response in the collection is produced by sending the real
 * request through the application (HTTP kernel) against the TEST database,
 * so the documentation always matches the actual API behaviour.
 *
 * Usage (from the project root):
 *     php docs/postman/generate.php
 *
 * WARNING: rebuilds the database configured below (default: book_borrowing_test)
 * with migrate:fresh --seed. Never point it at a database with real data.
 */

use App\Models\Book;
use App\Models\User;
use App\Services\ReturnReminderService;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;

$overrides = [
    'APP_ENV' => 'local',
    'APP_DEBUG' => 'false',
    'DB_DATABASE' => getenv('POSTMAN_DB_DATABASE') ?: 'book_borrowing_test',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
    'LIBRARY_NOTIFICATION_CHANNELS' => 'database',
];

foreach ($overrides as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $_SERVER[$key] = $value;
}

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

fwrite(STDOUT, 'Rebuilding '.config('database.connections.mysql.database')." ...\n");
Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

$http = $app->make(HttpKernel::class);

/**
 * Sends a request through the application and returns a Postman example.
 *
 * @param  array<string, mixed>|null  $body
 * @param  array<string, scalar>  $query
 * @return array<string, mixed>
 */
$example = function (string $name, string $method, string $path, ?array $body, ?string $token, string $lang = 'ar', array $query = []) use ($app, $http): array {
    $app['auth']->forgetGuards();

    $server = ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT_LANGUAGE' => $lang];
    if ($token !== null) {
        $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
    }

    $uri = '/api/v1'.$path.($query ? '?'.http_build_query($query) : '');
    $request = Request::create($uri, $method, [], [], [], $server, $body !== null ? json_encode($body) : null);
    $response = $http->handle($request);
    $http->terminate($request, $response);

    $decoded = json_decode($response->getContent(), true);
    $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $pretty = preg_replace('/"token": "\d+\|[A-Za-z0-9]+"/', '"token": "12|Xy9pQ2...redacted-example-token"', $pretty);

    return [
        'name' => $name,
        'originalRequest' => [
            'method' => $method,
            'header' => [
                ['key' => 'Accept', 'value' => 'application/json'],
                ['key' => 'Accept-Language', 'value' => $lang],
            ],
            'body' => $body !== null ? ['mode' => 'raw', 'raw' => json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'options' => ['raw' => ['language' => 'json']]] : null,
            'url' => postmanUrl($path, array_map(fn ($k, $v) => ['key' => $k, 'value' => (string) $v], array_keys($query), $query)),
        ],
        'status' => Response::$statusTexts[$response->getStatusCode()] ?? '',
        'code' => $response->getStatusCode(),
        '_postman_previewlanguage' => 'json',
        'header' => [
            ['key' => 'Content-Type', 'value' => 'application/json'],
            ['key' => 'Content-Language', 'value' => $response->headers->get('Content-Language', $lang)],
        ],
        'body' => $pretty,
        '_decoded' => $decoded,
    ];
};

/**
 * @param  list<array{key: string, value: string, description?: string, disabled?: bool}>  $query
 * @return array<string, mixed>
 */
function postmanUrl(string $path, array $query = []): array
{
    $enabled = array_filter($query, fn ($q) => empty($q['disabled']));
    $raw = '{{base_url}}'.$path.($enabled ? '?'.implode('&', array_map(fn ($q) => $q['key'].'='.$q['value'], $enabled)) : '');

    return array_filter([
        'raw' => $raw,
        'host' => ['{{base_url}}'],
        'path' => array_values(array_filter(explode('/', $path), 'strlen')),
        'query' => $query ?: null,
    ], fn ($v) => $v !== null);
}

$folders = [];

/**
 * Registers one documented request.
 *
 * @param  array<string, mixed>|null  $body  JSON body shown in Postman
 * @param  list<array{key: string, value: string, description?: string, disabled?: bool}>  $query
 * @param  list<array<string, mixed>>  $examples
 * @param  array<string, mixed>|null  $formdata  multipart body instead of JSON
 */
function endpoint(string $folder, string $name, string $method, string $path, string $auth, string $description, ?array $body = null, array $query = [], array $examples = [], ?string $test = null, ?array $formdata = null): void
{
    global $folders;

    $request = [
        'method' => $method,
        'header' => [
            ['key' => 'Accept', 'value' => 'application/json'],
            ['key' => 'Accept-Language', 'value' => '{{lang}}', 'description' => 'ar | en'],
        ],
        'url' => postmanUrl($path, $query),
        'description' => $description,
    ];

    $request['auth'] = match ($auth) {
        'none' => ['type' => 'noauth'],
        'admin' => ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{admin_token}}', 'type' => 'string']]],
        default => ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{borrower_token}}', 'type' => 'string']]],
    };

    if ($formdata !== null) {
        $request['body'] = ['mode' => 'formdata', 'formdata' => $formdata];
    } elseif ($body !== null) {
        $request['body'] = ['mode' => 'raw', 'raw' => json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'options' => ['raw' => ['language' => 'json']]];
    }

    $item = [
        'name' => $name,
        'request' => $request,
        'response' => array_map(function (array $e) {
            unset($e['_decoded']);
            if ($e['originalRequest']['body'] === null) {
                unset($e['originalRequest']['body']);
            }

            return $e;
        }, $examples),
    ];

    if ($test !== null) {
        $item['event'] = [['listen' => 'test', 'script' => ['type' => 'text/javascript', 'exec' => explode("\n", $test)]]];
    }

    $folders[$folder][] = $item;
}

/**
 * Markdown description block shared by every endpoint.
 *
 * @param  list<array{string, string, string}>  $fields  [name, type/rule, meaning]
 * @param  list<array{int, string}>  $statuses
 */
function doc(string $summary, string $access, array $fields = [], array $statuses = [], string $notes = '', string $fieldsTitle = 'الحقول'): string
{
    $md = "{$summary}\n\n**الصلاحية:** {$access}\n";

    if ($fields) {
        $md .= "\n### {$fieldsTitle}\n| الحقل | النوع / القيود | الوصف |\n|---|---|---|\n";
        foreach ($fields as [$field, $rule, $meaning]) {
            $md .= "| `{$field}` | {$rule} | {$meaning} |\n";
        }
    }

    if ($statuses) {
        $md .= "\n### رموز الحالة (HTTP Status)\n| الرمز | المعنى |\n|---|---|\n";
        foreach ($statuses as [$code, $meaning]) {
            $md .= "| {$code} | {$meaning} |\n";
        }
    }

    if ($notes !== '') {
        $md .= "\n### ملاحظات\n{$notes}\n";
    }

    return $md;
}

$saveVar = fn (string $var, string $expr) => "const r = pm.response.json();\nif (r.success) { pm.collectionVariables.set('{$var}', {$expr}); }";

$S401 = [401, 'لم يُرسل Token أو انتهت صلاحيته (`UNAUTHENTICATED`)'];
$S403 = [403, 'الدور لا يملك هذه الصلاحية (`FORBIDDEN`)'];
$S404 = [404, 'العنصر غير موجود (`NOT_FOUND`)'];
$S422 = [422, 'خطأ في التحقق من المدخلات (`VALIDATION_ERROR`)، التفاصيل في `errors`'];
$BORROWER = 'مستعير (Borrower) — Bearer Token';
$ADMIN = 'صاحب المكتبة (Admin) — Bearer Token';
$BOTH = 'أي مستخدم مسجّل دخول (مستعير أو صاحب مكتبة) — Bearer Token';

$in7 = today()->addDays(7)->toDateString();
$in2 = today()->addDays(2)->toDateString();
$in14 = today()->addDays(14)->toDateString();

/*
|--------------------------------------------------------------------------
| 01 · Authentication
|--------------------------------------------------------------------------
*/

$registerBody = ['name' => 'سامي الأحمد', 'phone' => '0933333333', 'password' => 'Secret123', 'password_confirmation' => 'Secret123', 'locale' => 'ar', 'device_name' => 'pixel-8'];
$register = $example('201 · تم إنشاء الحساب', 'POST', '/auth/register', $registerBody, null);
$otherBorrowerToken = $register['_decoded']['data']['token'];

endpoint('01 · المصادقة (Authentication)', 'تسجيل حساب مستعير — Register', 'POST', '/auth/register', 'none',
    doc('إنشاء حساب مستعير جديد برقم الموبايل. يعيد Token جاهزاً للاستخدام مباشرة (لا حاجة لتسجيل دخول بعده).',
        'عام (بدون Token). محدود بـ 5 محاولات في الدقيقة لكل رقم وعنوان IP.',
        [
            ['name', 'string, مطلوب, 2–100', 'الاسم'],
            ['phone', 'string, مطلوب, فريد', 'رقم موبايل سوري بأي صيغة: `0933333333` أو `+963933333333` أو `00963933333333`. يُخزَّن بالصيغة الدولية'],
            ['password', 'string, مطلوب, 8+ ويحتوي حرفاً ورقماً', 'كلمة المرور'],
            ['password_confirmation', 'string, مطلوب', 'تأكيد كلمة المرور'],
            ['locale', 'ar \\| en, اختياري', 'لغة المستخدم المفضلة'],
            ['device_name', 'string, اختياري', 'اسم الجهاز (يظهر كاسم للـ Token)'],
        ],
        [[201, 'تم إنشاء الحساب'], $S422, [429, 'تجاوز عدد المحاولات (`TOO_MANY_REQUESTS`)']],
        '- الحساب المُنشأ يكون دائماً **مستعيراً**؛ إرسال `role` يُتجاهل. حساب صاحب المكتبة يُنشأ من الـ Seeder فقط.'),
    $registerBody, [], [
        $register,
        $example('422 · رقم مستخدم مسبقاً أو غير صالح', 'POST', '/auth/register', ['name' => 'X', 'phone' => '+963933333333', 'password' => '123', 'password_confirmation' => '1234'], null),
        $example('422 · Validation (English)', 'POST', '/auth/register', ['phone' => '12345'], null, 'en'),
    ], $saveVar('borrower_token', 'r.data.token'));

$loginBorrower = $example('200 · دخول مستعير', 'POST', '/auth/login', ['phone' => '0911111111', 'password' => 'Password@123', 'device_name' => 'pixel-8'], null);
$borrowerToken = $loginBorrower['_decoded']['data']['token'];

endpoint('01 · المصادقة (Authentication)', 'تسجيل الدخول (مستعير) — Login', 'POST', '/auth/login', 'none',
    doc('تسجيل الدخول برقم الموبايل وكلمة المرور، للمستعير ولصاحب المكتبة على حدٍّ سواء. استخدم `data.user.role.value` لتوجيه المستخدم للواجهة المناسبة.',
        'عام (بدون Token). محدود بـ 5 محاولات في الدقيقة لكل رقم وعنوان IP.',
        [
            ['phone', 'string, مطلوب', 'رقم الموبايل بأي صيغة مقبولة'],
            ['password', 'string, مطلوب', 'كلمة المرور'],
            ['device_name', 'string, اختياري', 'اسم الجهاز'],
        ],
        [[200, 'نجح الدخول'], [401, 'رقم أو كلمة مرور خاطئة (`INVALID_CREDENTIALS`)'], $S422, [429, 'تجاوز عدد المحاولات']],
        "- أرسل الـ Token في كل طلب لاحق: `Authorization: Bearer {token}`.\n- في Postman: هذا الطلب يحفظ الـ Token تلقائياً في المتغير `borrower_token`.\n- حساب تجريبي: `0911111111` / `Password@123`."),
    ['phone' => '0911111111', 'password' => 'Password@123', 'device_name' => 'pixel-8'], [], [
        $loginBorrower,
        $example('401 · بيانات دخول خاطئة', 'POST', '/auth/login', ['phone' => '0911111111', 'password' => 'Wrong1234'], null),
    ], $saveVar('borrower_token', 'r.data.token'));

$loginAdmin = $example('200 · دخول صاحب المكتبة', 'POST', '/auth/login', ['phone' => '0999999999', 'password' => 'Admin@12345', 'device_name' => 'dashboard'], null);
$adminToken = $loginAdmin['_decoded']['data']['token'];

endpoint('01 · المصادقة (Authentication)', 'تسجيل الدخول (صاحب المكتبة) — Login as Admin', 'POST', '/auth/login', 'none',
    doc('نفس endpoint الدخول، بحساب صاحب المكتبة (للوحة التحكم).',
        'عام (بدون Token).', [], [[200, 'نجح الدخول'], [401, 'بيانات خاطئة']],
        "- يحفظ الـ Token تلقائياً في `admin_token`.\n- الحساب الافتراضي من `.env`: `ADMIN_PHONE` / `ADMIN_PASSWORD` (افتراضياً `0999999999` / `Admin@12345`)."),
    ['phone' => '0999999999', 'password' => 'Admin@12345', 'device_name' => 'dashboard'], [], [$loginAdmin],
    $saveVar('admin_token', 'r.data.token'));

$throwaway = User::where('phone', '+963911111111')->first()->createToken('old-phone')->plainTextToken;
endpoint('01 · المصادقة (Authentication)', 'تسجيل الخروج — Logout', 'POST', '/auth/logout', 'borrower',
    doc('يلغي الـ Token المستخدم في هذا الطلب فقط؛ الأجهزة الأخرى تبقى مسجّلة.', $BOTH, [], [[200, 'تم الخروج'], $S401]),
    null, [], [
        $example('200 · تم تسجيل الخروج', 'POST', '/auth/logout', null, $throwaway),
        $example('401 · بدون Token', 'POST', '/auth/logout', null, null),
    ]);

/*
|--------------------------------------------------------------------------
| 02 · Profile
|--------------------------------------------------------------------------
*/

endpoint('02 · الملف الشخصي (Profile)', 'عرض الملف الشخصي — Show profile', 'GET', '/profile', 'borrower',
    doc('بيانات المستخدم الحالي (يُستخدم أيضاً للتحقق من صلاحية الـ Token عند فتح التطبيق).', $BOTH, [], [[200, 'نجاح'], $S401]),
    null, [], [
        $example('200 · بيانات المستخدم', 'GET', '/profile', null, $borrowerToken),
        $example('401 · Token غير صالح', 'GET', '/profile', null, 'invalid-token', 'en'),
    ]);

$profileBody = ['name' => 'Demo Borrower', 'address' => 'المزة، شارع 10', 'city' => 'دمشق', 'locale' => 'ar'];
endpoint('02 · الملف الشخصي (Profile)', 'تعديل الملف الشخصي — Update profile', 'PUT', '/profile', 'borrower',
    doc('تعديل جزئي: أرسل الحقول التي تريد تغييرها فقط.', $BOTH,
        [
            ['name', 'string, 2–100', 'الاسم'],
            ['address', 'string \\| null, ≤500', 'العنوان الافتراضي'],
            ['city', 'string \\| null, ≤100', 'المدينة'],
            ['locale', 'ar \\| en', 'اللغة المفضلة'],
        ],
        [[200, 'تم التعديل'], $S401, $S422],
        '- رقم الموبايل هو هوية الحساب ولا يمكن تغييره من هنا، وكذلك الدور (`role`).'),
    $profileBody, [], [
        $example('200 · تم التعديل', 'PUT', '/profile', $profileBody, $borrowerToken),
        $example('422 · لغة غير مدعومة', 'PUT', '/profile', ['locale' => 'fr'], $borrowerToken),
    ]);

endpoint('02 · الملف الشخصي (Profile)', 'تغيير كلمة المرور — Change password', 'PUT', '/profile/password', 'borrower',
    doc('تغيير كلمة المرور. **يُسجَّل خروج جميع الأجهزة الأخرى** ويبقى الجهاز الحالي فقط.', $BOTH,
        [
            ['current_password', 'string, مطلوب', 'كلمة المرور الحالية'],
            ['password', 'string, مطلوب, 8+ حرف ورقم, مختلفة عن الحالية', 'كلمة المرور الجديدة'],
            ['password_confirmation', 'string, مطلوب', 'تأكيد الجديدة'],
        ],
        [[200, 'تم التغيير'], $S401, $S422]),
    ['current_password' => 'Secret123', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'], [], [
        $example('200 · تم التغيير', 'PUT', '/profile/password', ['current_password' => 'Secret123', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'], $otherBorrowerToken),
        $example('422 · كلمة المرور الحالية خاطئة', 'PUT', '/profile/password', ['current_password' => 'Wrong1234', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'], $borrowerToken),
    ]);

/*
|--------------------------------------------------------------------------
| 03 · Categories / 04 · Books (shared catalog)
|--------------------------------------------------------------------------
*/

endpoint('03 · التصنيفات (Categories)', 'قائمة التصنيفات — List categories', 'GET', '/categories', 'borrower',
    doc('كل التصنيفات (بدون Pagination) مع عدد الكتب في كل تصنيف. `name` يأتي بلغة الطلب، و`name_ar`/`name_en` للتعديل في لوحة التحكم.', $BOTH,
        [['search', 'string, اختياري', 'بحث في الاسم العربي أو الإنجليزي']],
        [[200, 'نجاح'], $S401], '', 'معاملات الاستعلام (Query)'),
    null, [['key' => 'search', 'value' => '', 'description' => 'بحث في اسم التصنيف', 'disabled' => true]], [
        $example('200 · بالعربية', 'GET', '/categories', null, $borrowerToken),
        $example('200 · In English', 'GET', '/categories', null, $borrowerToken, 'en'),
        $example('200 · بحث "تاريخ"', 'GET', '/categories', null, $borrowerToken, 'ar', ['search' => 'تاريخ']),
    ]);

endpoint('03 · التصنيفات (Categories)', 'تفاصيل تصنيف — Show category', 'GET', '/categories/{{category_id}}', 'borrower',
    doc('تفاصيل تصنيف واحد. لعرض كتبه استخدم `GET /books?category_id={id}`.', $BOTH, [], [[200, 'نجاح'], $S401, $S404]),
    null, [], [
        $example('200 · نجاح', 'GET', '/categories/2', null, $borrowerToken),
        $example('404 · غير موجود', 'GET', '/categories/999', null, $borrowerToken),
    ]);

endpoint('04 · الكتب (Books)', 'قائمة الكتب والبحث — List / search books', 'GET', '/books', 'borrower',
    doc('قائمة الكتب مع **Pagination** والبحث والتصفية. متاحة للمستعير ولصاحب المكتبة.', $BOTH,
        [
            ['search', 'string, ≤100', 'بحث في **اسم الكتاب أو المؤلف أو اسم التصنيف** (عربي/إنجليزي)'],
            ['category_id', 'integer', 'كتب تصنيف محدد'],
            ['author', 'string', 'تصفية باسم المؤلف (جزء من الاسم)'],
            ['available_only', '1 \\| 0', 'المتوفر فقط (الكمية > 0)'],
            ['sort', 'latest \\| title \\| price_asc \\| price_desc', 'الترتيب (افتراضياً latest)'],
            ['per_page', '1–50', 'عدد العناصر في الصفحة (افتراضياً 15)'],
            ['page', 'integer', 'رقم الصفحة'],
        ],
        [[200, 'نجاح'], $S401, $S422],
        "- `meta` يحتوي معلومات الصفحات: `current_page`, `last_page`, `per_page`, `total`.\n- `is_favorite` يظهر للمستعير فقط.\n- `available_quantity` هي الكمية المتوفرة الآن على الرف.",
        'معاملات الاستعلام (Query)'),
    null, [
        ['key' => 'search', 'value' => 'الحاسوب', 'description' => 'اسم الكتاب أو المؤلف أو التصنيف'],
        ['key' => 'category_id', 'value' => '', 'description' => 'رقم التصنيف', 'disabled' => true],
        ['key' => 'author', 'value' => '', 'description' => 'اسم المؤلف', 'disabled' => true],
        ['key' => 'available_only', 'value' => '1', 'description' => 'المتوفر فقط', 'disabled' => true],
        ['key' => 'sort', 'value' => 'latest', 'description' => 'latest | title | price_asc | price_desc', 'disabled' => true],
        ['key' => 'per_page', 'value' => '15', 'description' => '1-50', 'disabled' => true],
        ['key' => 'page', 'value' => '1', 'disabled' => true],
    ], [
        $example('200 · بحث "الحاسوب" (يطابق اسم التصنيف)', 'GET', '/books', null, $borrowerToken, 'ar', ['search' => 'الحاسوب']),
        $example('200 · كتب تصنيف مع Pagination', 'GET', '/books', null, $borrowerToken, 'ar', ['category_id' => 1, 'per_page' => 2]),
        $example('200 · بحث باسم المؤلف', 'GET', '/books', null, $borrowerToken, 'ar', ['search' => 'كنفاني']),
        $example('422 · معاملات غير صالحة', 'GET', '/books', null, $borrowerToken, 'ar', ['sort' => 'random', 'per_page' => 500]),
    ]);

/*
|--------------------------------------------------------------------------
| 05 · Borrower orders (flow: create, then admin acts, then borrower confirms)
|--------------------------------------------------------------------------
*/

$orderBody = [
    'items' => [
        ['book_id' => 5, 'quantity' => 2, 'return_date' => $in7],
        ['book_id' => 6, 'quantity' => 1, 'return_date' => $in2],
    ],
    'delivery_address' => 'المزة، شارع 10، بناء 4',
    'delivery_city' => 'دمشق',
    'latitude' => 33.5138,
    'longitude' => 36.2765,
    'payment_method' => 'cash_on_delivery',
    'payment_reference' => null,
    'notes' => 'الرجاء الاتصال قبل الوصول',
];

$favoriteOnce = $example('200 · أُضيف إلى المفضلة', 'POST', '/favorites/5', null, $borrowerToken);

$createdOrder = $example('201 · تم إنشاء الطلب', 'POST', '/orders', $orderBody, $borrowerToken);
$orderId = $createdOrder['_decoded']['data']['id'];
$returnItemId = $createdOrder['_decoded']['data']['items'][0]['id'];

$otherOrder = $example('-', 'POST', '/orders', [
    'items' => [['book_id' => 9, 'quantity' => 2, 'return_date' => $in14]],
    'delivery_address' => 'Baramkeh', 'delivery_city' => 'Damascus', 'payment_method' => 'bank_transfer', 'payment_reference' => 'TRX-55120',
], $otherBorrowerToken);
$otherOrderId = $otherOrder['_decoded']['data']['id'];

endpoint('05 · طلبات الاستعارة (Borrower Orders)', 'إنشاء طلب استعارة — Create order', 'POST', '/orders', 'borrower',
    doc("إنشاء طلب استعارة يضم **كتاباً أو أكثر، ولكل كتاب كميته وموعد إرجاعه الخاص**، مع الموقع ومعلومات الدفع.\n\nيبدأ الطلب بحالة `preparing` (قيد التحضير) و`unpaid`، ويصل إشعار لصاحب المكتبة.",
        $BORROWER,
        [
            ['items', 'array, مطلوب, 1–10 عناصر', 'الكتب المطلوبة'],
            ['items[].book_id', 'integer, مطلوب, غير مكرر', 'رقم الكتاب'],
            ['items[].quantity', 'integer, مطلوب, 1–3', 'عدد النسخ'],
            ['items[].return_date', 'date Y-m-d, مطلوب', 'موعد إرجاع **هذا الكتاب**: بعد اليوم وخلال 30 يوماً'],
            ['delivery_address', 'string, مطلوب, ≤500', 'عنوان التوصيل'],
            ['delivery_city', 'string, مطلوب, ≤100', 'المدينة'],
            ['latitude / longitude', 'number, اختياري (معاً)', 'الإحداثيات من GPS'],
            ['payment_method', 'cash_on_delivery \\| bank_transfer \\| e_wallet', 'طريقة الدفع'],
            ['payment_reference', 'string, ≤100', '**مطلوب** مع `bank_transfer` و`e_wallet` (رقم الحوالة/العملية)'],
            ['notes', 'string, اختياري, ≤1000', 'ملاحظات'],
        ],
        [[201, 'تم إنشاء الطلب'], $S401, [403, 'صاحب المكتبة لا يستطيع إنشاء طلبات'], [422, '`VALIDATION_ERROR` أو `INSUFFICIENT_STOCK` إذا كانت الكمية المتوفرة الآن غير كافية']],
        "- **الأسعار والإجمالي يحسبها الخادم** من قاعدة البيانات؛ أي سعر يرسله التطبيق يُتجاهل.\n- **لا يُخصم المخزون عند إنشاء الطلب**، بل عندما يغيّر صاحب المكتبة الحالة إلى «تم الإرسال».\n- الحدود (10 كتب، 3 نسخ، 30 يوماً) قابلة للتعديل من `.env`.\n- في Postman: يحفظ `order_id` و`order_item_id` تلقائياً."),
    $orderBody, [], [
        $createdOrder,
        $example('422 · حقول ناقصة', 'POST', '/orders', [], $borrowerToken),
        $example('422 · أخطاء في عناصر الطلب', 'POST', '/orders', [
            'items' => [
                ['book_id' => 5, 'quantity' => 9, 'return_date' => today()->toDateString()],
                ['book_id' => 5, 'quantity' => 1, 'return_date' => today()->addDays(60)->toDateString()],
            ],
            'delivery_address' => 'X', 'delivery_city' => 'Y', 'payment_method' => 'bank_transfer',
        ], $borrowerToken),
        $example('422 · الكتاب غير متوفر (INSUFFICIENT_STOCK)', 'POST', '/orders', [
            'items' => [['book_id' => 4, 'quantity' => 1, 'return_date' => $in7]],
            'delivery_address' => 'X', 'delivery_city' => 'Y', 'payment_method' => 'cash_on_delivery',
        ], $borrowerToken),
        $example('403 · صاحب المكتبة لا يطلب', 'POST', '/orders', $orderBody, $adminToken),
    ], "const r = pm.response.json();\nif (r.success) {\n  pm.collectionVariables.set('order_id', r.data.id);\n  pm.collectionVariables.set('order_item_id', r.data.items[0].id);\n}");

$confirmTooEarly = $example('409 · الطلب لم يُرسل بعد', 'PATCH', "/orders/{$orderId}/confirm-receipt", null, $borrowerToken);
$showPreparing = $example('200 · تفاصيل طلب قيد التحضير', 'GET', "/orders/{$orderId}", null, $borrowerToken);

/*
|--------------------------------------------------------------------------
| 10 · Admin orders (status machine + inventory + payment + returns)
|--------------------------------------------------------------------------
*/

$stockBefore = Book::find(5)->quantity;
$sendOk = $example('200 · تم الإرسال وخُصم المخزون', 'PATCH', "/admin/orders/{$orderId}/status", ['status' => 'sent'], $adminToken);
$stockAfter = Book::find(5)->quantity;
$sendAgain = $example('409 · إرسال مكرر (لا خصم مرتين)', 'PATCH', "/admin/orders/{$orderId}/status", ['status' => 'sent'], $adminToken);
$skip = $example('409 · لا يمكن القفز إلى مستلمة', 'PATCH', "/admin/orders/{$otherOrderId}/status", ['status' => 'received'], $adminToken);

Book::whereKey(9)->update(['quantity' => 1]);
$shortage = $example('409 · المخزون نقص منذ إنشاء الطلب', 'PATCH', "/admin/orders/{$otherOrderId}/status", ['status' => 'sent'], $adminToken, 'ar');
Book::whereKey(9)->update(['quantity' => 2]);

app(ReturnReminderService::class)->sendDueReminders();

endpoint('10 · إدارة الطلبات (Admin Orders)', 'تغيير حالة الطلب — Update order status', 'PATCH', '/admin/orders/{{order_id}}/status', 'admin',
    doc("تغيير حالة الطلب وفق المسار الوحيد المسموح:\n\n`preparing` (قيد التحضير) ← `sent` (تم الإرسال) ← `received` (مستلمة)\n\n**عند الانتقال إلى `sent` يُخصم المخزون تلقائياً** لكل كتب الطلب، ويصل إشعار للمستعير.",
        $ADMIN,
        [['status', 'sent \\| received, مطلوب', 'الحالة الجديدة (خطوة واحدة للأمام)']],
        [[200, 'تم التغيير'], $S401, $S403, $S404, [409, '`INVALID_STATUS_TRANSITION` (انتقال غير مسموح أو مكرر) أو `INSUFFICIENT_STOCK` (لا يكفي المخزون عند الإرسال)'], $S422],
        "- لا قفز (`preparing` ← `received`) ولا رجوع للخلف.\n- الخصم **كل شيء أو لا شيء**: إن نقص كتاب واحد لا يُخصم أي كتاب ويبقى الطلب قيد التحضير.\n- في خطأ `INSUFFICIENT_STOCK` هنا، مفاتيح `errors` بصيغة `order_items.{id}` حيث `id` هو `items[].id` في تفاصيل الطلب.\n- محمي من التكرار والطلبات المتزامنة (Row Locking): الإرسال المكرر لا يخصم مرتين.\n- في المثال: مخزون الكتاب 5 كان {$stockBefore} وأصبح {$stockAfter} بعد الإرسال."),
    ['status' => 'sent'], [], [$sendOk, $sendAgain, $skip, $shortage]);

$confirmOk = $example('200 · تم تأكيد الاستلام', 'PATCH', "/orders/{$orderId}/confirm-receipt", null, $borrowerToken);

endpoint('05 · طلبات الاستعارة (Borrower Orders)', 'تأكيد الاستلام — Confirm receipt', 'PATCH', '/orders/{{order_id}}/confirm-receipt', 'borrower',
    doc('يؤكد المستعير وصول طلبه: `sent` ← `received`. هذا هو التغيير الوحيد الذي يملكه المستعير على حالة الطلب.', $BORROWER, [],
        [[200, 'تم التأكيد'], $S401, [404, 'الطلب غير موجود أو يخص مستخدماً آخر'], [409, 'الطلب ليس بحالة «تم الإرسال» (`INVALID_STATUS_TRANSITION`)']]),
    null, [], [$confirmOk, $confirmTooEarly]);

endpoint('05 · طلبات الاستعارة (Borrower Orders)', 'طلباتي والأرشيف — My orders', 'GET', '/orders', 'borrower',
    doc('طلبات المستخدم الحالي فقط، الأحدث أولاً، مع Pagination.', $BORROWER,
        [
            ['status', 'preparing \\| sent \\| received', 'تصفية حسب الحالة'],
            ['archived', '1 \\| 0', '`1` = **أرشيف الاستعارات السابقة** (المستلمة)، `0` = الطلبات الحالية'],
            ['per_page', '1–50', 'عدد العناصر'],
        ],
        [[200, 'نجاح'], $S401, $S422], '', 'معاملات الاستعلام (Query)'),
    null, [
        ['key' => 'archived', 'value' => '1', 'description' => '1 = الأرشيف، 0 = الحالية', 'disabled' => true],
        ['key' => 'status', 'value' => 'sent', 'description' => 'preparing | sent | received', 'disabled' => true],
        ['key' => 'per_page', 'value' => '15', 'disabled' => true],
    ], [
        $example('200 · كل طلباتي', 'GET', '/orders', null, $borrowerToken),
        $example('200 · الأرشيف', 'GET', '/orders', null, $borrowerToken, 'ar', ['archived' => 1]),
    ]);

endpoint('05 · طلبات الاستعارة (Borrower Orders)', 'تفاصيل طلب — Show order', 'GET', '/orders/{{order_id}}', 'borrower',
    doc('تفاصيل الطلب مع كتبه. لكل كتاب: `return_date` و`days_remaining` (سالب عند التأخر) و`is_overdue` و`is_returned`.', $BORROWER, [],
        [[200, 'نجاح'], $S401, [404, 'غير موجود، **أو يخص مستخدماً آخر** (لا يُكشف وجوده)']]),
    null, [], [
        $example('200 · طلب مستلم', 'GET', "/orders/{$orderId}", null, $borrowerToken),
        $showPreparing,
        $example('404 · طلب مستخدم آخر', 'GET', "/orders/{$otherOrderId}", null, $borrowerToken),
    ]);

endpoint('10 · إدارة الطلبات (Admin Orders)', 'كل الطلبات — List orders', 'GET', '/admin/orders', 'admin',
    doc('كل طلبات الاستعارة مع بيانات المستعير، الأحدث أولاً.', $ADMIN,
        [
            ['search', 'string', 'رقم الطلب أو اسم المستعير أو هاتفه'],
            ['status', 'preparing \\| sent \\| received', 'حسب حالة الطلب'],
            ['payment_status', 'unpaid \\| paid', 'حسب حالة الدفع'],
            ['from / to', 'date Y-m-d', 'تاريخ إنشاء الطلب (شامل)'],
            ['per_page', '1–50', 'عدد العناصر'],
        ],
        [[200, 'نجاح'], $S401, $S403, $S422], '', 'معاملات الاستعلام (Query)'),
    null, [
        ['key' => 'search', 'value' => '', 'disabled' => true],
        ['key' => 'status', 'value' => 'preparing', 'disabled' => true],
        ['key' => 'payment_status', 'value' => 'unpaid', 'disabled' => true],
        ['key' => 'from', 'value' => today()->startOfMonth()->toDateString(), 'disabled' => true],
        ['key' => 'to', 'value' => today()->toDateString(), 'disabled' => true],
    ], [
        $example('200 · كل الطلبات', 'GET', '/admin/orders', null, $adminToken),
        $example('200 · قيد التحضير وغير مدفوعة', 'GET', '/admin/orders', null, $adminToken, 'ar', ['status' => 'preparing', 'payment_status' => 'unpaid']),
        $example('403 · مستعير', 'GET', '/admin/orders', null, $borrowerToken),
    ]);

endpoint('10 · إدارة الطلبات (Admin Orders)', 'تفاصيل طلب مع بيانات المستعير — Show order', 'GET', '/admin/orders/{{order_id}}', 'admin',
    doc('تفاصيل كاملة: الكتب، الموقع، الدفع، **ومعلومات المستعير** (`borrower`).', $ADMIN, [], [[200, 'نجاح'], $S401, $S403, $S404]),
    null, [], [$example('200 · نجاح', 'GET', "/admin/orders/{$orderId}", null, $adminToken)]);

endpoint('10 · إدارة الطلبات (Admin Orders)', 'تغيير حالة الدفع — Update payment status', 'PATCH', '/admin/orders/{{order_id}}/payment-status', 'admin',
    doc('تغيير حالة الدفع (مستقلة عن حالة الطلب)، في الاتجاهين لتصحيح الأخطاء. `paid_at` يُسجَّل عند الدفع ويُفرَّغ عند الإلغاء.', $ADMIN,
        [['payment_status', 'unpaid \\| paid, مطلوب', 'الحالة الجديدة']],
        [[200, 'تم التغيير'], $S401, $S403, $S404, [409, 'الحالة نفسها مسبقاً (`PAYMENT_STATUS_UNCHANGED`)'], $S422],
        '- إدارة حالة الدفع فقط؛ لا توجد بوابة دفع إلكتروني.'),
    ['payment_status' => 'paid'], [], [
        $example('200 · مدفوع', 'PATCH', "/admin/orders/{$orderId}/payment-status", ['payment_status' => 'paid'], $adminToken),
        $example('409 · الحالة نفسها', 'PATCH', "/admin/orders/{$orderId}/payment-status", ['payment_status' => 'paid'], $adminToken),
    ]);

endpoint('10 · إدارة الطلبات (Admin Orders)', 'تسجيل إرجاع كتاب — Return order item', 'PATCH', '/admin/order-items/{{order_item_id}}/return', 'admin',
    doc('تسجيل أن المستعير أعاد **كتاباً واحداً** من الطلب: تُعاد نسخه للمخزون وتتوقف تذكيرات إرجاعه.', $ADMIN, [],
        [[200, 'تم التسجيل'], $S401, $S403, $S404, [409, '`ITEM_ALREADY_RETURNED` (مسجّل مسبقاً) أو `ITEM_NOT_BORROWED` (الطلب لم يُرسل بعد)']],
        '- `order_item_id` هو `items[].id` من تفاصيل الطلب.\n- اقتراح إضافي معتمد (ليس من متطلبات ملف المشروع الأصلية).'),
    null, [], [
        $example('200 · تم الإرجاع', 'PATCH', "/admin/order-items/{$returnItemId}/return", null, $adminToken),
        $example('409 · مُرجع مسبقاً', 'PATCH', "/admin/order-items/{$returnItemId}/return", null, $adminToken),
    ]);

/*
|--------------------------------------------------------------------------
| 06 · Favorites
|--------------------------------------------------------------------------
*/

endpoint('06 · المفضلة (Favorites)', 'إضافة إلى المفضلة — Add favorite', 'POST', '/favorites/{{book_id}}', 'borrower',
    doc('إضافة كتاب إلى المفضلة. **آمنة للتكرار**: إضافة الكتاب نفسه مرتين لا تنشئ سجلاً ثانياً.', $BORROWER, [],
        [[200, 'تمت الإضافة'], $S401, [403, 'صاحب المكتبة ليس لديه مفضلة'], $S404]),
    null, [], [$favoriteOnce, $example('404 · كتاب غير موجود', 'POST', '/favorites/999', null, $borrowerToken)]);

$example('-', 'POST', '/favorites/1', null, $borrowerToken);
endpoint('06 · المفضلة (Favorites)', 'قائمة المفضلة — List favorites', 'GET', '/favorites', 'borrower',
    doc('الكتب المفضلة، الأحدث إضافةً أولاً، مع Pagination.', $BORROWER,
        [['per_page', '1–50', 'عدد العناصر']], [[200, 'نجاح'], $S401], '', 'معاملات الاستعلام (Query)'),
    null, [], [$example('200 · نجاح', 'GET', '/favorites', null, $borrowerToken)]);

endpoint('06 · المفضلة (Favorites)', 'إزالة من المفضلة — Remove favorite', 'DELETE', '/favorites/{{book_id}}', 'borrower',
    doc('إزالة كتاب من المفضلة.', $BORROWER, [], [[200, 'تمت الإزالة'], $S401, $S404]),
    null, [], [$example('200 · تمت الإزالة', 'DELETE', '/favorites/1', null, $borrowerToken)]);

endpoint('04 · الكتب (Books)', 'تفاصيل كتاب — Show book', 'GET', '/books/{{book_id}}', 'borrower',
    doc('كل تفاصيل الكتاب: الاسم، المؤلف، التصنيف، الوصف، السعر، **الكمية المتوفرة**، وصورة الغلاف.', $BOTH, [],
        [[200, 'نجاح'], $S401, [404, 'غير موجود أو محذوف']]),
    null, [], [
        $example('200 · نجاح', 'GET', '/books/5', null, $borrowerToken),
        $example('200 · In English', 'GET', '/books/5', null, $borrowerToken, 'en'),
        $example('404 · غير موجود', 'GET', '/books/999', null, $borrowerToken, 'en'),
    ]);

/*
|--------------------------------------------------------------------------
| 07 · Notifications
|--------------------------------------------------------------------------
*/

$borrowerNotifications = $example('200 · إشعارات المستعير (تغيير حالة + تذكير)', 'GET', '/notifications', null, $borrowerToken);
$adminNotifications = $example('200 · إشعارات صاحب المكتبة (طلب جديد)', 'GET', '/notifications', null, $adminToken);
$notificationId = $borrowerNotifications['_decoded']['data'][0]['id'];

endpoint('07 · الإشعارات (Notifications)', 'قائمة الإشعارات — List notifications', 'GET', '/notifications', 'borrower',
    doc("إشعارات المستخدم الحالي، الأحدث أولاً. **العنوان والنص يُترجمان حسب `Accept-Language` لحظة القراءة.**\n\n| `kind` | المستلم | متى |\n|---|---|---|\n| `new_order` | صاحب المكتبة | وصول طلب جديد |\n| `order_status_changed` | المستعير | تغيير حالة طلبه |\n| `return_due_soon` | المستعير | قبل 1–3 أيام من موعد إرجاع كتاب |\n| `return_due_today` | المستعير | يوم موعد الإرجاع |\n| `return_overdue` | المستعير | بعد تجاوز الموعد |\n\n`data` يحتوي معرّفات للتنقل، مثل `order_id` لفتح شاشة الطلب.",
        $BOTH,
        [['unread_only', '1 \\| 0', 'غير المقروءة فقط'], ['per_page', '1–50', 'عدد العناصر (افتراضياً 20)']],
        [[200, 'نجاح'], $S401],
        '- كل تذكير يُرسل **مرة واحدة فقط** لكل كتاب (مهمة يومية الساعة 09:00).',
        'معاملات الاستعلام (Query)'),
    null, [['key' => 'unread_only', 'value' => '1', 'disabled' => true]], [
        $borrowerNotifications,
        $example('200 · Borrower notifications (English)', 'GET', '/notifications', null, $borrowerToken, 'en'),
        $adminNotifications,
    ], $saveVar('notification_id', 'r.data.length ? r.data[0].id : ""'));

endpoint('07 · الإشعارات (Notifications)', 'عدد غير المقروءة — Unread count', 'GET', '/notifications/unread-count', 'borrower',
    doc('عدد الإشعارات غير المقروءة (للشارة على أيقونة الجرس).', $BOTH, [], [[200, 'نجاح'], $S401]),
    null, [], [$example('200 · نجاح', 'GET', '/notifications/unread-count', null, $borrowerToken)]);

endpoint('07 · الإشعارات (Notifications)', 'تعليم إشعار كمقروء — Mark as read', 'PATCH', '/notifications/{{notification_id}}/read', 'borrower',
    doc('تعليم إشعار واحد كمقروء. `id` هو UUID من قائمة الإشعارات.', $BOTH, [],
        [[200, 'نجاح'], $S401, [404, 'غير موجود أو يخص مستخدماً آخر']]),
    null, [], [
        $example('200 · نجاح', 'PATCH', "/notifications/{$notificationId}/read", null, $borrowerToken),
        $example('404 · إشعار مستخدم آخر', 'PATCH', "/notifications/{$notificationId}/read", null, $adminToken),
    ]);

endpoint('07 · الإشعارات (Notifications)', 'تعليم الكل كمقروء — Mark all as read', 'PATCH', '/notifications/read-all', 'borrower',
    doc('تعليم كل إشعارات المستخدم كمقروءة.', $BOTH, [], [[200, 'نجاح'], $S401]),
    null, [], [$example('200 · نجاح', 'PATCH', '/notifications/read-all', null, $borrowerToken)]);

/*
|--------------------------------------------------------------------------
| 08 · Admin categories
|--------------------------------------------------------------------------
*/

$categoryBody = ['name_ar' => 'فلسفة', 'name_en' => 'Philosophy', 'description' => 'كتب الفلسفة والمنطق'];
$createdCategory = $example('201 · تمت الإضافة', 'POST', '/admin/categories', $categoryBody, $adminToken);
$newCategoryId = $createdCategory['_decoded']['data']['id'];

endpoint('08 · إدارة التصنيفات (Admin Categories)', 'إضافة تصنيف — Create category', 'POST', '/admin/categories', 'admin',
    doc('إضافة تصنيف باسمين عربي وإنجليزي.', $ADMIN,
        [
            ['name_ar', 'string, مطلوب, فريد, ≤100', 'الاسم بالعربية'],
            ['name_en', 'string, مطلوب, فريد, ≤100', 'الاسم بالإنجليزية'],
            ['description', 'string, اختياري, ≤1000', 'الوصف'],
        ],
        [[201, 'تمت الإضافة'], $S401, $S403, $S422], '- يحفظ `new_category_id` تلقائياً.'),
    $categoryBody, [], [
        $createdCategory,
        $example('422 · اسم مكرر', 'POST', '/admin/categories', $categoryBody, $adminToken),
        $example('403 · مستعير', 'POST', '/admin/categories', $categoryBody, $borrowerToken),
    ], $saveVar('new_category_id', 'r.data.id'));

endpoint('08 · إدارة التصنيفات (Admin Categories)', 'تعديل تصنيف — Update category', 'PUT', '/admin/categories/{{new_category_id}}', 'admin',
    doc('تعديل جزئي لتصنيف (أرسل الحقول المراد تغييرها فقط).', $ADMIN,
        [['name_ar', 'string, فريد', ''], ['name_en', 'string, فريد', ''], ['description', 'string \\| null', '']],
        [[200, 'تم التعديل'], $S401, $S403, $S404, $S422]),
    ['name_en' => 'Philosophy & Logic'], [], [
        $example('200 · تم التعديل', 'PUT', "/admin/categories/{$newCategoryId}", ['name_en' => 'Philosophy & Logic'], $adminToken),
    ]);

endpoint('08 · إدارة التصنيفات (Admin Categories)', 'حذف تصنيف — Delete category', 'DELETE', '/admin/categories/{{new_category_id}}', 'admin',
    doc('حذف تصنيف **فارغ** فقط؛ التصنيف الذي فيه كتب (حتى المحذوفة) لا يُحذف حفاظاً على سجل الطلبات.', $ADMIN, [],
        [[200, 'تم الحذف'], $S401, $S403, $S404, [409, 'التصنيف يحتوي كتباً (`CATEGORY_HAS_BOOKS`)']]),
    null, [], [
        $example('409 · يحتوي كتباً', 'DELETE', '/admin/categories/1', null, $adminToken),
        $example('200 · تم الحذف', 'DELETE', "/admin/categories/{$newCategoryId}", null, $adminToken),
    ]);

/*
|--------------------------------------------------------------------------
| 09 · Admin books
|--------------------------------------------------------------------------
*/

$bookBody = ['title' => 'الأمير', 'author' => 'نيكولو مكيافيلي', 'category_id' => 3, 'quantity' => 4, 'price' => 2200, 'description' => 'كتاب كلاسيكي في الفكر السياسي.'];
$createdBook = $example('201 · تمت الإضافة', 'POST', '/admin/books', $bookBody, $adminToken);
$newBookId = $createdBook['_decoded']['data']['id'];

$bookFields = [
    ['title', 'string, مطلوب, ≤255', 'اسم الكتاب'],
    ['author', 'string, مطلوب, ≤255', 'اسم المؤلف'],
    ['category_id', 'integer, مطلوب', 'التصنيف'],
    ['quantity', 'integer, مطلوب, ≥0', 'الكمية المتوفرة'],
    ['price', 'number, مطلوب, ≥0, منزلتان عشريتان', 'سعر الاستعارة للنسخة'],
    ['description', 'string, اختياري, ≤5000', 'وصف الكتاب'],
    ['cover_image', 'ملف صورة jpg/png/webp ≤2MB, اختياري', 'صورة الغلاف (multipart فقط)'],
];

endpoint('09 · إدارة الكتب (Admin Books)', 'إضافة كتاب — Create book', 'POST', '/admin/books', 'admin',
    doc('إضافة كتاب بكل التفاصيل المطلوبة: الاسم، التصنيف، المؤلف، الكمية المتوفرة، السعر، الوصف.', $ADMIN, $bookFields,
        [[201, 'تمت الإضافة'], $S401, $S403, $S422],
        "- لإرفاق صورة غلاف استخدم الطلب التالي (multipart/form-data).\n- يحفظ `new_book_id` تلقائياً."),
    $bookBody, [], [
        $createdBook,
        $example('422 · حقول ناقصة', 'POST', '/admin/books', [], $adminToken),
        $example('422 · قيم غير صالحة', 'POST', '/admin/books', ['title' => 'X', 'author' => 'Y', 'category_id' => 999, 'quantity' => -1, 'price' => -5], $adminToken),
    ], $saveVar('new_book_id', 'r.data.id'));

endpoint('09 · إدارة الكتب (Admin Books)', 'إضافة كتاب مع صورة غلاف — Create book (multipart)', 'POST', '/admin/books', 'admin',
    doc('نفس إضافة الكتاب لكن بصيغة `multipart/form-data` لرفع صورة الغلاف. اختر ملفاً في الحقل `cover_image`.', $ADMIN, [],
        [[201, 'تمت الإضافة'], $S422],
        '- رابط الصورة يعود في `cover_image_url` (يتطلب تشغيل `php artisan storage:link` على الخادم).'),
    null, [], [], $saveVar('new_book_id', 'r.data.id'), [
        ['key' => 'title', 'value' => 'كليلة ودمنة', 'type' => 'text'],
        ['key' => 'author', 'value' => 'ابن المقفع', 'type' => 'text'],
        ['key' => 'category_id', 'value' => '1', 'type' => 'text'],
        ['key' => 'quantity', 'value' => '3', 'type' => 'text'],
        ['key' => 'price', 'value' => '1500', 'type' => 'text'],
        ['key' => 'description', 'value' => 'حكايات على لسان الحيوان.', 'type' => 'text'],
        ['key' => 'cover_image', 'type' => 'file', 'src' => [], 'description' => 'jpg / png / webp, max 2MB'],
    ]);

endpoint('09 · إدارة الكتب (Admin Books)', 'تعديل كتاب — Update book', 'PUT', '/admin/books/{{new_book_id}}', 'admin',
    doc('تعديل جزئي: أرسل الحقول المراد تغييرها فقط. تغيير السعر لا يؤثر على الطلبات السابقة (السعر محفوظ وقت الطلب).', $ADMIN, $bookFields,
        [[200, 'تم التعديل'], $S401, $S403, $S404, $S422],
        '- **مع صورة:** PHP لا يقرأ ملفات `multipart` في `PUT`، لذا أرسل `POST` إلى الرابط نفسه مع الحقل `_method=PUT`.'),
    ['price' => 2500, 'quantity' => 6], [], [
        $example('200 · تم التعديل', 'PUT', "/admin/books/{$newBookId}", ['price' => 2500, 'quantity' => 6], $adminToken),
    ]);

endpoint('09 · إدارة الكتب (Admin Books)', 'تعديل الكمية المتوفرة — Update stock', 'PATCH', '/admin/books/{{new_book_id}}/stock', 'admin',
    doc('ضبط الكمية المتوفرة على الرف بقيمة مطلقة (مثلاً بعد جرد أو شراء نسخ جديدة).', $ADMIN,
        [['quantity', 'integer, مطلوب, ≥0', 'الكمية الجديدة']], [[200, 'تم التعديل'], $S401, $S403, $S404, $S422]),
    ['quantity' => 10], [], [
        $example('200 · تم التعديل', 'PATCH', "/admin/books/{$newBookId}/stock", ['quantity' => 10], $adminToken),
        $example('422 · كمية سالبة', 'PATCH', "/admin/books/{$newBookId}/stock", ['quantity' => -3], $adminToken),
    ]);

endpoint('09 · إدارة الكتب (Admin Books)', 'حذف كتاب — Delete book', 'DELETE', '/admin/books/{{new_book_id}}', 'admin',
    doc('حذف ناعم (Soft Delete): يختفي الكتاب من الكتالوج، ويبقى ظاهراً في الطلبات السابقة.', $ADMIN, [],
        [[200, 'تم الحذف'], $S401, $S403, $S404, [409, 'الكتاب ضمن طلب قيد التحضير (`BOOK_HAS_PENDING_ORDERS`)']]),
    null, [], [
        $example('409 · ضمن طلب قيد التحضير', 'DELETE', '/admin/books/9', null, $adminToken),
        $example('200 · تم الحذف', 'DELETE', "/admin/books/{$newBookId}", null, $adminToken),
    ]);

/*
|--------------------------------------------------------------------------
| 11 · Reports
|--------------------------------------------------------------------------
*/

$period = ['from' => today()->subDays(29)->toDateString(), 'to' => today()->toDateString()];
$periodQuery = [
    ['key' => 'from', 'value' => $period['from'], 'description' => 'Y-m-d (افتراضياً قبل 29 يوماً)'],
    ['key' => 'to', 'value' => $period['to'], 'description' => 'Y-m-d (افتراضياً اليوم)'],
];
$periodFields = [
    ['from', 'date Y-m-d, اختياري', 'بداية الفترة (افتراضياً آخر 30 يوماً)'],
    ['to', 'date Y-m-d, اختياري, ≥ from', 'نهاية الفترة (شاملة)'],
];
$definitions = "- **النسخ المطلوبة** (`requested_copies`): من الطلبات التي **أُنشئت** في الفترة، بأي حالة.\n- **النسخ المستعارة** (`borrowed_copies`): من الطلبات التي **أُرسلت** في الفترة (خرجت فعلاً من المخزون).";

endpoint('11 · التقارير (Admin Reports)', 'ملخص عام — Summary', 'GET', '/admin/reports/summary', 'admin',
    doc('لوحة أرقام للفترة: عدد الطلبات وتوزيعها حسب الحالة، النسخ المطلوبة والمستعارة، الدفع، ولقطة لحظية (`current`) للنسخ المعارة الآن والكتب المتأخرة.', $ADMIN, $periodFields,
        [[200, 'نجاح'], $S401, $S403, $S422], $definitions, 'معاملات الاستعلام (Query)'),
    null, $periodQuery, [$example('200 · نجاح', 'GET', '/admin/reports/summary', null, $adminToken, 'ar', $period)]);

endpoint('11 · التقارير (Admin Reports)', 'تقرير الكتب المستعارة — Borrowed books', 'GET', '/admin/reports/borrowed-books', 'admin',
    doc('عدد النسخ المستعارة (المرسلة) لكل يوم أو شهر. الفترات الخالية تظهر بأصفار لتُرسم مباشرة كمخطط.', $ADMIN,
        [...$periodFields, ['group_by', 'day \\| month', 'التجميع (افتراضياً day)']],
        [[200, 'نجاح'], $S401, $S403, $S422], $definitions, 'معاملات الاستعلام (Query)'),
    null, [...$periodQuery, ['key' => 'group_by', 'value' => 'day']], [
        $example('200 · يومي (آخر 7 أيام)', 'GET', '/admin/reports/borrowed-books', null, $adminToken, 'ar', ['from' => today()->subDays(6)->toDateString(), 'to' => today()->toDateString(), 'group_by' => 'day']),
    ]);

endpoint('11 · التقارير (Admin Reports)', 'تقرير الطلبات — Orders', 'GET', '/admin/reports/orders', 'admin',
    doc('عدد الطلبات المُنشأة والنسخ المطلوبة لكل يوم أو شهر.', $ADMIN,
        [...$periodFields, ['group_by', 'day \\| month', 'التجميع']],
        [[200, 'نجاح'], $S401, $S403, $S422], $definitions, 'معاملات الاستعلام (Query)'),
    null, [...$periodQuery, ['key' => 'group_by', 'value' => 'month']], [
        $example('200 · شهري', 'GET', '/admin/reports/orders', null, $adminToken, 'ar', ['from' => today()->subMonths(2)->startOfMonth()->toDateString(), 'to' => today()->toDateString(), 'group_by' => 'month']),
        $example('422 · فترة غير صالحة', 'GET', '/admin/reports/orders', null, $adminToken, 'ar', ['from' => '2026-12-31', 'to' => '2026-01-01', 'group_by' => 'week']),
    ]);

endpoint('11 · التقارير (Admin Reports)', 'الكتب الأكثر استعارة — Top books', 'GET', '/admin/reports/top-books', 'admin',
    doc('ترتيب الكتب حسب عدد النسخ المرسلة في الفترة.', $ADMIN,
        [...$periodFields, ['limit', '1–50', 'عدد الكتب (افتراضياً 10)']],
        [[200, 'نجاح'], $S401, $S403, $S422], '', 'معاملات الاستعلام (Query)'),
    null, [...$periodQuery, ['key' => 'limit', 'value' => '10']], [
        $example('200 · نجاح', 'GET', '/admin/reports/top-books', null, $adminToken, 'ar', $period + ['limit' => 5]),
    ]);

endpoint('11 · التقارير (Admin Reports)', 'إحصائيات الدفع — Payments', 'GET', '/admin/reports/payments', 'admin',
    doc('عدد ومبالغ الطلبات (المُنشأة في الفترة) حسب حالة الدفع وحسب طريقة الدفع.', $ADMIN, $periodFields,
        [[200, 'نجاح'], $S401, $S403, $S422], '', 'معاملات الاستعلام (Query)'),
    null, $periodQuery, [
        $example('200 · نجاح', 'GET', '/admin/reports/payments', null, $adminToken, 'ar', $period),
        $example('403 · مستعير', 'GET', '/admin/reports/payments', null, $borrowerToken),
    ]);

/*
|--------------------------------------------------------------------------
| Assemble the collection
|--------------------------------------------------------------------------
*/

$overview = <<<'MD'
# Book Borrowing API — v1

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
MD;

$folderDescriptions = [
    '01 · المصادقة (Authentication)' => 'التسجيل برقم الموبايل، الدخول، الخروج. الدخول موحّد للمستعير وصاحب المكتبة.',
    '02 · الملف الشخصي (Profile)' => 'بيانات المستخدم الحالي وتعديلها وتغيير كلمة المرور.',
    '03 · التصنيفات (Categories)' => 'استعراض التصنيفات (للطرفين).',
    '04 · الكتب (Books)' => 'استعراض الكتب والبحث والتصفية والتفاصيل (للطرفين).',
    '05 · طلبات الاستعارة (Borrower Orders)' => 'عمليات المستعير على طلباته: إنشاء، استعراض، أرشيف، تفاصيل، تأكيد استلام.',
    '06 · المفضلة (Favorites)' => 'قائمة الكتب المفضلة للمستعير.',
    '07 · الإشعارات (Notifications)' => 'إشعارات داخل التطبيق للطرفين.',
    '08 · إدارة التصنيفات (Admin Categories)' => 'خاص بصاحب المكتبة.',
    '09 · إدارة الكتب (Admin Books)' => 'خاص بصاحب المكتبة: إضافة وتعديل وحذف الكتب والمخزون.',
    '10 · إدارة الطلبات (Admin Orders)' => 'خاص بصاحب المكتبة: كل الطلبات، تغيير الحالة (مع خصم المخزون)، الدفع، الإرجاع.',
    '11 · التقارير (Admin Reports)' => "خاص بصاحب المكتبة. كل التقارير تقبل `from` و`to`.\n\n{$definitions}",
];

ksort($folders);

$collection = [
    'info' => [
        '_postman_id' => '7c1f5d2e-3b8a-4f6e-9a41-6b0d5e2c1a90',
        'name' => 'Book Borrowing API v1 — نظام استعارة الكتب',
        'description' => $overview,
        'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
    ],
    'auth' => ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{borrower_token}}', 'type' => 'string']]],
    'variable' => [
        ['key' => 'base_url', 'value' => 'http://localhost:8000/api/v1'],
        ['key' => 'lang', 'value' => 'ar', 'description' => 'ar | en'],
        ['key' => 'borrower_token', 'value' => ''],
        ['key' => 'admin_token', 'value' => ''],
        ['key' => 'book_id', 'value' => '5'],
        ['key' => 'category_id', 'value' => '2'],
        ['key' => 'order_id', 'value' => ''],
        ['key' => 'order_item_id', 'value' => ''],
        ['key' => 'notification_id', 'value' => ''],
        ['key' => 'new_category_id', 'value' => ''],
        ['key' => 'new_book_id', 'value' => ''],
    ],
    'item' => array_map(fn (string $name, array $items) => [
        'name' => $name,
        'description' => $folderDescriptions[$name] ?? '',
        'item' => $items,
    ], array_keys($folders), $folders),
];

$target = __DIR__.'/book-borrowing-api.postman_collection.json';
file_put_contents($target, json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

/*
|--------------------------------------------------------------------------
| Postman environments
|--------------------------------------------------------------------------
| Only base_url and lang: environment values override collection variables in
| Postman, so defining the token variables here would hide the tokens that the
| login requests save into the collection.
*/

$environments = [
    'local' => ['Book Borrowing — Local', 'http://localhost:8000/api/v1'],
    'android-emulator' => ['Book Borrowing — Android Emulator', 'http://10.0.2.2:8000/api/v1'],
];

foreach ($environments as $slug => [$name, $baseUrl]) {
    file_put_contents(__DIR__."/book-borrowing-{$slug}.postman_environment.json", json_encode([
        'id' => md5($slug),
        'name' => $name,
        'values' => [
            ['key' => 'base_url', 'value' => $baseUrl, 'type' => 'default', 'enabled' => true],
            ['key' => 'lang', 'value' => 'ar', 'type' => 'default', 'enabled' => true],
        ],
        '_postman_variable_scope' => 'environment',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
}

/*
|--------------------------------------------------------------------------
| Readable Markdown reference (docs/API.md)
|--------------------------------------------------------------------------
| Same content as the collection, for reading in VS Code / GitHub without Postman.
*/

/**
 * Keeps long lists short in the readable docs (first 2 entries).
 */
function shortenForDocs(mixed $value, int $depth = 0): mixed
{
    if (! is_array($value)) {
        return $value;
    }

    if (array_is_list($value) && count($value) > 2 && $depth > 0) {
        $kept = array_map(fn ($v) => shortenForDocs($v, $depth + 1), array_slice($value, 0, 2));
        $kept[] = '… ('.(count($value) - 2).' more)';

        return $kept;
    }

    return array_map(fn ($v) => shortenForDocs($v, $depth + 1), $value);
}

function jsonBlock(mixed $data): string
{
    return "```json\n".json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n```\n";
}

$authLabel = fn (array $request): string => match (true) {
    ($request['auth']['type'] ?? '') === 'noauth' => '(none — public endpoint)',
    str_contains(json_encode($request['auth']), 'admin_token') => 'Bearer {admin_token}',
    default => 'Bearer {token}',
};

$md = "<div dir=\"rtl\">\n\n";
$md .= "# مرجع الـ API — نظام استعارة الكتب (v1)\n\n";
$md .= "> مولّد تلقائياً من `docs/postman/generate.php` — كل الأمثلة استجابات حقيقية من الخادم. لا تعدّل هذا الملف يدوياً.\n\n";
$md .= "## استيراد المجموعة في Postman\n";
$md .= "1. افتح Postman ← **Import** ← اسحب الملفات من `docs/postman/`:\n";
$md .= "   - `book-borrowing-api.postman_collection.json` (المجموعة)\n";
$md .= "   - `book-borrowing-local.postman_environment.json` (للعمل على نفس الجهاز)\n";
$md .= "   - `book-borrowing-android-emulator.postman_environment.json` (اختياري: نفس عنوان محاكي Android)\n";
$md .= "2. اختر البيئة من القائمة أعلى يمين Postman.\n";
$md .= "3. شغّل الخادم: `php artisan serve`.\n";
$md .= "4. نفّذ «تسجيل الدخول (مستعير)» ثم «تسجيل الدخول (صاحب المكتبة)» من مجلد 01؛ تُحفظ الـ Tokens تلقائياً.\n";
$md .= "5. لتغيير اللغة: عدّل المتغير `lang` إلى `en`.\n\n";

$md .= "## الفهرس\n";
foreach ($collection['item'] as $folder) {
    $md .= "- **{$folder['name']}**\n";
    foreach ($folder['item'] as $item) {
        $anchor = 'ep-'.substr(md5($folder['name'].$item['name']), 0, 8);
        $md .= "  - [`{$item['request']['method']}` {$item['name']}](#{$anchor})\n";
    }
}

$md .= "\n---\n\n".str_replace('# Book Borrowing API — v1', '## نظرة عامة', $overview)."\n";

foreach ($collection['item'] as $folder) {
    $md .= "\n---\n\n## {$folder['name']}\n\n{$folder['description']}\n";

    foreach ($folder['item'] as $item) {
        $request = $item['request'];
        $anchor = 'ep-'.substr(md5($folder['name'].$item['name']), 0, 8);
        $url = str_replace('{{base_url}}', '', $request['url']['raw']);

        $md .= "\n<a id=\"{$anchor}\"></a>\n### {$item['name']}\n\n";
        $md .= "<div dir=\"ltr\">\n\n```http\n{$request['method']} /api/v1{$url}\nAuthorization: {$authLabel($request)}\nAccept-Language: ar\n```\n\n</div>\n\n";
        // Sub-sections one level below the endpoint heading.
        $md .= str_replace("\n### ", "\n#### ", $request['description'])."\n";

        if (($request['body']['mode'] ?? null) === 'raw') {
            $md .= "\n**مثال على الطلب (Request Body):**\n\n<div dir=\"ltr\">\n\n```json\n{$request['body']['raw']}\n```\n\n</div>\n";
        } elseif (($request['body']['mode'] ?? null) === 'formdata') {
            $md .= "\n**الطلب (multipart/form-data):**\n\n| الحقل | القيمة |\n|---|---|\n";
            foreach ($request['body']['formdata'] as $field) {
                $md .= "| `{$field['key']}` | ".(($field['type'] ?? 'text') === 'file' ? '(ملف صورة)' : $field['value'])." |\n";
            }
        }

        foreach ($item['response'] as $response) {
            $md .= "\n<details>\n<summary><b>{$response['name']}</b></summary>\n\n<div dir=\"ltr\">\n\n";
            if (isset($response['originalRequest']['url']['query'])) {
                $md .= '`'.str_replace('{{base_url}}', '/api/v1', $response['originalRequest']['url']['raw'])."`\n\n";
            }
            $md .= jsonBlock(shortenForDocs(json_decode($response['body'], true)));
            $md .= "\n</div>\n</details>\n";
        }
    }
}

$md .= "\n</div>\n";
file_put_contents(dirname(__DIR__).'/API.md', $md);

$requests = array_sum(array_map('count', $folders));
$examples = array_sum(array_map(fn ($items) => array_sum(array_map(fn ($i) => count($i['response']), $items)), $folders));
fwrite(STDOUT, "Written {$target}\n");
fwrite(STDOUT, 'Written '.count($environments)." environments and docs/API.md\n");
fwrite(STDOUT, "{$requests} requests, {$examples} examples, ".count($folders)." folders.\n");
