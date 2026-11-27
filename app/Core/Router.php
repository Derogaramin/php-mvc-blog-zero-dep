<?php

declare(strict_types=1);

/**
 * روتر امن بدون regex خطرناک — تطبیق سگمنت‌به‌سگمنت
 *
 * پارامترها با {name} تعریف می‌شوند؛ مقدار خام به handler می‌رسد و
 * مصرف‌کننده موظف است با Validator اعتبارسنجی کند.
 *
 * پشتیبانی از:
 * - گروه‌بندی مسیرها با prefix
 * - میان‌افزارهای سراسری و گروهی
 * - متدهای GET/POST/PUT/DELETE
 * - تولید URL معکوس به‌کمک نام مسیر
 *
 * @package App\Core
 */

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable|array, name: ?string, middleware: array<int, callable|array>}> */
    private array $routes = [];

    /** @var array<int, callable|array> */
    private array $globalMiddleware = [];

    /** @var array<string, array{method: string, pattern: string}> برای تولید URL معکوس */
    private array $namedRoutes = [];

    /** @var array{prefix: string, middleware: array<int, callable|array>} پشته گروه‌بندی */
    private array $groupStack = ['prefix' => '', 'middleware' => []];

    public function add(string $method, string $pattern, callable|array $handler, ?string $name = null): void
    {
        $pattern = $this->groupStack['prefix'] . $pattern;
        $pattern = '/' . trim($pattern, '/');
        if ($pattern === '//') {
            $pattern = '/';
        }
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'name' => $name,
            'middleware' => $this->groupStack['middleware'],
        ];
        if ($name !== null) {
            $this->namedRoutes[$name] = ['method' => strtoupper($method), 'pattern' => $pattern];
        }
    }

    public function get(string $pattern, callable|array $handler, ?string $name = null): void
    {
        $this->add('GET', $pattern, $handler, $name);
    }

    public function post(string $pattern, callable|array $handler, ?string $name = null): void
    {
        $this->add('POST', $pattern, $handler, $name);
    }

    public function put(string $pattern, callable|array $handler, ?string $name = null): void
    {
        $this->add('PUT', $pattern, $handler, $name);
    }

    public function delete(string $pattern, callable|array $handler, ?string $name = null): void
    {
        $this->add('DELETE', $pattern, $handler, $name);
    }

    /**
     * افزودن میان‌افزار سراسری (اعمال به همه مسیرها).
     *
     * @param callable|array $middleware
     */
    public function use(callable|array $middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    /**
     * گروه‌بندی مسیرها با prefix و میان‌افزار مشترک.
     *
     * @param array{prefix?: string, middleware?: array<int, callable|array>} $options
     * @param callable(Router):void $callback
     */
    public function group(array $options, callable $callback): void
    {
        $previous = $this->groupStack;
        $this->groupStack = [
            'prefix' => $previous['prefix'] . ($options['prefix'] ?? ''),
            'middleware' => array_merge($previous['middleware'], $options['middleware'] ?? []),
        ];
        $callback($this);
        $this->groupStack = $previous;
    }

    /**
     * توزیع درخواست به handler مطابق.
     *
     * @param array<string, mixed> $ctx context که به handler پاس داده می‌شود
     */
    public function dispatch(Request $request, array $ctx = []): void
    {
        $method = $request->method();
        $path = $request->path();

        // نرمال‌سازی path: /index.php/foo -> /foo (موقع اجرا با PHP -S)
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php')) ?: '/';
        }

        $allowed = [];
        $matched = null;

        foreach ($this->routes as $route) {
            $params = self::matchPattern(self::split($route['pattern']), self::split($path));
            if ($params === null) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $matched = ['route' => $route, 'params' => $params];
            break;
        }

        if ($matched === null) {
            if ($allowed !== []) {
                header('Allow: ' . implode(', ', array_unique($allowed)));
                http_response_code(405);
                exit('405 Method Not Allowed');
            }
            // اگر یک کنترلر 404 سفارشی تعریف شده، از آن استفاده کن
            if (isset($ctx['not_found_handler']) && is_callable($ctx['not_found_handler'])) {
                http_response_code(404);
                $ctx['not_found_handler']($ctx);
                return;
            }
            http_response_code(404);
            exit('404 Not Found');
        }

        // ساخت context برای handler
        $fullCtx = array_merge($ctx, [
            'params' => $matched['params'],
            'request' => $request,
        ]);

        // زنجیر میان‌افزار: global + route-level
        $middlewareList = array_merge($this->globalMiddleware, $matched['route']['middleware']);
        $handler = $matched['route']['handler'];

        $core = static function (array $ctx) use ($handler): void {
            if (is_array($handler)) {
                [$class, $method] = $handler;
                $instance = new $class();
                $instance->$method($ctx);
            } else {
                $handler($ctx);
            }
        };

        $next = $core;
        foreach (array_reverse($middlewareList) as $mw) {
            $next = static function (array $ctx) use ($mw, $next): void {
                if (is_array($mw)) {
                    [$class, $method] = $mw;
                    $instance = new $class();
                    $instance->$method($ctx, $next);
                } else {
                    $mw($ctx, $next);
                }
            };
        }
        $next($fullCtx);
    }

    /**
     * تولید URL با نام مسیر و پارامترها.
     *
     * @param array<string, string> $params
     */
    public function url(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \RuntimeException("Route not found: {$name}");
        }
        $pattern = $this->namedRoutes[$name]['pattern'];
        $segments = self::split($pattern);
        $out = [];
        foreach ($segments as $seg) {
            if ($seg !== '' && $seg[0] === '{' && str_ends_with($seg, '}')) {
                $key = substr($seg, 1, -1);
                if (!isset($params[$key])) {
                    throw new \RuntimeException("Missing parameter '{$key}' for route '{$name}'");
                }
                $out[] = rawurlencode((string) $params[$key]);
            } else {
                $out[] = $seg;
            }
        }
        $baseUrl = Config::get('APP_URL', '');
        $url = '/' . implode('/', $out);
        return $url; // مسیر نسبی برای قابل‌حمل بودن
    }

    /**
     * @param array<int, string> $patternSegs
     * @param array<int, string> $pathSegs
     * @return array<string, string>|null null یعنی عدم تطبیق
     */
    private static function matchPattern(array $patternSegs, array $pathSegs): ?array
    {
        $n = count($patternSegs);
        if ($n !== count($pathSegs)) {
            return null;
        }
        $params = [];
        for ($i = 0; $i < $n; $i++) {
            $seg = $patternSegs[$i];
            if ($seg !== '' && $seg[0] === '{' && str_ends_with($seg, '}')) {
                // اگر pattern بخش اختیاری است ({name?})، باید وجود داشته باشد
                $keyRaw = substr($seg, 1, -1);
                $params[$keyRaw] = $pathSegs[$i];
            } elseif ($seg !== $pathSegs[$i]) {
                return null;
            }
        }
        return $params;
    }

    /** @return array<int, string> */
    private static function split(string $path): array
    {
        return array_values(array_filter(
            explode('/', trim($path, '/')),
            static fn (string $s): bool => $s !== ''
        ));
    }
}
