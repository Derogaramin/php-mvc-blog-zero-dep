<?php

declare(strict_types=1);

/**
 * App — گرداننده اصلی برنامه (Service Container ساده)
 *
 * Singletonهای کلیدی (Database, View, Logger, Router) را نگه می‌دارد.
 * این کلاس فقط یک DIP ساده است؛ وابستگی‌ها را به‌صورت closure یا نمونه ثبت می‌کند.
 *
 * @package App\Core
 */

namespace App\Core;

final class App
{
    private static ?self $instance = null;

    /** @var array<string, callable|object> */
    private array $services = [];

    /** @var array<string, mixed> */
    private array $resolved = [];

    private string $rootPath;

    private function __construct(string $rootPath)
    {
        $this->rootPath = rtrim($rootPath, '/\\');
    }

    public static function init(string $rootPath): self
    {
        if (self::$instance === null) {
            self::$instance = new self($rootPath);
        }
        return self::$instance;
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            throw new \RuntimeException('App not initialized. Call App::init() first.');
        }
        return self::$instance;
    }

    public function rootPath(): string
    {
        return $this->rootPath;
    }

    /**
     * ثبت یک service به‌صورت closure (lazy).
     */
    public function set(string $name, callable $factory): void
    {
        $this->services[$name] = $factory;
    }

    /**
     * ثبت یک instance آماده.
     */
    public function setInstance(string $name, object $instance): void
    {
        $this->services[$name] = $instance;
        $this->resolved[$name] = $instance;
    }

    /**
     * گرفتن یک service (با lazy resolution).
     */
    public function get(string $name): mixed
    {
        if (array_key_exists($name, $this->resolved)) {
            return $this->resolved[$name];
        }
        if (!array_key_exists($name, $this->services)) {
            throw new \RuntimeException("Service not registered: {$name}");
        }
        $service = $this->services[$name];
        if (is_object($service) && !($service instanceof \Closure)) {
            return $this->resolved[$name] = $service;
        }
        $instance = $service($this);
        $this->resolved[$name] = $instance;
        return $instance;
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->services) || array_key_exists($name, $this->resolved);
    }

    /**
     * راه‌اندازی سرویس‌های پایه برنامه.
     */
    public function bootstrap(): void
    {
        $root = $this->rootPath;

        // بارگذاری .env
        Config::load($root . '/.env');

        // Database (lazy)
        $this->set('db', fn (self $app) => Database::fromConfig($root));

        // Logger
        $this->setInstance('logger', new Logger(
            $root . '/storage/logs/app.log',
            Config::getBool('APP_DEBUG') ? 'debug' : 'info'
        ));

        // ErrorHandler
        $errorHandler = new ErrorHandler(
            $this->get('logger'),
            Config::getBool('APP_DEBUG')
        );
        $errorHandler->register();
        $this->setInstance('error_handler', $errorHandler);

        // View
        $view = new View($root . '/app/views');
        $this->setInstance('view', $view);

        // Router
        $this->setInstance('router', new Router());

        // Request
        $this->setInstance('request', Request::fromGlobals());
    }

    /**
     * Database instance.
     */
    public function db(): Database
    {
        return $this->get('db');
    }

    public function view(): View
    {
        return $this->get('view');
    }

    public function router(): Router
    {
        return $this->get('router');
    }

    public function request(): Request
    {
        return $this->get('request');
    }

    public function logger(): Logger
    {
        return $this->get('logger');
    }

    /**
     * اجرای برنامه: dispatch به router.
     */
    public function run(): void
    {
        $router = $this->router();
        $request = $this->request();
        // session را زود start کن تا flash در دسترس باشد
        Session::start();

        // اشتراک متغیرهای سراسری برای همه قالب‌ها
        View::share('request', $request);
        View::share('flashMessages', Session::flashTyped());
        View::share('csrf', Csrf::class);
        View::share('app', $this);
        // user فعلی به‌صورت lazy در helper بارگذاری می‌شود

        // handler سفارشی برای 404
        $notFoundHandler = function (array $ctx): void {
            $app = $ctx['app'] ?? self::instance();
            $view = $app->view();
            $currentUser = \App\Helpers\Helper::user();
            $response = new Response();
            $response->setStatus(404)->securityHeaders();
            $body = $view->renderWithLayout('layouts/public', 'errors/404', [
                'title' => 'صفحه یافت نشد',
                'message' => 'صفحه موردنظر یافت نشد.',
                'currentUser' => $currentUser,
            ]);
            $response->send($body);
        };

        $router->dispatch($request, ['app' => $this, 'not_found_handler' => $notFoundHandler]);
    }
}
