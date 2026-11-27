<?php

declare(strict_types=1);

/**
 * اسکریپت CLI برای ساخت بکاپ — قابل اجرا از cron
 *
 * اجرا: php scripts/backup.php
 *
 * @package App\Scripts
 */

require __DIR__ . '/../app/Core/Autoloader.php';
$loader = new \App\Core\Autoloader();
$loader->addNamespace('App\\', __DIR__ . '/../app/');
$loader->register();

$root = realpath(__DIR__ . '/..');
$app = \App\Core\App::init($root);
$app->bootstrap();

$backupDir = $root . '/storage/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0775, true);
}

$dbPath = \App\Core\Config::get('DB_PATH', 'database/blog.sqlite');
$fullPath = $root . '/' . $dbPath;
if (!is_file($fullPath)) {
    fwrite(STDERR, "Database file not found: {$fullPath}\n");
    exit(1);
}

$filename = 'backup-' . date('Y-m-d-His') . '.sqlite';
$dest = $backupDir . '/' . $filename;

try {
    $srcPdo = new PDO('sqlite:' . $fullPath);
    $dstPdo = new PDO('sqlite:' . $dest);
    $srcPdo->exec('PRAGMA journal_mode=WAL');
    $dstPdo->exec('PRAGMA journal_mode=WAL');
    $srcPdo->backup($dstPdo);
} catch (Throwable $e) {
    copy($fullPath, $dest);
}

// فشرده‌سازی با gzip
$gzPath = $dest . '.gz';
$data = file_get_contents($dest);
if ($data !== false) {
    $gz = gzopen($gzPath, 'wb9');
    if ($gz !== false) {
        gzwrite($gz, $data);
        gzclose($gz);
        unlink($dest);
        $dest = $gzPath;
        $filename .= '.gz';
    }
}

$size = filesize($dest);
$sizeKb = round($size / 1024);
echo "Backup created: {$filename} ({$sizeKb} KB)\n";
echo "Path: {$dest}\n";
