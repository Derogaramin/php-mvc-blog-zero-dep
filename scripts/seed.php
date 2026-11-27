<?php

declare(strict_types=1);

/**
 * اسکریپت seed — پر کردن دیتابیس با داده اولیه
 *
 * اجرا: php scripts/seed.php
 * اگر قبلاً اجرا شده باشد، پیام می‌دهد ولی دوباره اجرا نمی‌شود
 * (مگر اینکه با --force اجرا شود).
 *
 * @package App\Scripts
 */

use App\Core\Config;
use App\Core\Database;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;

// بارگذاری Autoloader
require __DIR__ . '/../app/Core/Autoloader.php';
$loader = new \App\Core\Autoloader();
$loader->addNamespace('App\\', __DIR__ . '/../app/');
$loader->register();

$root = realpath(__DIR__ . '/..');
Config::load($root . '/.env');

// راه‌اندازی App برای دسترسی Models به Database
$app = \App\Core\App::init($root);
$app->bootstrap();

$force = ($argv[1] ?? '') === '--force';

// اگر کاربر ادمین وجود دارد و force نیست، skip
$existingAdmin = User::findBy('email', 'admin@blog.local');
if ($existingAdmin !== null && !$force) {
    echo "داده اولیه قبلاً ایجاد شده است. برای اجرای مجدد از --force استفاده کنید.\n";
    exit(0);
}

echo "در حال ایجاد داده اولیه...\n";

// === ۱) کاربران ===
$admin = User::register([
    'name' => 'مدیر وبلاگ',
    'email' => 'admin@blog.local',
    'password' => 'admin123',
    'role' => 'admin',
    'bio' => 'مدیر کل وبلاگ. علاقه‌مند به PHP، معماری نرم‌افزار و توسعه بدون وابستگی.',
]);

$author = User::register([
    'name' => 'سارا احمدی',
    'email' => 'sara@blog.local',
    'password' => 'sara1234',
    'role' => 'author',
    'bio' => 'نویسنده فنی، علاقه‌مند به توسعه وب و UX.',
]);

echo "  ✓ کاربر admin ایجاد شد: {$admin->email()}\n";
echo "  ✓ کاربر author ایجاد شد: {$author->email()}\n";

// === ۲) دسته‌بندی‌ها ===
$categories = [];
$categoryData = [
    ['name' => 'برنامه‌نویسی', 'slug' => 'programming', 'description' => 'مقالات مربوط به برنامه‌نویسی و زبان‌های مختلف.'],
    ['name' => 'طراحی وب', 'slug' => 'web-design', 'description' => 'طراحی رابط کاربری، تجربه کاربری و فرانت‌اند.'],
    ['name' => 'پایگاه داده', 'slug' => 'database', 'description' => 'مفاهیم پایگاه داده، SQL و بهینه‌سازی.'],
    ['name' => 'امنیت', 'slug' => 'security', 'description' => 'امنیت وب، رمزنگاری و محافظت از برنامه.'],
    ['name' => 'معماری نرم‌افزار', 'slug' => 'architecture', 'description' => 'الگوهای معماری، طراحی نرم‌افزار و مهندسی.'],
];

foreach ($categoryData as $catData) {
    $cat = new Category($catData);
    $cat->save();
    $categories[$catData['slug']] = $cat;
    echo "  ✓ دسته ایجاد شد: {$cat->name()} ({$cat->slug()})\n";
}

// === ۳) پست‌ها ===
$posts = [
    [
        'user' => $admin,
        'category_slug' => 'architecture',
        'title' => 'معماری MVC چیست و چرا از آن استفاده کنیم؟',
        'slug' => 'what-is-mvc-architecture',
        'excerpt' => 'یک نگاه عمیق به معماری Model-View-Controller و مزایای آن برای پروژه‌های PHP.',
        'content' => "معماری Model-View-Controller یا MVC یکی از محبوب‌ترین الگوهای معماری نرم‌افزار است که برای اولین بار در دهه ۱۹۷۰ معرفی شد.\n\n## اجزای MVC\n\nMVC از سه بخش اصلی تشکیل شده است:\n\n1. **Model**: لایه دسترسی به داده. Model فقط با پایگاه داده حرف می‌زند و قواعد کسب‌وکار را پیاده‌سازی می‌کند.\n\n2. **View**: لایه نمایش. View فقط داده‌ای که از Controller می‌گیرد را نمایش می‌دهد و هرگز کوئری SQL نمی‌زند.\n\n3. **Controller**: لایه کنترل جریان. Controller نازک است و فقط درخواست کاربر را به Model می‌فرستد و پاسخ را به View برمی‌گرداند.\n\n## مزایا\n\n- جداسازی مسئولیت‌ها (Separation of Concerns)\n- قابلیت تست‌پذیری بهتر\n- نگهداری آسان‌تر\n- کار تیمی بهتر\n\n## نتیجه\n\nMVC برای پروژه‌های کوچک تا متوسط بهترین انتخاب است و امکان توسعه در آینده را فراهم می‌کند.",
        'tags' => ['mvc', 'architecture', 'php'],
        'status' => 'published',
    ],
    [
        'user' => $author,
        'category_slug' => 'programming',
        'title' => 'PHP بدون وابستگی: چرا و چگونه؟',
        'slug' => 'php-without-dependencies',
        'excerpt' => 'ساختن پروژه PHP بدون Composer و فریمورک، با کد دست‌نویس.',
        'content' => "امروزه اکثر پروژه‌های PHP از Composer و فریمورک‌های سنگین استفاده می‌کنند، اما آیا همیشه این بهترین راه است؟\n\n## چرا بدون وابستگی؟\n\n- کنترل کامل روی کد\n- یادگیری عمیق‌تر از PHP\n- کاهش پیچیدگی\n- عدم وابستگی به پروژه‌های third-party\n- امنیت بیشتر (سطح حمله کمتر)\n\n## چه چیزی نیاز داریم؟\n\nبرای یک پروژه بدون وابستگی، باید خودمان بنویسیم:\n\n1. **Autoloader**: پیاده‌سازی ساده PSR-4 با ۳۰ خط کد.\n\n2. **Router**: تطبیق مسیرها بدون regex خطرناک.\n\n3. **Database Wrapper**: لایه نازک روی PDO.\n\n4. **View Engine**: رندر قالب با escape خودکار.\n\n5. **Session & CSRF**: نشست امن و توکن‌های ضد جعل.\n\n## نتیجه\n\nساختن فریمورک اختصاصی، تجربه‌ای ارزشمند است و کنترل کامل به شما می‌دهد.",
        'tags' => ['php', 'zero-dep', 'composer'],
        'status' => 'published',
    ],
    [
        'user' => $admin,
        'category_slug' => 'security',
        'title' => 'امنیت در PHP: ۱۰ قاعده طلایی',
        'slug' => 'php-security-golden-rules',
        'excerpt' => 'قواعد کلیدی برای نوشتن کد PHP امن در محیط پروداکشن.',
        'content' => "امنیت در PHP موضوعی چندبعدی است. در این پست ۱۰ قاعده کلیدی را مرور می‌کنیم.\n\n## ۱. هرگز به ورودی کاربر اعتماد نکنید\n\nهمه ورودی‌ها را اعتبارسنجی کنید.\n\n## ۲. همیشه از Prepared Statement استفاده کنید\n\nبرای جلوگیری از SQL Injection.\n\n## ۳. خروجی را escape کنید\n\nبرای جلوگیری از XSS با `htmlspecialchars`.\n\n## ۴. پسوردها را هش کنید\n\nبا `password_hash` و الگوریتم bcrypt.\n\n## ۵. CSRF توکن داشته باشید\n\nبرای همه فرم‌های POST/PUT/DELETE.\n\n## ۶. نشست امن\n\nبا HttpOnly و SameSite=Strict.\n\n## ۷. هدرهای امنیتی\n\nCSP، X-Frame-Options، X-Content-Type-Options.\n\n## ۸. آپلود امن فایل\n\nبا اعتبارسنجی MIME با finfo.\n\n## ۹. لاگ کامل\n\nبرای پیگیری امنیتی و audit.\n\n## ۱۰. به‌روز نگه‌داشتن PHP\n\nهمیشه از آخرین نسخه پایدار استفاده کنید.",
        'tags' => ['security', 'php', 'xss', 'csrf'],
        'status' => 'published',
    ],
    [
        'user' => $author,
        'category_slug' => 'web-design',
        'title' => 'اصول طراحی واکنش‌گرا در ۲۰۲۶',
        'slug' => 'responsive-design-2026',
        'excerpt' => 'راهنمای عملی برای ساخت وب‌سایت‌های واکنش‌گرا با CSS مدرن.',
        'content' => "طراحی واکنش‌گرا (Responsive Design) به یک ضرورت تبدیل شده است.\n\n## ابزارهای اصلی\n\n1. **CSS Grid**: برای layoutهای دو بعدی.\n2. **Flexbox**: برای چیدمان یک بعدی.\n3. **Media Queries**: برای breakpoints.\n4. **CSS Variables**: برای طراحی theme-able.\n\n## قواعد عملی\n\n- Mobile First طراحی کنید.\n- از units نسبی (rem, %, vw, vh) استفاده کنید.\n- تصاویر را با `max-width: 100%` محدود کنید.\n- touch targetها حداقل ۴۴px باشند.\n\n## تست\n\nهمیشه در دستگاه‌های واقعی تست کنید. DevTools ابزار خوبی است اما کافی نیست.",
        'tags' => ['css', 'responsive', 'design'],
        'status' => 'published',
    ],
    [
        'user' => $admin,
        'category_slug' => 'database',
        'title' => 'SQLite در پروداکشن: مزایا و محدودیت‌ها',
        'slug' => 'sqlite-in-production',
        'excerpt' => 'بررسی عمیق استفاده از SQLite در محیط واقعی.',
        'content' => "SQLite اغلب به‌عنوان دیتابیس توسعه شناخته می‌شود، اما آیا برای پروداکشن مناسب است؟\n\n## مزایا\n\n- **سادگی**: بدون نیاز به سرور.\n- **سرعت**: برای خواندن، فوق‌العاده سریع.\n- **قابلیت حمل**: یک فایل.\n- **قابل اعتماد**: تراکنش‌های ACID.\n\n## محدودیت‌ها\n\n- **نوشتن هم‌زمان**: فقط یک writer هم‌زمان.\n- **ترافیک بالا**: برای سایت‌های با millions کاربر مناسب نیست.\n- **مدیریت کاربر**: سیستم دسترسی پیچیده ندارد.\n\n## چه زمانی از SQLite استفاده کنیم؟\n\n- وبلاگ‌های کوچک و متوسط\n- برنامه‌های دسکتاپ\n- اپلیکیشن‌های موبایل\n- محیط‌های embedded\n- پروتوتایپ و MVP\n\n## بهینه‌سازی\n\n- WAL mode را فعال کنید.\n- foreign keys را روشن کنید.\n- indexes مناسب بسازید.\n\n## نتیجه\n\nSQLite برای بسیاری از پروژه‌ها گزینه عالی است و نباید آن را دست‌کم گرفت.",
        'tags' => ['sqlite', 'database', 'production'],
        'status' => 'published',
    ],
    [
        'user' => $author,
        'category_slug' => 'programming',
        'title' => 'الگوهای طراحی در PHP: Singleton و Factory',
        'slug' => 'design-patterns-singleton-factory',
        'excerpt' => 'معرفی دو الگوی طراحی پرکاربرد در PHP.',
        'content' => "الگوهای طراحی راه‌حل‌های اثبات‌شده برای مشکلات رایج طراحی نرم‌افزار هستند.\n\n## Singleton\n\nاز این الگو وقتی استفاده می‌کنیم که فقط یک نمونه از کلاس لازم باشد.\n\n```php\nclass Logger {\n    private static ?Logger \$instance = null;\n    private function __construct() {}\n    public static function getInstance(): self {\n        if (self::\$instance === null) {\n            self::\$instance = new self();\n        }\n        return self::\$instance;\n    }\n}\n```\n\n## Factory\n\nاز این الگو برای ساخت شیء بدون مشخص کردن کلاس دقیق استفاده می‌کنیم.\n\n```php\nclass DatabaseFactory {\n    public static function create(string \$driver): Database {\n        return match(\$driver) {\n            'sqlite' => new SqliteDatabase(),\n            'mysql' => new MysqlDatabase(),\n        };\n    }\n}\n```\n\n## نتیجه\n\nاین الگوها کد را قابل‌تست، قابل‌نگهداری و قابل‌توسعه می‌کنند.",
        'tags' => ['design-patterns', 'php', 'oop'],
        'status' => 'published',
    ],
    [
        'user' => $admin,
        'category_slug' => 'architecture',
        'title' => 'از فریمورک تا فریمورک‌نویس: یک سفر',
        'slug' => 'from-framework-to-framework-writer',
        'excerpt' => 'چرا نوشتن فریمورک شخصی یک تجربه ارزشمند است.',
        'content' => "استفاده از فریمورک‌ها مناسب است، اما نوشتن فریمورک شخصی تجربه‌ای متفاوت می‌دهد.\n\n## چرا فریمورک بنویسیم؟\n\n- درک عمیق از مفاهیم\n- کنترل کامل\n- یادگیری engineering واقعی\n- توانایی حل مسئله\n\n## مراحل\n\n1. با autoloader شروع کنید.\n2. router ساده بسازید.\n3. database wrapper بنویسید.\n4. view engine ایجاد کنید.\n5. middlewares اضافه کنید.\n\n## چه چیزی یاد می‌گیرید؟\n\n- HTTP و PHP deep internals\n- security واقعی\n- architecture patterns\n- testing\n- documentation\n\n## نتیجه\n\nحتی اگر در نهایت از فریمورک عمومی استفاده کنید، دانش شما بسیار عمیق‌تر خواهد بود.",
        'tags' => ['framework', 'architecture', 'learning'],
        'status' => 'draft',
    ],
];

foreach ($posts as $postData) {
    $post = Post::create([
        'user_id' => $postData['user']->id(),
        'category_id' => $categories[$postData['category_slug']]->id(),
        'title' => $postData['title'],
        'slug' => $postData['slug'],
        'excerpt' => $postData['excerpt'],
        'content' => $postData['content'],
        'status' => $postData['status'],
    ]);

    // sync tags
    if (!empty($postData['tags'])) {
        Tag::syncForPost($post->id(), $postData['tags']);
    }

    $status = $postData['status'] === 'published' ? 'منتشرشده' : 'پیش‌نویس';
    echo "  ✓ پست {$status}: {$post->title()}\n";

    // افزایش view برای پست‌های منتشرشده
    if ($post->isPublished()) {
        $views = rand(10, 200);
        for ($i = 0; $i < $views; $i++) {
            $post->incrementViews();
        }
    }
}

// === ۴) نظرات ===
$publishedPost = Post::findPublishedBySlug('what-is-mvc-architecture');
if ($publishedPost !== null) {
    Comment::createForPost((int) $publishedPost['id'], [
        'author_name' => 'علی رضایی',
        'author_email' => 'ali@example.com',
        'content' => 'مقاله بسیار مفیدی بود، ممنون! espeically قسمت جداسازی مسئولیت‌ها.',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0',
    ], $autoApprove = true);

    Comment::createForPost((int) $publishedPost['id'], [
        'author_name' => 'مریم حسینی',
        'author_email' => 'maryam@example.com',
        'content' => 'من هم موافقم. MVC واقعاً کد را تمیزتر می‌کند.',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0',
    ], $autoApprove = true);

    Comment::createForPost((int) $publishedPost['id'], [
        'author_name' => 'کاربر مهمان',
        'author_email' => 'guest@example.com',
        'content' => 'آیا این الگو برای پروژه‌های خیلی کوچک هم مناسب است؟',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0',
    ], $autoApprove = false);

    echo "  ✓ ۳ نظر ایجاد شد (۲ تأییدشده، ۱ در انتظار)\n";
}

// نظرات روی پست دوم
$phpPost = Post::findPublishedBySlug('php-without-dependencies');
if ($phpPost !== null) {
    Comment::createForPost((int) $phpPost['id'], [
        'author_name' => 'رضا کریمی',
        'author_email' => 'reza@example.com',
        'content' => 'من همین کار را کردم و واقعاً چیزهای زیادی یاد گرفتم!',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0',
    ], $autoApprove = true);
    echo "  ✓ ۱ نظر روی پست PHP ایجاد شد\n";
}

echo "\n=== داده اولیه ایجاد شد ===\n";
echo "حساب مدیر: admin@blog.local / admin123\n";
echo "حساب نویسنده: sara@blog.local / sara1234\n";
echo "\nبرای اجرای دوباره از: php scripts/seed.php --force استفاده کنید.\n";
