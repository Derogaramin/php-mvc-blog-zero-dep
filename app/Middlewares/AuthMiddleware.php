<?php

declare(strict_types=1);

/**
 * میان‌افزار احراز هویت — بررسی می‌کند که کاربر لاگین کرده باشد.
 *
 * اگر لاگین نکرده باشد، به صفحه login redirect می‌شود با flash.
 *
 * @package App\Middlewares
 */

namespace App\Middlewares;

use App\Core\Session;
use App\Helpers\Helper;

final class AuthMiddleware
{
    /**
     * @param array<string, mixed> $ctx
     */
    public function requireLogin(array $ctx, callable $next): void
    {
        if (!Helper::isLoggedIn()) {
            Session::flashType('error', 'برای دسترسی به این صفحه باید وارد شوید.');
            $response = new \App\Core\Response();
            $response->redirect('/login');
            return;
        }
        $next($ctx);
    }

    /**
     * @param array<string, mixed> $ctx
     */
    public function requireAdmin(array $ctx, callable $next): void
    {
        if (!Helper::isLoggedIn()) {
            Session::flashType('error', 'برای دسترسی به این صفحه باید وارد شوید.');
            $response = new \App\Core\Response();
            $response->redirect('/login');
            return;
        }
        if (!Helper::isAdmin()) {
            Session::flashType('error', 'دسترسی به این صفحه فقط برای مدیران مجاز است.');
            $response = new \App\Core\Response();
            $response->redirect('/');
            return;
        }
        $next($ctx);
    }
}
