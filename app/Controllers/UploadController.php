<?php

declare(strict_types=1);

/**
 * Controller آپلود — آپلود تصاویر با اعتبارسنجی
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;

final class UploadController extends Controller
{
    /**
     * POST /admin/upload/image — آپلود تصویر (برای admin فقط).
     *
     * @param array<string, mixed> $ctx
     */
    public function image(array $ctx): void
    {
        $this->verifyCsrf();

        $file = $this->app->request()->file('file');
        $allowedMimes = array_filter(explode(',', Config::get('ALLOWED_UPLOAD_TYPES', 'image/jpeg,image/png,image/webp')));
        $maxSize = Config::getInt('MAX_UPLOAD_SIZE', 2097152);

        $validator = new Validator([]);
        $validator->file($file, $allowedMimes, $maxSize);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $msg = $errors['file'] ?? 'فایل نامعتبر است.';
            if ($this->app->request()->isAjax()) {
                $this->json(['error' => $msg], 400);
                return;
            }
            Session::flashType('error', $msg);
            $this->redirect('/admin/posts/create');
            return;
        }

        // تولید نام فایل یکتا
        $ext = $this->extensionFromMime((string) $file['type']);
        $filename = date('Y/m/') . bin2hex(random_bytes(8)) . '.' . $ext;

        $uploadDir = $this->app->rootPath() . '/public/uploads';
        $fullPath = $uploadDir . '/' . $filename;
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            if ($this->app->request()->isAjax()) {
                $this->json(['error' => 'خطا در ذخیره فایل.'], 500);
                return;
            }
            Session::flashType('error', 'خطا در ذخیره فایل.');
            $this->redirect('/admin/posts/create');
            return;
        }

        $this->app->logger()->info('Image uploaded', [
            'filename' => $filename,
            'size' => $file['size'],
            'user_id' => Helper::user()?->id(),
        ]);

        $url = '/uploads/' . $filename;
        if ($this->app->request()->isAjax()) {
            $this->json(['url' => $url, 'filename' => basename($filename)], 200);
            return;
        }

        Session::flashType('success', 'تصویر آپلود شد: ' . $url);
        $this->redirect('/admin/posts/create');
    }

    /**
     * تشخیص پسوند فایل از MIME.
     */
    private function extensionFromMime(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'bin',
        };
    }
}
