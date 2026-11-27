<?php
/**
 * Layout عمومی وبلاگ — header, navigation, footer
 *
 * @var array<string, mixed> $data
 * @var \App\Core\View $view
 */

use App\Core\Config;
use App\Helpers\Helper;
use App\Models\Category;
use App\Models\Tag;

$title = $title ?? Config::get('APP_NAME', 'وبلاگ');
$currentUser = $currentUser ?? null;
$flashMessages = $flashMessages ?? [];

// دریافت دسته‌ها برای منوی فوتر (cached در صورت وجود)
$footerCategories = Category::allWithCounts();
$popularTags = Tag::allWithCounts();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="generator" content="Blog MVC (zero-dependency)">

    <!-- SEO meta tags -->
    <?php if (!empty($description)): ?>
        <meta name="description" content="<?= Helper::e($description) ?>">
    <?php else: ?>
        <meta name="description" content="<?= Helper::e(Config::get('APP_NAME', 'وبلاگ')) ?> — یک وبلاگ حرفه‌ای با معماری MVC و بدون وابستگی خارجی">
    <?php endif; ?>
    <?php if (!empty($keywords)): ?>
        <meta name="keywords" content="<?= Helper::e($keywords) ?>">
    <?php endif; ?>
    <meta name="author" content="<?= Helper::e($author ?? 'Blog MVC') ?>">

    <!-- Open Graph -->
    <meta property="og:title" content="<?= Helper::e($title) ?>">
    <meta property="og:description" content="<?= Helper::e($description ?? Config::get('APP_NAME', 'وبلاگ')) ?>">
    <meta property="og:type" content="<?= Helper::e($ogType ?? 'website') ?>">
    <meta property="og:url" content="<?= Helper::e($_SERVER['REQUEST_URI'] ?? '/') ?>">
    <meta property="og:site_name" content="<?= Helper::e(Config::get('APP_NAME', 'وبلاگ')) ?>">
    <?php if (!empty($ogImage)): ?>
        <meta property="og:image" content="<?= Helper::e($ogImage) ?>">
    <?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= Helper::e($title) ?>">
    <meta name="twitter:description" content="<?= Helper::e($description ?? '') ?>">

    <!-- RSS -->
    <link rel="alternate" type="application/rss+xml" title="<?= Helper::e(Config::get('APP_NAME', 'وبلاگ')) ?>" href="<?= Helper::url('/rss.xml') ?>">

    <!-- Sitemap -->
    <link rel="sitemap" type="application/xml" href="<?= Helper::url('/sitemap.xml') ?>">

    <!-- Canonical -->
    <link rel="canonical" href="<?= Helper::e(Config::get('APP_URL', '') . ($_SERVER['REQUEST_URI'] ?? '/')) ?>">

    <title><?= Helper::e($title) ?></title>
    <link rel="stylesheet" href="<?= Helper::asset('css/style.css') ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%232563eb'/><text x='50' y='65' text-anchor='middle' font-size='50' fill='white'>✦</text></svg>">
    <?= \App\Core\Csrf::meta() ?>

    <!-- Theme script — برای جلوگیری از flash of wrong theme -->
    <script>
        (function() {
            var t = localStorage.getItem('theme');
            if (!t) {
                t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
</head>
<body>
<a href="#main-content" class="sr-only">پرش به محتوای اصلی</a>
<header class="site-header">
    <div class="container">
        <div class="header-inner">
            <a href="<?= Helper::url('/') ?>" class="site-logo" aria-label="وبلاگ">
                <span class="logo-icon" aria-hidden="true">✦</span>
                <span class="logo-text"><?= Helper::e(Config::get('APP_NAME', 'وبلاگ')) ?></span>
            </a>
            <nav class="main-nav" aria-label="منوی اصلی">
                <ul>
                    <li><a href="<?= Helper::url('/') ?>">خانه</a></li>
                    <li><a href="<?= Helper::url('/posts') ?>">پست‌ها</a></li>
                    <li><a href="<?= Helper::url('/archive') ?>">آرشیو</a></li>
                    <li><a href="<?= Helper::url('/about') ?>">درباره</a></li>
                    <li><a href="<?= Helper::url('/contact') ?>">تماس</a></li>
                    <li>
                        <form class="search-form" action="<?= Helper::url('/search') ?>" method="get" role="search">
                            <input type="search" name="q" placeholder="جستجو..." aria-label="جستجو"
                                value="<?= Helper::e($q ?? '') ?>">
                            <button type="submit" aria-label="جستجو">🔍</button>
                        </form>
                    </li>
                </ul>
            </nav>
            <div class="header-actions">
                <button class="mobile-search-toggle" aria-label="نمایش جستجو" onclick="document.querySelector('.search-form').classList.toggle('active')">🔍</button>
                <button class="theme-toggle" aria-label="تغییر تم" onclick="Blog.toggleTheme()">
                    <span class="moon" aria-hidden="true">🌙</span>
                    <span class="sun" aria-hidden="true">☀️</span>
                </button>
                <?php if ($currentUser !== null): ?>
                    <a href="<?= Helper::url('/profile') ?>" class="btn btn-small btn-ghost"><?= Helper::e($currentUser->name()) ?></a>
                    <?php if ($currentUser->isAdmin()): ?>
                        <a href="<?= Helper::url('/admin') ?>" class="btn btn-small btn-secondary">پنل مدیریت</a>
                    <?php endif; ?>
                    <form action="<?= Helper::url('/logout') ?>" method="post" style="display:inline">
                        <?= Helper::csrfField() ?>
                        <button type="submit" class="btn btn-small btn-ghost">خروج</button>
                    </form>
                <?php else: ?>
                    <a href="<?= Helper::url('/login') ?>" class="btn btn-small btn-ghost">ورود</a>
                    <a href="<?= Helper::url('/register') ?>" class="btn btn-small btn-primary">ثبت‌نام</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<main class="site-main" id="main-content">
    <div class="container">
        <?php if (!empty($flashMessages)): ?>
            <div class="flash-container" role="region" aria-live="polite">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="flash flash-<?= Helper::e($flash['type']) ?>" role="alert">
                        <span><?= Helper::e($flash['message']) ?></span>
                        <button class="flash-close" aria-label="بستن">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?= $view->section('content', '') ?>
    </div>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-inner">
            <div class="footer-section">
                <h3><?= Helper::e(Config::get('APP_NAME', 'وبلاگ')) ?></h3>
                <p>یک پروژه وبلاگ با معماری MVC خالص و بدون وابستگی خارجی. ساخته‌شده با PHP <?= PHP_VERSION ?></p>
            </div>
            <div class="footer-section">
                <h3>دسته‌بندی‌ها</h3>
                <ul>
                    <?php foreach (array_slice($footerCategories, 0, 5) as $cat): ?>
                        <li><a href="<?= Helper::url('/category/' . rawurlencode((string) $cat['slug'])) ?>"><?= Helper::e($cat['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer-section">
                <h3>برچسب‌ها</h3>
                <ul>
                    <?php foreach (array_slice($popularTags, 0, 5) as $tag): ?>
                        <li><a href="<?= Helper::url('/tag/' . rawurlencode((string) $tag['slug'])) ?>">#<?= Helper::e($tag['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer-section">
                <h3>پیوندها</h3>
                <ul>
                    <li><a href="<?= Helper::url('/') ?>">خانه</a></li>
                    <li><a href="<?= Helper::url('/posts') ?>">همه پست‌ها</a></li>
                    <li><a href="<?= Helper::url('/about') ?>">درباره ما</a></li>
                    <li><a href="<?= Helper::url('/rss.xml') ?>">RSS</a></li>
                    <li><a href="<?= Helper::url('/sitemap.xml') ?>">Sitemap</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© <?= Helper::faDigits(date('Y')) ?> <?= Helper::e(Config::get('APP_NAME', 'وبلاگ')) ?> — ساخته‌شده با ❤ توسط <a href="https://github.com/Derogaramin" target="_blank" rel="noopener">Amin Derogar</a></p>
        </div>
    </div>
</footer>

<script src="<?= Helper::asset('js/app.js') ?>"></script>
</body>
</html>
