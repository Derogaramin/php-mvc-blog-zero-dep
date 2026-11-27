<?php

declare(strict_types=1);

/**
 * اعتبارسنجی ورودی — زنجیره‌ای و قابل‌گزارش
 *
 * @package App\Core
 */

namespace App\Core;

final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data معمولاً $_POST فیلترشده
     */
    public function __construct(
        private array $data
    ) {
    }

    public function required(string $field): self
    {
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '' || $value === []) {
            $this->errors[$field] = "فیلد «{$field}» الزامی است";
        }
        return $this;
    }

    public function length(string $field, int $min, int $max): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $value = (string) ($this->data[$field] ?? '');
        $len = mb_strlen($value);
        if ($len < $min || $len > $max) {
            $this->errors[$field] = "طول «{$field}» باید بین {$min} و {$max} کاراکتر باشد";
        }
        return $this;
    }

    public function email(string $field): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $value = filter_var((string) ($this->data[$field] ?? ''), FILTER_VALIDATE_EMAIL);
        if ($value === false) {
            $this->errors[$field] = "«{$field}» ایمیل معتبر نیست";
        }
        return $this;
    }

    public function int(string $field, ?int $min = null, ?int $max = null): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $raw = $this->data[$field] ?? null;
        $filtered = filter_var($raw, FILTER_VALIDATE_INT);
        if ($raw === null || $filtered === false) {
            $this->errors[$field] = "«{$field}» باید عدد صحیح باشد";
            return $this;
        }
        if (($min !== null && $filtered < $min) || ($max !== null && $filtered > $max)) {
            $this->errors[$field] = "«{$field}» خارج از بازه مجاز است";
        }
        return $this;
    }

    /**
     * @param array<int, string> $allowed لیست سفید مقادیر مجاز
     */
    public function in(string $field, array $allowed): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $value = (string) ($this->data[$field] ?? '');
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "مقدار «{$field}» مجاز نیست";
        }
        return $this;
    }

    /**
     * اعتبارسنجی slug: حروف، اعداد، خط‌تیره.
     */
    public function slug(string $field): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $value = (string) ($this->data[$field] ?? '');
        if (!preg_match('/^[a-z0-9\-]+$/', $value)) {
            $this->errors[$field] = "«{$field}» فقط باید شامل حروف کوچک، اعداد و خط‌تیره باشد";
        }
        return $this;
    }

    /**
     * اعتبارسنجی URL.
     */
    public function url(string $field): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $value = filter_var((string) ($this->data[$field] ?? ''), FILTER_VALIDATE_URL);
        if ($value === false) {
            $this->errors[$field] = "«{$field}» URL معتبر نیست";
        }
        return $this;
    }

    /**
     * حداقل یک حرف بزرگ، یک کوچک، یک عدد، حداقل طول n.
     */
    public function password(string $field, int $minLen = 8): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $value = (string) ($this->data[$field] ?? '');
        if (mb_strlen($value) < $minLen) {
            $this->errors[$field] = "رمز باید حداقل {$minLen} کاراکتر باشد";
            return $this;
        }
        if (!preg_match('/[A-Z]/', $value) || !preg_match('/[a-z]/', $value) || !preg_match('/[0-9]/', $value)) {
            $this->errors[$field] = 'رمز باید شامل حرف بزرگ، حرف کوچک و عدد باشد';
        }
        return $this;
    }

    /**
     * اعتبارسنجی فایل آپلودشده.
     *
     * @param array<string, mixed>|null $file خروجی Request::file()
     * @param array<int, string> $allowedMimes لیست سفید MIME
     * @param int $maxSizeBytes حداکثر اندازه به بایت
     */
    public function file(?array $file, array $allowedMimes, int $maxSizeBytes): self
    {
        $field = 'file';
        if ($file === null) {
            $this->errors[$field] = 'فایلی انتخاب نشده است';
            return $this;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $this->errors[$field] = 'خطا در آپلود فایل';
            return $this;
        }
        if (($file['size'] ?? 0) > $maxSizeBytes) {
            $this->errors[$field] = 'اندازه فایل بیش از حد مجاز است';
            return $this;
        }
        // بررسی MIME با fileinfo (قابل‌اعتمادتر از client-side type)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        if (!in_array($mime, $allowedMimes, true)) {
            $this->errors[$field] = 'نوع فایل مجاز نیست';
        }
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * داده فیلترشده برای کلید.
     */
    public function value(string $field, ?string $default = null): ?string
    {
        $value = $this->data[$field] ?? $default;
        return $value === null ? null : (string) $value;
    }
}
