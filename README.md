# Blog MVC — پروژه وبلاگ حرفه‌ای PHP بدون وابستگی

یک وبلاگ کامل و قابل استفاده در محیط پروداکشن با **معماری MVC خالص** و **صفر وابستگی خارجی** (بدون Composer، بدون فریمورک). الهام‌گرفته از الگوهای مخزن [`andrbi102/php-zero-dep`](https://github.com/andrbi102/php-zero-dep).

## ویژگی‌ها

### معماری و هسته
- معماری MVC خالص با جداسازی مشخص Model / View / Controller
- صفر وابستگی — بدون Composer، بدون فریمورک خارجی
- اتولودر PSR-4 دست‌نویس
- روتر دست‌نویس بدون regex خطرناک (تطبیق سگمنت‌به‌سگمنت)
- لایه View با escape خودکار (جلوگیری از XSS)
- Wrapper دیتابیس PDO با تشخیص گویش (SQLite + MySQL)
- Migrationهای نسخه‌دار با SQL خالص
- لاگ فایل‌محور با ۸ سطح PSR-3 و پاک‌سازی داده حساس
- مدیریت خطای سراسری با تشخیص CLI/Web
- Markdown parser دست‌نویس (headings، bold، italic، code blocks، lists، quotes، links)
- تبدیل تاریخ میلادی به شمسی (Jalali)

### احراز هویت و امنیت
- احراز هویت با `password_hash` (bcrypt)
- نشست امن (HttpOnly + SameSite=Strict + regeneration on login)
- توکن CSRF امضاشده با HMAC روی همه فرم‌ها
- اعتبارسنجی ورودی زنجیره‌ای
- هدرهای امنیتی (CSP، X-Frame-Options، X-Content-Type-Options، Referrer-Policy)
- آپلود تصویر با اعتبارسنجی MIME و محدودیت اندازه
- Password show/hide toggle در فرم‌ها

### امکانات وبلاگ
- پنل مدیریت کامل برای پست‌ها، دسته‌ها و نظرات
- کامنت‌گذاری مهمان با سیستم نظارت (moderation)
- **نظرات nested (تlooded)** — امکان پاسخ به نظرات دیگران
- جستجو در پست‌ها با LIKE
- صفحه‌بندی هوشمند (با ellipsis)
- اسلاگ SEO-friendly با تشخیص تصادم
- **Table of Contents** خودکار برای پست‌ها (از روی H2/H3)
- پست‌های مرتبط
- پست‌های محبوب
- شمارنده بازدید atomic
- **آرشیو ماهانه** پست‌ها
- **صفحه تماس با ما** با ذخیره در دیتابیس
- **خبرنامه** — عضویت و لغو عضویت ایمیل
- **پروفایل کاربری** — ویرایش نام، بیو، تغییر رمز
- **مدیریت کاربران** در پنل admin (با نقش‌های admin/author/user)
- **آپلود تصویر شاخص** با drag-and-drop در ویرایشگر پست
- **بکاپ دیتابیس** — ساخت، دانلود، حذف با gzip فشرده‌سازی
- **RSS Feed** (/rss.xml) برای آخرین پست‌ها
- **Sitemap** (/sitemap.xml) برای موتورهای جستجو
- **robots.txt** با قواعد مناسب
- **SEO meta tags** — Open Graph، Twitter Card، canonical
- **Dark Mode** با toggle و ذخیره در localStorage
- **Reading progress bar** در صفحات پست
- **Breadcrumb navigation**
- **اشتراک‌گذاری** پست‌ها (Twitter، Facebook، copy link)
- طراحی واکنش‌گرا (Responsive) با CSS خالص
- **Print stylesheet**
- کاملاً RTL و فارسی با اعداد فارسی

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
php scripts/serve.sh
# یا
php -S 127.0.0.1:8000 -t public public/router.php

# برای production از nginx + PHP-FPM استفاده کنید
# راهنما در docs/deployment.md
```

سپس مرورگر را به آدرس `http://localhost:8000` ببرید.

## حساب پیش‌فرض مدیر

پس از اجرای `seed.php`:

- ایمیل: `admin@blog.local`
- رمز: `admin123`

**حتماً پس از اولین ورود این رمز را تغییر دهید** (از صفحه Profile).

## ساختار پروژه

```
blog/
├── public/                # نقطه ورود (DocumentRoot)
│   ├── index.php          # Front controller
│   ├── router.php         # Dev-server router
│   ├── .htaccess          # Apache config
│   └── assets/            # CSS، JS، تصاویر استاتیک
│       ├── css/
│       │   ├── style.css  # استایل عمومی
│       │   └── admin.css  # استایل پنل مدیریت
│       └── js/
│           ├── app.js     # JS عمومی (theme، search، password toggle، ...)
│           └── admin.js   # JS مدیریت (image upload، sidebar، ...)
├── app/
│   ├── Core/              # هسته فریمورک (۱۴ کلاس)
│   ├── Models/            # لایه Model (User, Post, Category, Tag, Comment)
│   ├── Controllers/       # لایه Controller (۱۱ کنترلر)
│   ├── Middlewares/       # میان‌افزارها (Auth, CSRF)
│   ├── Helpers/           # Helper + JalaliDate
│   └── views/             # ۲۷+ قالب View
├── database/
│   ├── migrations/        # ۷ فایل SQL نسخه‌دار
│   └── blog.sqlite        # دیتابیس (runtime)
├── storage/
│   ├── logs/              # لاگ‌های برنامه
│   ├── uploads/           # آپلودهای کاربران
│   ├── backups/           # بکاپ‌های دیتابیس
│   └── cache/             # کش
├── scripts/               # migrate، seed، backup، generate-key، serve
├── tests/                 # unit tests بدون PHPUnit
├── docs/                  # architecture.md، deployment.md
├── .env.example
├── composer.json
├── CHANGELOG.md
├── LICENSE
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
- آپلود تصویر با اعتبارسنجی MIME با `finfo`
- خطاها در production جزئیات را افشا نمی‌کنند
- robots.txt و nginx config دسترسی به فایل‌های حساس را بسته‌اند

## تست‌ها

```bash
# اجرای ۴۱ تست (بدون نیاز به PHPUnit)
php tests/run.php
```

## ویژگی‌های UI/UX

- **Dark Mode** با toggle در هدر (با ذخیره در localStorage و تشخیص system preference)
- **Reading progress bar** در صفحات پست
- **Mobile-first responsive** با breakpoints در 480/768/1024px
- **Search collapsible** در موبایل
- **Password show/hide** در همه فرم‌های ورود
- **Smooth scroll** برای anchor links
- **Auto-dismiss flash messages** (به‌جز errors)
- **Drag-and-drop image upload** در ویرایشگر پست
- **Auto-resize textareas** با `data-autoresize`
- **Keyboard shortcuts**: `/` برای تمرکز روی جستجو، `Esc` برای بستن
- **Print stylesheet** برای صفحات پست

## لایسنس

MIT — متن کامل در [LICENSE](LICENSE).
