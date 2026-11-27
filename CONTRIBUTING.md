# Contributing

از مشارکت شما در پروژه **php-mvc-blog-zero-dep** سپاسگزارم!

## راه‌های مشارکت

- 🐛 گزارش باگ در [Issues](https://github.com/Derogaramin/php-mvc-blog-zero-dep/issues)
- ✨ پیشنهاد ویژگی جدید
- 📝 بهبود مستندات
- 🌐 ترجمه به زبان‌های دیگر
- 🔧 رفع باگ یا بهبود کد

## شروع به کار

۱. مخزن را fork کنید:
```bash
git clone https://github.com/Derogaramin/php-mvc-blog-zero-dep.git
cd php-mvc-blog-zero-dep
```

۲. یک branch جدید بسازید:
```bash
git checkout -b feature/your-feature-name
```

۳. تغییرات را اعمال کنید و تست‌ها را اجرا کنید:
```bash
php tests/run.php
```

۴. کامیت‌های اتمیک بسازید:
```bash
git add .
git commit -m "feat(scope): description of your change"
```

۵. به fork خود push کنید و Pull Request بسازید.

## قواعد کامیت

این پروژه از الگوی **Conventional Commits** پیروی می‌کند:

- `feat(scope):` ویژگی جدید
- `fix(scope):` رفع باگ
- `docs:` تغییر مستندات
- `style:` تغییرات استایل (بدون تغییر منطق)
- `refactor:` بازنویسی کد (بدون تغییر رفتار)
- `test:` افزودن یا اصلاح تست
- `chore:` کارهای نگهداری

**مثال:**
```
feat(admin): add user management with role assignment
fix(markdown): merge consecutive list blocks for correct numbering
docs: update README with new features
```

## قواعد کدنویسی

- **PSR-4**: ساختار namespace و autoloader
- **PSR-12**: سبک کدنویسی
- **Strict types**: همه فایل‌ها با `declare(strict_types=1);` شروع می‌شوند
- **Type hints**: همه متدها type hint دارند
- **Doc blocks**: متدهای public مستندسازی شده‌اند
- **امنیت اول**: هیچ‌گاه به ورودی کاربر اعتماد نکنید

## تست‌ها

قبل از ارسال PR، اطمینان حاصل کنید که همه تست‌ها پاس می‌شوند:

```bash
php tests/run.php
```

همچنین سرور را اجرا کنید و عملکرد برنامه را به‌صورت دستی تست کنید:

```bash
php scripts/serve.sh
```

## ساختار کامیت اتمیک

هر کامیت باید:
- **یک کار** انجام دهد (نه چند تغییر نامرتبط)
- **خودکفا** باشد (پروژه بعد از هر کامیت قابل اجرا باشد)
- **پیام معنادار** داشته باشد

## لایسنس

با ارسال PR، شما موافقت می‌کنید که کد شما تحت [مجوز MIT](LICENSE) منتشر شود.

---

سپاس از مشارکت شما!

— **Amin Derogar** ([@Derogaramin](https://github.com/Derogaramin))
