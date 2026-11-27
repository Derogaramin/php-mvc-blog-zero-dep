<?php

declare(strict_types=1);

/**
 * Controller احراز هویت — login, register, logout
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;
use App\Models\User;

final class AuthController extends Controller
{
    /**
     * GET /login — نمایش فرم ورود.
     *
     * @param array<string, mixed> $ctx
     */
    public function showLogin(array $ctx): void
    {
        // اگر کاربر قبلاً لاگین کرده، به خانه redirect
        if (Helper::isLoggedIn()) {
            $this->redirect('/');
            return;
        }
        $this->view('auth/login', [
            'title' => 'ورود به سیستم',
        ]);
    }

    /**
     * POST /login — پردازش فرم ورود.
     *
     * @param array<string, mixed> $ctx
     */
    public function login(array $ctx): void
    {
        $this->verifyCsrf();

        $email = $this->input('email', '');
        $password = $this->input('password', '');

        $validator = new Validator([
            'email' => $email,
            'password' => $password,
        ]);
        $validator->required('email')->email('email');
        $validator->required('password');

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->view('auth/login', [
                'title' => 'ورود به سیستم',
                'errors' => $validator->errors(),
                'old' => ['email' => $email],
            ]);
            return;
        }

        $user = User::attemptLogin($email, $password);
        if ($user === null) {
            Session::flashType('error', 'ایمیل یا رمز عبور اشتباه است.');
            $this->view('auth/login', [
                'title' => 'ورود به سیستم',
                'old' => ['email' => $email],
            ]);
            return;
        }

        // login موفق
        Session::regenerate();
        Session::set('user_id', $user->id());
        Session::set('user_role', $user->role());

        $this->app->logger()->info('User logged in', ['user_id' => $user->id(), 'email' => $user->email()]);

        // redirect به صفحه‌ای که قبل از login درخواست شده (یا خانه)
        $intended = Session::get('intended_url');
        Session::forget('intended_url');
        Session::flashType('success', 'خوش آمدید، ' . $user->name() . '!');

        if ($intended !== null) {
            $this->redirectUrl((string) $intended);
            return;
        }
        // اگر admin است، به پنل مدیریت
        if ($user->isAdmin()) {
            $this->redirect('/admin');
            return;
        }
        $this->redirect('/');
    }

    /**
     * GET /register — نمایش فرم ثبت‌نام.
     *
     * @param array<string, mixed> $ctx
     */
    public function showRegister(array $ctx): void
    {
        if (Helper::isLoggedIn()) {
            $this->redirect('/');
            return;
        }
        $this->view('auth/register', [
            'title' => 'ثبت‌نام',
        ]);
    }

    /**
     * POST /register — پردازش فرم ثبت‌نام.
     *
     * @param array<string, mixed> $ctx
     */
    public function register(array $ctx): void
    {
        $this->verifyCsrf();

        $name = $this->input('name', '');
        $email = $this->input('email', '');
        $password = $this->input('password', '');
        $passwordConfirm = $this->input('password_confirm', '');

        $validator = new Validator([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
        $validator->required('name')->length('name', 2, 100);
        $validator->required('email')->email('email')->length('email', 5, 255);
        $validator->required('password')->password('password', 8);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->view('auth/register', [
                'title' => 'ثبت‌نام',
                'errors' => $validator->errors(),
                'old' => ['name' => $name, 'email' => $email],
            ]);
            return;
        }

        // بررسی تطابق رمزها
        if ($password !== $passwordConfirm) {
            Session::flashType('error', 'رمز عبور و تکرار آن مطابقت ندارند.');
            $this->view('auth/register', [
                'title' => 'ثبت‌نام',
                'old' => ['name' => $name, 'email' => $email],
            ]);
            return;
        }

        // بررسی تکراری نبودن ایمیل
        if (User::findBy('email', $email) !== null) {
            Session::flashType('error', 'این ایمیل قبلاً ثبت شده است.');
            $this->view('auth/register', [
                'title' => 'ثبت‌نام',
                'old' => ['name' => $name],
            ]);
            return;
        }

        // اولین کاربر admin می‌شود
        $isAdmin = User::count() === 0;
        $user = User::register([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $isAdmin ? 'admin' : 'user',
        ]);

        Session::regenerate();
        Session::set('user_id', $user->id());
        Session::set('user_role', $user->role());

        $this->app->logger()->info('User registered', ['user_id' => $user->id(), 'email' => $user->email()]);

        Session::flashType('success', 'ثبت‌نام موفق! به وبلاگ خوش آمدید.');
        $this->redirect('/');
    }

    /**
     * POST /logout — خروج از سیستم.
     *
     * @param array<string, mixed> $ctx
     */
    public function logout(array $ctx): void
    {
        $this->verifyCsrf();
        $user = Helper::user();
        if ($user !== null) {
            $this->app->logger()->info('User logged out', ['user_id' => $user->id()]);
        }
        Session::destroy();
        Session::start();
        Session::flashType('success', 'با موفقیت خارج شدید.');
        $this->redirect('/');
    }
}
