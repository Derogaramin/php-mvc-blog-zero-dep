<?php
/**
 * Layout پنل مدیریت — با sidebar و header مخصوص
 *
 * @var array<string, mixed> $data
 * @var \App\Core\View $view
 */

use App\Core\Config;
use App\Helpers\Helper;

$title = $title ?? 'پنل مدیریت';
$currentUser = $currentUser ?? null;
$flashMessages = $flashMessages ?? [];
$activeSection = $activeSection ?? '';
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= Helper::e($title) ?> — پنل مدیریت</title>
    <link rel="stylesheet" href="<?= Helper::asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= Helper::asset('css/admin.css') ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%232563eb'/><text x='50' y='65' text-anchor='middle' font-size='50' fill='white'>✦</text></svg>">
    <?= \App\Core\Csrf::meta() ?>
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
<body class="admin-body">
<div class="admin-layout">
    <aside class="admin-sidebar" aria-label="منوی مدیریت">
        <div class="sidebar-header">
            <a href="<?= Helper::url('/admin') ?>" class="sidebar-logo">
                <span class="logo-icon">✦</span>
                <span>پنل مدیریت</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li<?= $activeSection === 'dashboard' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin') ?>"><span class="nav-icon">📊</span><span>داشبورد</span></a>
                </li>
                <li<?= $activeSection === 'posts' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin/posts') ?>"><span class="nav-icon">📝</span><span>پست‌ها</span></a>
                </li>
                <li<?= $activeSection === 'categories' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin/categories') ?>"><span class="nav-icon">🏷️</span><span>دسته‌ها</span></a>
                </li>
                <li<?= $activeSection === 'comments' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin/comments') ?>"><span class="nav-icon">💬</span><span>نظرات</span></a>
                </li>
                <?php if ($currentUser?->isAdmin()): ?>
                <li<?= $activeSection === 'users' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin/users') ?>"><span class="nav-icon">👥</span><span>کاربران</span></a>
                </li>
                <?php endif; ?>
                <li class="sidebar-divider"></li>
                <li>
                    <a href="<?= Helper::url('/profile') ?>"><span class="nav-icon">👤</span><span>پروفایل من</span></a>
                </li>
                <li>
                    <a href="<?= Helper::url('/') ?>" target="_blank"><span class="nav-icon">🌐</span><span>مشاهده وبلاگ</span></a>
                </li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <div class="user-card">
                <div class="user-avatar">
                    <?= Helper::e(mb_substr($currentUser?->name() ?? 'U', 0, 1)) ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?= Helper::e($currentUser?->name() ?? '') ?></div>
                    <div class="user-email"><?= Helper::e($currentUser?->email() ?? '') ?></div>
                </div>
            </div>
            <form action="<?= Helper::url('/logout') ?>" method="post" style="display:inline">
                <?= Helper::csrfField() ?>
                <button type="submit" class="btn btn-small btn-ghost btn-block">خروج</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-header">
            <button class="sidebar-toggle" aria-label="نمایش/پنهان منو" onclick="document.querySelector('.admin-sidebar').classList.toggle('open')">☰</button>
            <h1 class="page-title"><?= Helper::e($title) ?></h1>
            <button class="theme-toggle" aria-label="تغییر تم" onclick="Blog.toggleTheme()">
                <span class="moon" aria-hidden="true">🌙</span>
                <span class="sun" aria-hidden="true">☀️</span>
            </button>
        </header>

        <div class="admin-content">
            <?php if (!empty($flashMessages)): ?>
                <div class="flash-container">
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
    </div>
</div>

<script src="<?= Helper::asset('js/app.js') ?>"></script>
<script src="<?= Helper::asset('js/admin.js') ?>"></script>
</body>
</html>
