# بستر deployment با nginx + PHP-FPM

**نویسنده:** Amin Derogar ([@Derogaramin](https://github.com/Derogaramin))
**مخزن:** [php-mvc-blog-zero-dep](https://github.com/Derogaramin/php-mvc-blog-zero-dep)

این پیکربندی برای production توصیه می‌شود. در development از `php -S` استفاده کنید.

## ۱) نصب پیش‌نیازها

```bash
sudo apt install nginx php8.2-fpm php8.2-sqlite3 php8.2-mbstring php8.2-xml
```

## ۲) کپی پروژه

```bash
sudo mkdir -p /var/www/blog
sudo cp -r . /var/www/blog/
sudo chown -R www-data:www-data /var/www/blog
sudo chmod -R 775 /var/www/blog/storage /var/www/blog/database
```

## ۳) تنظیم APP_KEY

```bash
# تولید یک کلید تصادفی ۳۲ کاراکتری
openssl rand -hex 32
# قرار دادن در .env
sudo nano /var/www/blog/.env
# APP_KEY=<the-generated-key>
# APP_DEBUG=false
# APP_ENV=production
```

## ۴) Migration و Seed

```bash
cd /var/www/blog
sudo -u www-data php scripts/migrate.php
sudo -u www-data php scripts/seed.php
```

## ۵) پیکربندی nginx

فایل `/etc/nginx/sites-available/blog`:

```nginx
server {
    listen 80;
    server_name blog.example.com;
    root /var/www/blog/public;
    index index.php;

    charset utf-8;
    client_max_body_size 4M;

    # لاگ
    access_log /var/log/nginx/blog_access.log;
    error_log  /var/log/nginx/blog_error.log;

    # آپلودهای بزرگ‌تر از این حد رد شود
    location ~ \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    # همه درخواست‌ها به index.php
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # اجرای PHP با FPM
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # جلوگیری از دسترسی به فایل‌های حساس
    location ~ /\.(env|git|htaccess) {
        deny all;
    }
    location ~ /(app|config|database|storage|scripts|tests|vendor)/ {
        deny all;
        return 404;
    }

    # هدرهای امنیتی
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header X-XSS-Protection "1; mode=block" always;
}
```

فعال‌سازی:

```bash
sudo ln -s /etc/nginx/sites-available/blog /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

## ۶) فعال‌سازی HTTPS

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d blog.example.com
```

## ۷) بهینه‌سازی PHP-FPM

در `/etc/php/8.2/fpm/php.ini`:

```ini
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 128
opcache.max_accelerated_files = 4000
opcache.revalidate_freq = 60
opcache.validate_timestamps = 1

; production
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log
```

## ۸) Cron برای کارهای تکراری (اختیاری)

```bash
# بکاپ روزانه از دیتابیس
0 3 * * * tar czf /backup/blog-$(date +\%Y\%m\%d).tar.gz /var/www/blog/database/blog.sqlite
```
