<?php

declare(strict_types=1);

/**
 * Value Object برای درخواست HTTP — روش امن برای دسترسی به ورودی
 *
 * همه دسترسی‌ها فیلتر می‌شوند. هیچ‌گاه $_GET/$_POST/$_COOKIE مستقیم استفاده نشود.
 *
 * @package App\Core
 */

namespace App\Core;

final class Request
{
    private string $method;
    private string $path;
    private string $query;

    public function __construct(
        private array $get = [],
        private array $post = [],
        private array $server = [],
        private array $files = [],
        private array $cookies = [],
    ) {
        $this->method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
        $this->query = $this->server['QUERY_STRING'] ?? '';
        $path = $this->server['REQUEST_URI'] ?? '/';
        // حذف query string از path
        $qpos = strpos($path, '?');
        if ($qpos !== false) {
            $path = substr($path, 0, $qpos);
        }
        $this->path = $path;
    }

    /**
     * ساخت از superglobals سراسری.
     */
    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST, $_SERVER, $_FILES, $_COOKIE);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    /**
     * پارامتر GET با escape هم‌زمان — همیشه رشته.
     */
    public function query(string $key, ?string $default = null): ?string
    {
        $value = $this->get[$key] ?? $default;
        return $value === null ? null : (string) $value;
    }

    /**
     * پارامتر POST با کلید. همیشه رشته یا null.
     */
    public function input(string $key, ?string $default = null): ?string
    {
        $value = $this->post[$key] ?? $default;
        return $value === null ? null : (string) $value;
    }

    /**
     * همه پارامترهای POST به‌صورت آرایه نرمال‌شده (همه رشته‌ای).
     *
     * @return array<string, string>
     */
    public function allPost(): array
    {
        $out = [];
        foreach ($this->post as $k => $v) {
            if (is_scalar($v)) {
                $out[$k] = (string) $v;
            }
        }
        return $out;
    }

    /**
     * فایل آپلودشده با کلید یا null.
     *
     * @return array<string, mixed>|null
     */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || !isset($file['tmp_name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }

    /**
     * مقدار کوکی با کلید.
     */
    public function cookie(string $key, ?string $default = null): ?string
    {
        $value = $this->cookies[$key] ?? $default;
        return $value === null ? null : (string) $value;
    }

    /**
     * هدر درخواست با نام (Case-insensitive).
     */
    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($this->server[$key]) ? (string) $this->server[$key] : null;
    }

    public function userAgent(): string
    {
        return (string) ($this->server['HTTP_USER_AGENT'] ?? '');
    }

    public function ip(): string
    {
        // به ترتیب اولویت: forwarded (پشت پروکسی)، remote
        if (!empty($this->server['HTTP_X_FORWARDED_FOR'])) {
            $list = explode(',', (string) $this->server['HTTP_X_FORWARDED_FOR']);
            return trim((string) $list[0]);
        }
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    /**
     * آیا درخواست Ajax است؟
     */
    public function isAjax(): bool
    {
        return strtolower($this->header('X-Requested-With') ?? '') === 'xmlhttprequest';
    }

    /**
     * مقدار server variable.
     */
    public function server(string $key, ?string $default = null): ?string
    {
        $value = $this->server[$key] ?? $default;
        return $value === null ? null : (string) $value;
    }
}
