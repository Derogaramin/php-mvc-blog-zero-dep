<?php

declare(strict_types=1);

/**
 * Controller پروفایل — ویرایش حساب کاربری و تغییر رمز
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;
use App\Models\User;

final class ProfileController extends Controller
{
    /**
     * GET /profile — نمایش و ویرایش پروفایل.
     *
     * @param array<string, mixed> $ctx
     */
    public function show(array $ctx): void
    {
        $user = Helper::user();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $postCount = $user->postCount();
        $this->view('profile/show', [
            'title' => 'پروفایل من',
            'user' => $user->toArray(),
            'postCount' => $postCount,
        ]);
    }

    /**
     * POST /profile — ذخیره تغییرات پروفایل.
     *
     * @param array<string, mixed> $ctx
     */
    public function update(array $ctx): void
    {
        $this->verifyCsrf();

        $user = Helper::user();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $name = $this->input('name', '');
        $bio = $this->input('bio', '');

        $validator = new Validator(['name' => $name]);
        $validator->required('name')->length('name', 2, 100);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->view('profile/show', [
                'title' => 'پروفایل من',
                'user' => array_merge($user->toArray(), ['name' => $name, 'bio' => $bio]),
                'postCount' => $user->postCount(),
                'errors' => $validator->errors(),
            ]);
            return;
        }

        $user->fill([
            'name' => $name,
            'bio' => $bio !== '' ? $bio : null,
            'updated_at' => date('c'),
        ]);
        $user->save();

        $this->app->logger()->info('Profile updated', ['user_id' => $user->id()]);
        Session::flashType('success', 'پروفایل به‌روزرسانی شد.');
        $this->redirect('/profile');
    }

    /**
     * POST /profile/password — تغییر رمز عبور.
     *
     * @param array<string, mixed> $ctx
     */
    public function changePassword(array $ctx): void
    {
        $this->verifyCsrf();

        $user = Helper::user();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $current = $this->input('current_password', '');
        $new = $this->input('new_password', '');
        $confirm = $this->input('new_password_confirm', '');

        // اعتبارسنجی رمز فعلی
        if (!$user->verifyPassword($current)) {
            Session::flashType('error', 'رمز فعلی اشتباه است.');
            $this->redirect('/profile#password-section');
            return;
        }

        $validator = new Validator(['new_password' => $new]);
        $validator->required('new_password')->password('new_password', 8);

        if ($validator->fails()) {
            Session::flashType('error', $validator->errors()['new_password'] ?? 'رمز نامعتبر است.');
            $this->redirect('/profile#password-section');
            return;
        }

        if ($new !== $confirm) {
            Session::flashType('error', 'رمز جدید و تکرار آن مطابقت ندارند.');
            $this->redirect('/profile#password-section');
            return;
        }

        $user->changePassword($new);
        $this->app->logger()->info('Password changed', ['user_id' => $user->id()]);
        Session::flashType('success', 'رمز عبور با موفقیت تغییر کرد.');
        $this->redirect('/profile');
    }
}
