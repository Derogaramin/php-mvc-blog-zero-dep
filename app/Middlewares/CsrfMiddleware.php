<?php

declare(strict_types=1);

/**
 * میان‌افزار CSRF — برای درخواست‌های POST/PUT/DELETE
 *
 * توکن از فرم (_csrf) یا هدر (X-CSRF-Token) خوانده و اعتبارسنجی می‌شود.
 * اگر نامعتبر باشد، خطای 419 برمی‌گرداند.
 *
 * @package App\Middlewares
 */

namespace App\Middlewares;

use App\Core\Csrf;
use App\Core\Request;

final class CsrfMiddleware
{
    /**
     * @param array<string, mixed> $ctx
     */
    public function verify(array $ctx, callable $next): void
    {
        /** @var Request $request */
        $request = $ctx['request'];
        $method = strtoupper($request->method());
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            Csrf::checkOrFail();
        }
        $next($ctx);
    }
}
