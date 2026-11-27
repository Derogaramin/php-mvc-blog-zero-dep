<?php

declare(strict_types=1);

/**
 * Controller تماس با ما — فرم ساده برای ارسال پیام
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;

final class ContactController extends Controller
{
    /**
     * GET /contact — فرم تماس.
     *
     * @param array<string, mixed> $ctx
     */
    public function show(array $ctx): void
    {
        $this->view('contact/show', [
            'title' => 'تماس با ما',
        ]);
    }

    /**
     * POST /contact — پردازش فرم.
     *
     * @param array<string, mixed> $ctx
     */
    public function submit(array $ctx): void
    {
        $this->verifyCsrf();

        $name = $this->input('name', '');
        $email = $this->input('email', '');
        $subject = $this->input('subject', '');
        $message = $this->input('message', '');

        $validator = new Validator([
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
        ]);
        $validator->required('name')->length('name', 2, 100);
        $validator->required('email')->email('email');
        $validator->required('subject')->length('subject', 3, 200);
        $validator->required('message')->length('message', 10, 5000);

        $old = ['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message];

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->view('contact/show', [
                'title' => 'تماس با ما',
                'errors' => $validator->errors(),
                'old' => $old,
            ]);
            return;
        }

        // ذخیره در دیتابیس (در صورت وجود جدول)
        try {
            $this->app->db()->execute(
                'INSERT INTO contact_messages (name, email, subject, message, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$name, $email, $subject, $message, $this->app->request()->ip(), date('c')]
            );
        } catch (\Throwable $e) {
            // اگر جدول وجود نداشت، فقط لاگ می‌کنیم
            $this->app->logger()->info('Contact form submission', [
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
            ]);
        }

        // لاگ در هر صورت
        $this->app->logger()->info('Contact form submitted', [
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
        ]);

        Session::flashType('success', 'پیام شما ارسال شد. در اسرع وقت پاسخ خواهیم داد.');
        $this->redirect('/contact');
    }
}
