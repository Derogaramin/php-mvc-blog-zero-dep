<?php
/**
 * Layout عمومی وبلاگ — header, navigation, footer
 *
 * @var array<string, mixed> $data
 * @var \App\Core\View $view
 * @var \App\Helpers\Helper $h (در صورت استفاده از helper مستقیم)
 */

use App\Core\Config;
use App\Helpers\Helper;

$title = $title ?? Config::get('APP_NAME', 'وبلاگ');
$currentUser = $currentUser ?? null;
$flashMessages = $flashMessages ?? [];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="generator" content="Blog MVC (zero-dependency)">
    <title><?= Helper::e($title) ?></title>
    <link rel="stylesheet" href="<?= Helper::asset('css/style.css') ?>">
    <?= \App\Core\Csrf::meta() ?>
</head>
<body>
<header class="site-header">
    <div class="container">
        <div class="header-inner">
            <a href="<?= Helper::url('/') ?>" class="site-logo">
                <span class="logo-icon">✦</span>
                <span class="logo-text"><?= Helper::e(Config::get('APP_NAME', 'وبلاگ')) ?></span>
            </a>
            <nav class="main-nav" aria-label="منوی اصلی">
                <ul>
                    <li><a href="<?= Helper::url('/') ?>">خانه</a></li>
                    <li><a href="<?= Helper::url('/posts') ?>">پست‌ها</a></li>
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
                <?php if ($currentUser !== null): ?>
                    <a href="<?= Helper::url('/author/' . $currentUser->id()) ?>" class="user-link">
                        <?= Helper::e($currentUser->name()) ?>
                    </a>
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

<main class="site-main">
    <div class="container">
        <?php if (!empty($flashMessages)): ?>
            <div class="flash-container" role="region" aria-live="polite">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="flash flash-<?= Helper::e($flash['type']) ?>" role="alert">
                        <?= Helper::e($flash['message']) ?>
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
                <p>یک پروژه وبلاگ با معماری MVC و بدون وابستگی خارجی.</p>
            </div>
            <div class="footer-section">
                <h3>لینک‌ها</h3>
                <ul>
                    <li><a href="<?= Helper::url('/') ?>">خانه</a></li>
                    <li><a href="<?= Helper::url('/posts') ?>">همه پست‌ها</a></li>
                    <li><a href="<?= Helper::url('/about') ?>">درباره ما</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>© <?= date('Y') ?></h3>
                <p>تمام حقوق محفوظ است.</p>
            </div>
        </div>
    </div>
</footer>

<script src="<?= Helper::asset('js/app.js') ?>"></script>
</body>
</html>
