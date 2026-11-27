# Changelog

تمام تغییرات قابل‌توجه این پروژه در این فایل ثبت می‌شود.
الگوی [Keep a Changelog](https://keepachangelog.com/) و نسخه‌بندی [SemVer](https://semver.org/).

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
