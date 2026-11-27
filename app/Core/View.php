<?php

declare(strict_types=1);

/**
 * لایه View با escape خودکار در helper
 *
 * قاعده: هر خروجی متغیر از View با e() رندر می‌شود —
 * htmlspecialchars(..., ENT_QUOTES, 'UTF-8').
 *
 * پشتیبانی از:
 * - layoutهای جدا (header/footer)
 * - بخش‌های قابل‌گسترش (section/start/end)
 * - متغیرهای سراسری (مثلاً user فعلی، flash)
 * - فیلدهای امن (CSRF، url)
 *
 * @package App\Core
 */

namespace App\Core;

final class View
{
    /** @var array<string, mixed> متغیرهای سراسری در دسترس همه قالب‌ها */
    private static array $shared = [];

    private string $dir;

    /** @var array<string, string> بخش‌های تعریف‌شده در قالب فعلی */
    private array $sections = [];

    /** @var list<string> پشته بخش‌های در حال ساخته شدن */
    private array $sectionStack = [];

    public function __construct(string $dir)
    {
        $this->dir = rtrim($dir, '/\\');
    }

    /**
     * متغیر سراسری که در همه قالب‌ها در دسترس است.
     */
    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * رندر قالب با داده‌ها.
     *
     * @param array<string, mixed> $data متغیرهایی که در قالب در دسترس‌اند
     */
    public function render(string $template, array $data = []): string
    {
        $file = $this->resolve($template);
        $data = array_merge(self::$shared, $data, [
            'view' => $this,
            '__section_output' => null,
        ]);
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string) ob_get_clean();
    }

    /**
     * رندر قالب درون layout.
     *
     * @param array<string, mixed> $data
     */
    public function renderWithLayout(string $layout, string $template, array $data = []): string
    {
        // اول قالب محتوا را رندر می‌کنیم و بخش‌های آن را جمع می‌کنیم
        $content = $this->render($template, $data);
        if (!isset($this->sections['content'])) {
            $this->sections['content'] = $content;
        }
        // حالا layout را رندر می‌کنیم
        return $this->render($layout, $data);
    }

    /**
     * شروع یک بخش در قالب فرزند.
     */
    public function start(string $name): void
    {
        $this->sectionStack[] = $name;
        ob_start();
    }

    /**
     * پایان بخش — محتوای بافر شده را در sections ذخیره می‌کند.
     */
    public function end(): void
    {
        if ($this->sectionStack === []) {
            throw new \RuntimeException('View::end() called without matching start()');
        }
        $name = array_pop($this->sectionStack);
        $this->sections[$name] = (string) ob_get_clean();
    }

    /**
     * درج محتوای یک بخش (در layout).
     */
    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /**
     * بررسی اینکه آیا بخش تعریف شده.
     */
    public function hasSection(string $name): bool
    {
        return isset($this->sections[$name]);
    }

    /**
     * escape — تنها راه مجاز چاپ داده متغیر در قالب.
     */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * escape و نگهداری خطوط جدید به‌صورت <br>.
     */
    public static function nl2br(mixed $value): string
    {
        return nl2br(self::e($value));
    }

    /**
     * نمایش خلاصه متن با طول محدود (truncate). HTML escape می‌شود.
     */
    public static function excerpt(mixed $value, int $length = 200): string
    {
        $text = strip_tags((string) $value);
        if (mb_strlen($text) <= $length) {
            return self::e($text);
        }
        return self::e(mb_substr($text, 0, $length) . '…');
    }

    /**
     * تبدیل تاریخ به فرمت خوانا فارسی/انگلیسی.
     */
    public static function date(mixed $value, string $format = 'Y-m-d H:i'): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
        return $ts === false ? '' : self::e(date($format, $ts));
    }

    /**
     * تعیین مسیر فایل قالب با جلوگیری از path traversal.
     */
    private function resolve(string $template): string
    {
        // حذف .. برای جلوگیری از path traversal
        $safe = str_replace(['..', '\\'], '', $template);
        $file = $this->dir . '/' . $safe . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template not found: {$template}");
        }
        return $file;
    }
}
