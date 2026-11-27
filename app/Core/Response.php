<?php

declare(strict_types=1);

/**
 * Value Object برای پاسخ HTTP — کپسوله کردن headerها و body
 *
 * @package App\Core
 */

namespace App\Core;

final class Response
{
    private int $status = 200;
    /** @var array<string, string> */
    private array $headers = [];

    public function setStatus(int $code): self
    {
        $this->status = $code;
        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * هدر امنیتی پیش‌فرض برای production.
     */
    public function securityHeaders(): self
    {
        $this->headers['X-Content-Type-Options'] = 'nosniff';
        $this->headers['X-Frame-Options'] = 'SAMEORIGIN';
        $this->headers['Referrer-Policy'] = 'strict-origin-when-cross-origin';
        $this->headers['X-XSS-Protection'] = '1; mode=block';
        // CSP اجازه می‌دهد به inline script/style برای سادگی؛ در production واقعی
        // باید با nonce بازنویسی شود.
        $this->headers['Content-Security-Policy'] = "default-src 'self'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: blob:; "
            . "font-src 'self' data:; "
            . "script-src 'self' 'unsafe-inline'; "
            . "object-src 'none'; base-uri 'self'";
        return $this;
    }

    public function noCache(): self
    {
        $this->headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0';
        $this->headers['Pragma'] = 'no-cache';
        return $this;
    }

    /**
     * هدرها را ارسال می‌کند (یک‌بار).
     */
    public function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
    }

    /**
     * ارسال body و خروج. اگر body خالی باشد، فقط هدرها ارسال می‌شوند.
     *
     * @return never
     */
    public function send(string $body = ''): void
    {
        $this->sendHeaders();
        if ($body !== '') {
            echo $body;
        }
        exit;
    }

    /**
     * redirect با کد مناسب (302 پیش‌فرض، 301 برای دائمی).
     *
     * @return never
     */
    public function redirect(string $url, int $code = 302): void
    {
        $this->status = $code;
        $this->headers['Location'] = $url;
        $this->sendHeaders();
        exit;
    }

    /**
     * پاسخ JSON.
     *
     * @param array<string, mixed>|list<mixed> $data
     * @return never
     */
    public function json(array $data, int $code = 200): void
    {
        $this->status = $code;
        $this->headers['Content-Type'] = 'application/json; charset=utf-8';
        $this->send(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
