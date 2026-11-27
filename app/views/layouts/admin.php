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
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= Helper::e($title) ?> — پنل مدیریت</title>
    <link rel="stylesheet" href="<?= Helper::asset('css/admin.css') ?>">
    <link rel="stylesheet" href="<?= Helper::asset('css/style.css') ?>">
    <?= \App\Core\Csrf::meta() ?>
</head>
<body class="admin-body">
<div class="admin-layout">
    <aside class="admin-sidebar" aria-label="منوی مدیریت">
        <div class="sidebar-header">
            <a href="<?= Helper::url('/admin') ?>" class="sidebar-logo">
                ✦ <span>پنل مدیریت</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li<?= $activeSection === 'dashboard' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin') ?>">📊 داشبورد</a>
                </li>
                <li<?= $activeSection === 'posts' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin/posts') ?>">📝 پست‌ها</a>
                </li>
                <li<?= $activeSection === 'categories' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin/categories') ?>">🏷️ دسته‌ها</a>
                </li>
                <li<?= $activeSection === 'comments' ? ' class="active"' : '' ?>>
                    <a href="<?= Helper::url('/admin/comments') ?>">💬 نظرات</a>
                </li>
                <li class="sidebar-divider"></li>
                <li>
                    <a href="<?= Helper::url('/') ?>" target="_blank">🌐 مشاهده وبلاگ</a>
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
            <button class="sidebar-toggle" aria-label="نمایش/پنهان منو">☰</button>
            <h1 class="page-title"><?= Helper::e($title) ?></h1>
        </header>

        <div class="admin-content">
            <?php if (!empty($flashMessages)): ?>
                <div class="flash-container">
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
    </div>
</div>

<script src="<?= Helper::asset('js/admin.js') ?>"></script>
</body>
</html>
