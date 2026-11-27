# معماری پروژه

**نویسنده:** Amin Derogar ([@Derogaramin](https://github.com/Derogaramin))
**مخزن:** [php-mvc-blog-zero-dep](https://github.com/Derogaramin/php-mvc-blog-zero-dep)
**نسخه:** 1.1.0

## نمای کلی

این پروژه با معماری **MVC خالص** و **بدون هیچ وابستگی خارجی** ساخته شده است. تمام کد فریمورک به‌صورت دستی پیاده‌سازی شده است.

## لایه‌ها

```
Request ──> Router ──> Middleware ──> Controller ──> Model
                                                     │
                                                     ▼
                Response <── View <────────────  Controller
```

### Model

- فقط داده را می‌خواند/نوشت می‌کند
- با Database (PDO) حرف می‌زند
- هیچ HTML تولید نمی‌کند
- منطق کسب‌وکار را در خود دارد
- مثال: `Post::findPublishedBySlug()`, `User::attemptLogin()`

### View

- فقط داده‌ای که از Controller می‌گیرد را نمایش می‌دهد
- هرگز کوئری SQL نمی‌زند
- هر خروجی متغیر با `View::e()` (یا `Helper::e()`) escape می‌شود — جلوگیری از XSS
- قالب‌های PHP خالص با `extract()` برای متغیرها
- مثال: `app/views/posts/show.php`

### Controller

- نازک — فقط جریان را هماهنگ می‌کند
- منطق واقعی در Model قرار دارد
- هرگز HTML خام تولید نمی‌کند
- ورودی‌ها را فیلتر و اعتبارسنجی می‌کند
- مثال: `PostController::show()`, `AdminPostController::store()`

## ساختار پوشه‌ها

```
blog/
├── public/                # DocumentRoot (تنها پوشه قابل دسترس عمومی)
│   ├── index.php          # Front controller
│   ├── router.php         # Dev-server router
│   └── assets/            # CSS, JS, تصاویر استاتیک
│       ├── css/
│       │   ├── style.css  # استایل عمومی
│       │   └── admin.css  # استایل پنل مدیریت
│       └── js/
│           ├── app.js     # JS عمومی
│           └── admin.js   # JS مدیریت
├── app/
│   ├── Core/              # هسته فریمورک
│   │   ├── App.php        # Service container + bootstrap
│   │   ├── Autoloader.php # PSR-4 manual loader
│   │   ├── Config.php     # .env loader
│   │   ├── Database.php   # PDO wrapper
│   │   ├── Router.php     # Segment-based router
│   │   ├── Request.php    # HTTP request value object
│   │   ├── Response.php   # HTTP response with security headers
│   │   ├── View.php       # Template renderer with auto-escape
│   │   ├── Session.php    # Secure session manager
│   │   ├── Csrf.php       # HMAC-signed CSRF tokens
│   │   ├── Validator.php  # Chainable input validator
│   │   ├── Logger.php     # PSR-3 file logger
│   │   ├── ErrorHandler.php # Global error handler
│   │   └── Migrator.php   # SQL migration runner
│   ├── Models/            # لایه Model (ActiveRecord-style)
│   │   ├── Model.php      # Base abstract model
│   │   ├── User.php       # کاربر + احراز هویت
│   │   ├── Post.php       # پست وبلاگ
│   │   ├── Category.php   # دسته‌بندی
│   │   ├── Tag.php        # برچسب
│   │   └── Comment.php    # نظر
│   ├── Controllers/       # لایه Controller
│   │   ├── Controller.php # Base
│   │   ├── HomeController.php
│   │   ├── PostController.php # Public-facing
│   │   ├── AuthController.php # Login/Register/Logout
│   │   ├── AdminController.php # Dashboard
│   │   ├── AdminPostController.php
│   │   ├── AdminCategoryController.php
│   │   └── AdminCommentController.php
│   ├── Middlewares/
│   │   ├── AuthMiddleware.php # requireLogin/requireAdmin
│   │   └── CsrfMiddleware.php # POST/PUT/DELETE protection
│   ├── Helpers/
│   │   └── Helper.php     # توابع کمکی سراسری
│   ├── views/             # قالب‌های View
│   │   ├── layouts/       # layouts
│   │   │   ├── public.php
│   │   │   └── admin.php
│   │   ├── home/
│   │   │   ├── index.php
│   │   │   └── about.php
│   │   ├── posts/
│   │   │   ├── index.php
│   │   │   ├── show.php
│   │   │   ├── category.php
│   │   │   ├── tag.php
│   │   │   ├── author.php
│   │   │   └── search.php
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   └── register.php
│   │   ├── admin/
│   │   │   ├── dashboard.php
│   │   │   ├── posts/
│   │   │   │   ├── index.php
│   │   │   │   └── form.php
│   │   │   ├── categories/
│   │   │   │   ├── index.php
│   │   │   │   └── form.php
│   │   │   └── comments/
│   │   │       └── index.php
│   │   └── errors/
│   │       └── 404.php
│   └── routes.php        # تعریف مسیرها
├── config/               # پیکربندی (در آینده)
├── database/
│   ├── migrations/        # فایل‌های SQL نسخه‌دار
│   │   ├── 001_create_users.sql
│   │   ├── 002_create_categories.sql
│   │   ├── 003_create_posts.sql
│   │   ├── 004_create_comments.sql
│   │   └── 005_create_tags.sql
│   └── blog.sqlite        # دیتابیس (runtime، در .gitignore)
├── storage/
│   ├── logs/              # لاگ‌های برنامه
│   ├── uploads/           # آپلودهای کاربران
│   └── cache/             # کش (در آینده)
├── scripts/
│   ├── migrate.php        # اعمال migrationها
│   ├── seed.php           # پر کردن دیتابیس با داده اولیه
│   └── serve.sh           # سرور توسعه
├── tests/
│   └── run.php            # Unit tests (بدون PHPUnit)
├── docs/
│   ├── architecture.md    # این فایل
│   └── deployment.md      # راهنمای production
├── .env.example           # نمونه پیکربندی
├── .gitignore
├── composer.json          # Metadata (بدون وابستگی real)
├── LICENSE
└── README.md
```

## جریان درخواست

۱. درخواست به `public/index.php` می‌رسد (با nginx یا apache rewrite).

۲. `Autoloader` بارگذاری می‌شود و namespace `App\\` را به پوشه `app/` نگاشت می‌کند.

۳. `App::init()` و `bootstrap()` اجرا می‌شوند:
   - `Config::load()` فایل `.env` را می‌خواند
   - `Database` با PDO به SQLite وصل می‌شود (WAL mode + foreign keys)
   - `Logger`, `ErrorHandler`, `View`, `Router`, `Request` ثبت می‌شوند
   - `ErrorHandler::register()` هندلرهای خطای سراسری را فعال می‌کند

۴. `routes.php` بارگذاری می‌شود و همه مسیرها را ثبت می‌کند.

۵. `App::run()`:
   - `Session::start()` با کوکی امن (HttpOnly + SameSite=Strict)
   - متغیرهای سراسری به View `share` می‌شوند (request, flash, csrf, app)
   - یک `not_found_handler` سفارشی برای 404 ثبت می‌شود
   - `Router::dispatch()` مسیر مطابق را پیدا و اجرا می‌کند

۶. Middleware ها (CSRF برای POST/PUT/DELETE, Auth برای مسیرهای admin) اجرا می‌شوند.

۷. Controller متد مناسب را فراخوانی می‌کند، با Model حرف می‌زند، و View را رندر می‌کند.

۸. Response با هدرهای امنیتی (CSP, X-Frame-Options, etc.) ارسال می‌شود.

## الگوهای طراحی استفاده‌شده

- **MVC**: جداسازی Model/View/Controller
- **ActiveRecord**: Model base با `find()`, `save()`, `delete()`
- **Singleton**: `App::instance()` برای service container
- **Front Controller**: تک نقطه ورود (`public/index.php`)
- **Middleware Pipeline**: زنجیره با onion-style nesting
- **Factory**: `Database::fromConfig()`, `Request::fromGlobals()`
- **Strategy**: Multiple database drivers (SQLite, MySQL)
- **Value Object**: `Request` و `Response` به‌عنوان value object

## امنیت

- **SQL Injection**: همه کوئری‌ها Prepared Statement
- **XSS**: همه خروجی‌ها با `htmlspecialchars` escape می‌شوند
- **CSRF**: همه فرم‌های POST/PUT/DELETE توکن HMAC دارند
- **Password Hashing**: با `password_hash` (bcrypt)
- **Session Security**: HttpOnly + SameSite=Strict + regeneration on login
- **Path Traversal**: در `View::resolve()` جلوگیری می‌شود
- **File Upload**: با `finfo` بررسی MIME نه پسوند فایل
- **Error Handling**: جزئیات خطا در production افشا نمی‌شود
- **Security Headers**: CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy
