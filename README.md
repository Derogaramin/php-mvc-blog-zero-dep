# Blog MVC — پروژه وبلاگ حرفه‌ای PHP بدون وابستگی

یک وبلاگ کامل و قابل استفاده در محیط پروداکشن با **معماری MVC خالص** و **صفر وابستگی خارجی** (بدون Composer، بدون فریمورک). الهام‌گرفته از الگوهای مخزن [`andrbi102/php-zero-dep`](https://github.com/andrbi102/php-zero-dep).

## ویژگی‌ها

- معماری MVC خالص با جداسازی مشخص Model / View / Controller
- صفر وابستگی — بدون Composer، بدون فریمورک خارجی
- روتر دست‌نویس بدون regex خطرناک (تطبیق سگمنت‌به‌سگمنت)
- لایه View با escape خودکار (جلوگیری از XSS)
- پایگاه داده SQLite (با wrapper قابل تعویض به MySQL)
- Migrationهای نسخه‌دار با SQL خالص
- احراز هویت با `password_hash` (bcrypt) و نشست امن (HttpOnly + SameSite=Strict)
- توکن CSRF امضاشده با HMAC روی همه فرم‌ها
- اعتبارسنجی ورودی زنجیره‌ای
- پنل مدیریت کامل برای پست‌ها، دسته‌ها و نظرات
- کامنت‌گذاری مهمان با سیستم نظارت (moderation)
- جستجو، صفحه‌بندی، اسلاگ SEO-friendly
- آپلود تصویر با اعتبارسنجی MIME
- لاگ فایل‌محور با ۸ سطح PSR-3 و پاک‌سازی داده حساس
- مدیریت خطای سراسری
- طراحی واکنش‌گرا با CSS خالص
- کاملاً RTL و فارسی

## پیش‌نیازها

- PHP 8.2+ با اکستنشن‌های: `pdo`, `pdo_sqlite` (یا `sqlite3`), `mbstring`, `openssl`
- هیچ وابستگی خارجی دیگر لازم نیست

## نصب

```bash
# ۱) استخراج ZIP
unzip blog-mvc.zip -d blog
cd blog

# ۲) کپی فایل محیط
cp .env.example .env
# ویرایش مقادیر (به‌ویژه APP_KEY)
# برای تولید کلید تصادفی:
php scripts/generate-key.php

# ۳) اجرای migrationها و seed اولیه
php scripts/migrate.php
php scripts/seed.php
```

## اجرا

```bash
# سرور توسعه
php -S 127.0.0.1:8000 -t public

# یا با nginx + PHP-FPM (برای production)
# فایل‌های پیکربندی در docs/deployment
```

سپس مرورگر را به آدرس `http://localhost:8000` ببرید.

## حساب پیش‌فرض مدیر

پس از اجرای `seed.php`:

- ایمیل: `admin@blog.local`
- رمز: `admin123`

**حتماً پس از اولین ورود این رمز را تغییر دهید.**

## ساختار پروژه

```
blog/
├── public/                # نقطه ورود (DocumentRoot)
│   └── index.php          # Front controller
├── app/
│   ├── Core/              # هسته فریمورک (Router, DB, View, ...)
│   ├── Models/            # لایه Model (دسترسی داده)
│   ├── Controllers/       # لایه Controller
│   ├── Middlewares/       # میان‌افزارها (Auth, CSRF, ...)
│   ├── Helpers/           # توابع کمکی
│   └── views/             # قالب‌های View
├── config/                # پیکربندی
├── database/
│   ├── migrations/        # فایل‌های SQL نسخه‌دار
│   └── blog.sqlite        # دیتابیس (runtime)
├── storage/               # لاگ، آپلود، کش
├── scripts/               # اسکریپت‌های CLI
├── tests/                 # تست‌ها
├── assets/                # CSS، JS، تصاویر استاتیک
├── .env.example           # نمونه پیکربندی
└── README.md
```

## معماری MVC

```
Request ──> Router ──> Middleware ──> Controller ──> Model
                                                     │
                                                     ▼
                Response <── View <────────────  Controller
```

- **Model**: فقط داده را می‌خواند/نوشت می‌کند؛ هیچ HTML تولید نمی‌کند.
- **View**: فقط نمایش؛ هرگز کوئری SQL نمی‌زند؛ هر خروجی متغیر با `View::e()` escape می‌شود.
- **Controller**: نازک؛ فقط جریان را هماهنگ می‌کند؛ منطق در Model/Service.

## امنیت

- همه کوئری‌ها Prepared Statement
- همه خروجی‌ها با `htmlspecialchars` escape می‌شوند
- همه فرم‌ها توکن CSRF دارند
- پسوردها با `password_hash` (bcrypt) هش می‌شوند
- نشست با HttpOnly + SameSite=Strict
- آپلود تصویر با اعتبارسنجی MIME و محدودیت اندازه
- خطاها در production جزئیات را افشا نمی‌کنند

## لایسنس

MIT — متن کامل در [LICENSE](LICENSE).
