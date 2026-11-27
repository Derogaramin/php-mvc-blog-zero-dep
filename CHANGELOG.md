# Changelog

تمام تغییرات قابل‌توجه این پروژه در این فایل ثبت می‌شود.
الگوی [Keep a Changelog](https://keepachangelog.com/) و نسخه‌بندی [SemVer](https://semver.org/).

مخزن رسمی: [https://github.com/Derogaramin/php-mvc-blog-zero-dep](https://github.com/Derogaramin/php-mvc-blog-zero-dep)
نویسنده: **Amin Derogar** ([@Derogaramin](https://github.com/Derogaramin))

## [1.1.0] — 2026-11-27

### Added
- Markdown parser دست‌نویس با پشتیبانی از headings، bold، italic،
  code blocks، inline code، lists، blockquotes، links، hr
- تبدیل تاریخ میلادی به شمسی (Jalali) با اعداد فارسی
- **Dark Mode** با toggle در هدر و ذخیره در localStorage
- **Table of Contents** خودکار برای پست‌ها (از روی H2/H3)
- **ProfileController** — ویرایش نام/بیو و تغییر رمز
- **AdminUserController** — مدیریت کامل کاربران (CRUD + role management)
- **FeedController** — RSS feed، sitemap.xml، robots.txt
- **NewsletterController** — عضویت و لغو عضویت ایمیل
- **BackupController** — بکاپ دیتابیس با gzip فشرده‌سازی
- **UploadController** — آپلود تصویر با drag-and-drop
- **ArchiveController** — آرشیو ماهانه پست‌ها
- **ContactController** — فرم تماس با ما
- نظرات nested (تlooded) با امکان پاسخ
- Breadcrumb navigation
- SEO meta tags (Open Graph، Twitter Card، canonical)
- Reading progress bar در صفحات پست
- Print stylesheet
- Tag cloud widget در سایدبار
- Newsletter widget در سایدبار
- صفحه‌بندی هوشمند با ellipsis
- Password show/hide toggle در فرم‌ها
- Mobile search collapsible
- SVG favicon inline
- Skip-to-content link برای screen readers
- Focus-visible outlines برای keyboard navigation
- اسکریپت generate-key.php برای تولید APP_KEY
- اسکریپت backup.php CLI برای cron jobs
- Migration 006: parent_id برای nested comments، جدول newsletter_subscribers
- Migration 007: جدول contact_messages

### Fixed
- Markdown ordered list درست رندر می‌شود (ادغام بلوک‌های متوالی)
- Dark mode text-muted contrast بهبود یافت (#94a3b8 → #cbd5e1)
- Admin layout grid با fixed sidebar تداخل داشت (width=0 bug)
  - حذف display:grid از .admin-layout
- ErrorHandler در CLI mode به STDERR می‌نویسد به جای تلاش برای HTTP response
- Category::all() در views به‌جای استفاده به‌عنوان آرایه، به allWithCounts() تغییر یافت

### Changed
- استایل عمومی به‌طور کامل بازنویسی شد با سیستم متغیر CSS گسترده
- Admin CSS با dark mode و بهبود کارت‌های آمار
- Layout اصلی با theme toggle، mobile search، SEO meta tags
- JavaScript به‌صورت module سازماندهی شد (Blog و BlogAdmin)
- تمام اعداد در UI به فارسی تبدیل شدند
- تاریخ‌ها به شمسی تبدیل شدند

## [1.0.0] — 2026-11-27

### Added
- معماری MVC خالص با جداسازی مشخص Model/View/Controller
- صفر وابستگی خارجی — بدون Composer، بدون فریمورک
- Autoloader دست‌نویس PSR-4
- روتر دست‌نویس بدون regex خطرناک (تطبیق سگمنت‌به‌سگمنت)
- لایه View با escape خودکار (جلوگیری از XSS)
- Wrapper دیتابیس PDO با تشخیص گویش (SQLite + MySQL)
- Migrationهای نسخه‌دار با SQL خالص
- احراز هویت با `password_hash` (bcrypt)
- نشست امن (HttpOnly + SameSite=Strict + regeneration on login)
- توکن CSRF امزاشده با HMAC-SHA256
- اعتبارسنجی ورودی زنجیره‌ای
- پنل مدیریت کامل:
  - داشبورد با آمار
  - CRUD کامل پست‌ها (با برچسب‌گذاری)
  - CRUD کامل دسته‌ها (با parent)
  - Moderation نظرات (تأیید/هرزنامه/حذف)
- کامنت‌گذاری مهمان با سیستم نظارت
- جستجو در پست‌ها
- صفحه‌بندی
- اسلاگ SEO-friendly با تشخیص تصادم
- پست‌های مرتبط
- پست‌های محبوب
- شمارنده بازدید atomic
- لاگ فایل‌محور با ۸ سطح PSR-3 و پاک‌سازی داده حساس
- مدیریت خطای سراسری با CLI/Web mode detection
- هدرهای امنیتی (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy)
- طراحی واکنش‌گرا با CSS خالص
- کاملاً RTL و فارسی
- ۴۱ unit test بدون PHPUnit
- راهنمای deployment با nginx + PHP-FPM و Apache
- اسکریپت seed با داده نمونه (۷ پست، ۵ دسته، ۴ نظر)
