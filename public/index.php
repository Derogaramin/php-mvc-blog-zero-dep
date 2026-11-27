<?php

declare(strict_types=1);

/**
 * Front Controller — تنها نقطه ورود برنامه
 *
 * همه درخواست‌ها از اینجا عبور می‌کنند: بارگذاری autoloader،
 * bootstrap برنامه، ثبت مسیرها، dispatch.
 *
 * در production با nginx + PHP-FPM، این فایل به‌وسیله rewrite rule
 * در nginx فراخوانی می‌شود. در توسعه با `php -S` کار می‌کند.
 *
 * @package App
 */

// مسیر ریشه پروژه (یک پوشه بالاتر از public/)
$projectRoot = dirname(__DIR__);

// بارگذاری autoloader
require $projectRoot . '/app/Core/Autoloader.php';

$loader = new \App\Core\Autoloader();
$loader->addNamespace('App\\', $projectRoot . '/app/');
$loader->register();

// بارگذاری helper به‌صورت سراسری (توابع static از طریق App\Helpers\Helper)
// نیازی به require مستقیم نیست چون Autoloader آن را پیدا می‌کند.

// راه‌اندازی برنامه
$app = \App\Core\App::init($projectRoot);
$app->bootstrap();

// ثبت مسیرها
$router = $app->router();
require $projectRoot . '/app/routes.php';

// اجرای برنامه
$app->run();
