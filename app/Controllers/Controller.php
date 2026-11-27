<?php

declare(strict_types=1);

/**
 * Controller پایه — قابلیت‌های مشترک همه controllers
 *
 * هر controller از کلاس App\Core\App استفاده می‌کند برای دسترسی به View،
 * Router، Request و سایر سرویس‌ها.
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\App;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Helper;

abstract class Controller
{
    protected App $app;

    protected View $view;

    public function __construct()
    {
        $this->app = App::instance();
        $this->view = $this->app->view();
    }

    /**
     * رندر یک view با layout (پیش‌فرض public).
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], string $layout = 'layouts/public'): string
    {
        // در دسترس قرار دادن user فعلی در همه قالب‌ها (در صورت لاگین)
        $data['currentUser'] = Helper::user();
        return $this->view->renderWithLayout($layout, $template, $data);
    }

    /**
     * رندر و ارسال به مرورگر.
     *
     * @param array<string, mixed> $data
     */
    protected function view(string $template, array $data = [], string $layout = 'layouts/public', int $status = 200): void
    {
        $response = new Response();
        $response->setStatus($status)->securityHeaders();
        $response->send($this->render($template, $data, $layout));
    }

    /**
     * رندر بدون layout (برای صفحات ساده مثل 404).
     *
     * @param array<string, mixed> $data
     */
    protected function plain(string $template, array $data = [], int $status = 200): void
    {
        $response = new Response();
        $response->setStatus($status)->securityHeaders();
        $data['currentUser'] = Helper::user();
        $response->send($this->view->render($template, $data));
    }

    /**
     * redirect به یک مسیر نسبی با flash message اختیاری.
     */
    protected function redirect(string $path, ?string $flashType = null, ?string $flashMessage = null): void
    {
        if ($flashType !== null && $flashMessage !== null) {
            Session::flashType($flashType, $flashMessage);
        }
        $response = new Response();
        $response->redirect(Helper::url($path));
    }

    /**
     * redirect به یک URL کامل.
     */
    protected function redirectUrl(string $url): void
    {
        $response = new Response();
        $response->redirect($url);
    }

    /**
     * پاسخ JSON.
     *
     * @param array<string, mixed>|list<mixed> $data
     */
    protected function json(array $data, int $status = 200): void
    {
        $response = new Response();
        $response->json($data, $status);
    }

    /**
     * پاسخ 404.
     */
    protected function notFound(string $message = 'صفحه یافت نشد'): void
    {
        $this->plain('errors/404', ['message' => $message], 404);
    }

    /**
     * دریافت ورودی با کلید و default.
     */
    protected function input(string $key, ?string $default = null): ?string
    {
        return $this->app->request()->input($key, $default);
    }

    /**
     * دریافت query parameter.
     */
    protected function query(string $key, ?string $default = null): ?string
    {
        return $this->app->request()->query($key, $default);
    }

    /**
     * دریافت پارامتر مسیر (مثلاً {slug}).
     *
     * @param array<string, mixed> $ctx
     */
    protected function param(array $ctx, string $key, ?string $default = null): ?string
    {
        $value = $ctx['params'][$key] ?? $default;
        return $value === null ? null : (string) $value;
    }

    /**
     * اعتبارسنجی CSRF برای POST درخواست‌ها.
     */
    protected function verifyCsrf(): void
    {
        Csrf::checkOrFail();
    }
}
