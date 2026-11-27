<?php

declare(strict_types=1);

/**
 * Controller خبرنامه — عضویت ایمیل
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;

final class NewsletterController extends Controller
{
    /**
     * POST /newsletter/subscribe — ثبت عضویت.
     *
     * @param array<string, mixed> $ctx
     */
    public function subscribe(array $ctx): void
    {
        $this->verifyCsrf();

        $email = $this->input('email', '');

        $validator = new Validator(['email' => $email]);
        $validator->required('email')->email('email');

        if ($validator->fails()) {
            Session::flashType('error', 'ایمیل نامعتبر است.');
            $this->redirect('/');
            return;
        }

        try {
            $this->app->db()->execute(
                'INSERT OR IGNORE INTO newsletter_subscribers (email) VALUES (?)',
                [$email]
            );
            $affected = $this->app->db()->execute(
                'UPDATE newsletter_subscribers SET is_active = 1 WHERE email = ?',
                [$email]
            );
            Session::flashType('success', 'عضویت شما در خبرنامه ثبت شد.');
        } catch (\Throwable $e) {
            Session::flashType('error', 'خطا در ثبت عضویت.');
        }

        $this->redirect('/');
    }

    /**
     * GET /newsletter/unsubscribe — لغو عضویت.
     *
     * @param array<string, mixed> $ctx
     */
    public function unsubscribe(array $ctx): void
    {
        $email = $this->query('email', '');
        if ($email === '') {
            $this->redirect('/');
            return;
        }
        $this->app->db()->execute(
            'UPDATE newsletter_subscribers SET is_active = 0 WHERE email = ?',
            [$email]
        );
        Session::flashType('success', 'عضویت شما لغو شد.');
        $this->redirect('/');
    }
}
