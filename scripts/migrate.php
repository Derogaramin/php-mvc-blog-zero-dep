<?php

declare(strict_types=1);

/**
 * اسکریپت اجرای Migration — قابل اجرا از CLI
 *
 * استفاده:
 *   php scripts/migrate.php            # اعمال migrationهای در انتظار
 *   php scripts/migrate.php --status   # فقط نمایش وضعیت
 *   php scripts/migrate.php --fresh    # حذف دیتابیس و اجرای همه migrationها از نو
 *
 * @package App\Scripts
 */

use App\Core\App;
use App\Core\Config;
use App\Core\Database;
use App\Core\Migrator;

// بارگذاری Autoloader
require __DIR__ . '/../app/Core/Autoloader.php';
$loader = new \App\Core\Autoloader();
$loader->addNamespace('App\\', __DIR__ . '/../app/');
$loader->register();

$root = realpath(__DIR__ . '/..');
Config::load($root . '/.env');

$db = Database::fromConfig($root);
$migrator = new Migrator($db, $root . '/database/migrations');

$action = $argv[1] ?? 'run';

if ($action === '--status') {
    $status = $migrator->status();
    echo "وضعیت Migration:\n";
    echo "  کل: {$status['total']}\n";
    echo "  اعمال‌شده: {$status['applied']}\n";
    echo "  در انتظار: {$status['pending']}\n";
    if ($status['list'] !== []) {
        echo "  فایل‌های در انتظار:\n";
        foreach ($status['list'] as $name) {
            echo "    - {$name}\n";
        }
    }
    exit(0);
}

if ($action === '--fresh') {
    // هشدار: این عمل دیتابیس را پاک می‌کند
    if ($db->isSqlite()) {
        $path = Config::get('DB_PATH', 'database/blog.sqlite');
        $fullPath = $root . '/' . $path;
        echo "حذف دیتابیس: {$fullPath}\n";
        // بستن اتصال قبل از حذف فایل
        unset($db);
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
        // بازسازی اتصال
        $db = Database::fromConfig($root);
        $migrator = new Migrator($db, $root . '/database/migrations');
    } else {
        fwrite(STDERR, "Fresh not supported for non-sqlite databases\n");
        exit(1);
    }
}

echo "در حال اجرای migrationها...\n";
$applied = $migrator->migrate();
if ($applied === []) {
    echo "هیچ migration جدیدی وجود ندارد.\n";
} else {
    foreach ($applied as $name) {
        echo "  اعمال شد: {$name}\n";
    }
    echo "تعداد " . count($applied) . " migration اعمال شد.\n";
}
