<?php

declare(strict_types=1);

/**
 * Controller مدیریت کاربران — لیست، ویرایش نقش، فعال/غیرفعال، حذف
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;
use App\Models\User;

final class AdminUserController extends Controller
{
    /**
     * GET /admin/users — لیست کاربران.
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;
        $roleFilter = (string) ($this->query('role', '') ?? '');

        if ($roleFilter !== '') {
            $users = User::listForAdmin($perPage, $offset);
            $users = array_filter($users, static fn (array $u): bool => $u['role'] === $roleFilter);
        } else {
            $users = User::listForAdmin($perPage, $offset);
        }
        $total = User::count();
        $totalPages = (int) ceil($total / $perPage);

        $counts = [
            'all' => User::count(),
            'admin' => User::countByRole('admin'),
            'author' => User::countByRole('author'),
            'user' => User::countByRole('user'),
        ];

        $this->view('admin/users/index', [
            'title' => 'مدیریت کاربران',
            'users' => $users,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'roleFilter' => $roleFilter,
            'counts' => $counts,
        ], 'layouts/admin');
    }

    /**
     * GET /admin/users/{id}/edit — فرم ویرایش کاربر.
     *
     * @param array<string, mixed> $ctx
     */
    public function edit(array $ctx): void
    {
        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->notFound('کاربر یافت نشد.');
            return;
        }

        $user = User::find($id);
        if ($user === null) {
            $this->notFound('کاربر یافت نشد.');
            return;
        }

        $this->view('admin/users/form', [
            'title' => 'ویرایش کاربر: ' . $user->name(),
            'user' => $user->toArray(),
        ], 'layouts/admin');
    }

    /**
     * POST /admin/users/{id}/edit — ذخیره تغییرات.
     *
     * @param array<string, mixed> $ctx
     */
    public function update(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->notFound('کاربر یافت نشد.');
            return;
        }

        $user = User::find($id);
        if ($user === null) {
            $this->notFound('کاربر یافت نشد.');
            return;
        }

        $name = $this->input('name', '');
        $role = $this->input('role', 'user');
        $bio = $this->input('bio', '');
        $isActive = $this->input('is_active', '0') === '1';

        $validator = new Validator(['name' => $name, 'role' => $role]);
        $validator->required('name')->length('name', 2, 100);
        $validator->in('role', ['admin', 'author', 'user']);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->redirect('/admin/users/' . $id . '/edit');
            return;
        }

        // جلوگیری از کاهش نقش آخرین admin
        $currentUser = Helper::user();
        if ($user->isAdmin() && $role !== 'admin' && $user->id() === $currentUser?->id()) {
            Session::flashType('error', 'نمی‌توانید نقش خودتان را از admin تغییر دهید.');
            $this->redirect('/admin/users/' . $id . '/edit');
            return;
        }

        if ($user->isAdmin() && $role !== 'admin' && User::countByRole('admin') <= 1) {
            Session::flashType('error', 'نمی‌توانید آخرین مدیر را کاهش دهید.');
            $this->redirect('/admin/users/' . $id . '/edit');
            return;
        }

        $user->fill([
            'name' => $name,
            'role' => $role,
            'bio' => $bio !== '' ? $bio : null,
            'is_active' => $isActive ? 1 : 0,
            'updated_at' => date('c'),
        ]);
        $user->save();

        $this->app->logger()->info('User updated by admin', [
            'user_id' => $id,
            'role' => $role,
            'active' => $isActive,
            'admin_id' => $currentUser?->id(),
        ]);

        Session::flashType('success', 'کاربر با موفقیت به‌روزرسانی شد.');
        $this->redirect('/admin/users');
    }

    /**
     * POST /admin/users/{id}/delete — حذف کاربر.
     *
     * @param array<string, mixed> $ctx
     */
    public function delete(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->json(['error' => 'invalid id'], 400);
            return;
        }

        $user = User::find($id);
        if ($user === null) {
            $this->json(['error' => 'not found'], 404);
            return;
        }

        $currentUser = Helper::user();
        if ($user->id() === $currentUser?->id()) {
            Session::flashType('error', 'نمی‌توانید حساب خودتان را حذف کنید.');
            $this->redirect('/admin/users');
            return;
        }

        if ($user->isAdmin() && User::countByRole('admin') <= 1) {
            Session::flashType('error', 'نمی‌توانید آخرین مدیر را حذف کنید.');
            $this->redirect('/admin/users');
            return;
        }

        $name = $user->name();
        $user->delete();

        $this->app->logger()->info('User deleted by admin', [
            'user_id' => $id,
            'name' => $name,
            'admin_id' => $currentUser?->id(),
        ]);

        Session::flashType('success', "کاربر «{$name}» حذف شد.");
        $this->redirect('/admin/users');
    }
}
