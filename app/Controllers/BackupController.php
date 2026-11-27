<?php

declare(strict_types=1);

/**
 * Controller بکاپ دیتابیس — دانلود یا لیست بکاپ‌ها
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Helpers\Helper;

final class BackupController extends Controller
{
    private string $backupDir;

    public function __construct()
    {
        parent::__construct();
        $this->backupDir = $this->app->rootPath() . '/storage/backups';
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0775, true);
        }
    }

    /**
     * GET /admin/backup — لیست بکاپ‌ها.
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        $backups = [];
        $files = glob($this->backupDir . '/*.sqlite') ?: [];
        rsort($files);
        foreach ($files as $file) {
            $backups[] = [
                'name' => basename($file),
                'size' => filesize($file),
                'date' => filemtime($file),
            ];
        }

        $this->view('admin/backup/index', [
            'title' => 'بکاپ دیتابیس',
            'backups' => $backups,
        ], 'layouts/admin');
    }

    /**
     * POST /admin/backup/create — ساخت بکاپ جدید.
     *
     * @param array<string, mixed> $ctx
     */
    public function create(array $ctx): void
    {
        $this->verifyCsrf();

        $dbPath = Config::get('DB_PATH', 'database/blog.sqlite');
        $fullPath = $this->app->rootPath() . '/' . $dbPath;
        if (!is_file($fullPath)) {
            \App\Core\Session::flashType('error', 'فایل دیتابیس یافت نشد.');
            $this->redirect('/admin/backup');
            return;
        }

        $filename = 'backup-' . date('Y-m-d-His') . '.sqlite';
        $dest = $this->backupDir . '/' . $filename;

        // استفاده از SQLite backup API برای snapshot صحیح
        try {
            $srcPdo = new \PDO('sqlite:' . $fullPath);
            $dstPdo = new \PDO('sqlite:' . $dest);
            $srcPdo->exec('PRAGMA journal_mode=WAL');
            $dstPdo->exec('PRAGMA journal_mode=WAL');
            $srcPdo->backup($dstPdo);
        } catch (\Throwable $e) {
            // fallback: copy فایل
            copy($fullPath, $dest);
        }

        // فشرده‌سازی با gzip (اختیاری)
        $gzPath = $dest . '.gz';
        $data = file_get_contents($dest);
        if ($data !== false) {
            $gz = gzopen($gzPath, 'wb9');
            if ($gz !== false) {
                gzwrite($gz, $data);
                gzclose($gz);
                unlink($dest); // حذف نسخه غیر فشرده
                $dest = $gzPath;
                $filename .= '.gz';
            }
        }

        $this->app->logger()->info('Backup created', [
            'filename' => $filename,
            'size' => filesize($dest),
        ]);

        \App\Core\Session::flashType('success', "بکاپ «{$filename}» ایجاد شد.");
        $this->redirect('/admin/backup');
    }

    /**
     * GET /admin/backup/{name}/download — دانلود بکاپ.
     *
     * @param array<string, mixed> $ctx
     */
    public function download(array $ctx): void
    {
        $name = $this->param($ctx, 'name', '');
        if ($name === '') {
            $this->redirect('/admin/backup');
            return;
        }

        // جلوگیری از path traversal
        $safeName = basename($name);
        $file = $this->backupDir . '/' . $safeName;
        if (!is_file($file)) {
            \App\Core\Session::flashType('error', 'فایل بکاپ یافت نشد.');
            $this->redirect('/admin/backup');
            return;
        }

        $this->app->logger()->info('Backup downloaded', ['filename' => $safeName]);

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: no-cache');
        readfile($file);
        exit;
    }

    /**
     * POST /admin/backup/{name}/delete — حذف بکاپ.
     *
     * @param array<string, mixed> $ctx
     */
    public function delete(array $ctx): void
    {
        $this->verifyCsrf();

        $name = $this->param($ctx, 'name', '');
        if ($name === '') {
            $this->redirect('/admin/backup');
            return;
        }

        $safeName = basename($name);
        $file = $this->backupDir . '/' . $safeName;
        if (is_file($file)) {
            unlink($file);
            $this->app->logger()->info('Backup deleted', ['filename' => $safeName]);
            \App\Core\Session::flashType('success', 'بکاپ حذف شد.');
        }
        $this->redirect('/admin/backup');
    }
}
