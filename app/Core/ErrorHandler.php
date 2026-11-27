<?php

declare(strict_types=1);

/**
 * مدیریت خطای سراسری — بدون افشای جزئیات در production
 *
 * خطاها به ErrorException تبدیل و لاگ می‌شوند؛ پیام خام استثنا فقط
 * در حالت debug نمایش داده می‌شود (و escape می‌شود).
 *
 * @package App\Core
 */

namespace App\Core;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    public function __construct(
        private Logger $logger,
        private bool $debug = false,
    ) {
    }

    public function register(): void
    {
        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
    }

    public function handleError(int $number, string $message, string $file, int $line): bool
    {
        if ((error_reporting() & $number) === 0) {
            return false;
        }
        throw new ErrorException($message, 0, $number, $file, $line);
    }

    public function handleException(Throwable $e): void
    {
        $this->logger->log('error', $e->getMessage(), [
            'type' => $e::class,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        // در CLI mode فقط چاپ کن و exit کن — بدون header
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Fatal error: " . $e->getMessage() . "\n");
            fwrite(STDERR, "  in " . $e->getFile() . ":" . $e->getLine() . "\n");
            if ($this->debug) {
                fwrite(STDERR, $e->getTraceAsString() . "\n");
            }
            exit(1);
        }

        if (!headers_sent()) {
            http_response_code(500);
        }

        // اگر هدرها قبلاً ارسال شده، فقط پیام ساده
        if (headers_sent()) {
            echo $this->debug
                ? self::escape($e->getMessage()) . "\n" . self::escape($e->getTraceAsString())
                : 'خطای داخلی سرور — جزئیات در لاگ ثبت شد';
            return;
        }

        // نمایش صفحه خطای مناسب
        if ($this->debug) {
            header('Content-Type: text/plain; charset=utf-8');
            echo self::escape($e->getMessage()), "\n\n", self::escape($e->getTraceAsString());
        } else {
            // نمایش یک صفحه 500 ساده
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8">'
                . '<title>خطای سرور</title></head><body style="font-family:system-ui;padding:40px">'
                . '<h1>خطای داخلی سرور</h1>'
                . '<p>متأسفیم، خطایی رخ داده است. جزئیات در لاگ ثبت شده است.</p>'
                . '</body></html>';
        }
    }

    public function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array(
            $error['type'],
            [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR],
            true
        )) {
            $this->logger->log('critical', 'Fatal: ' . $error['message'], [
                'file' => $error['file'],
                'line' => $error['line'],
            ]);
        }
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
