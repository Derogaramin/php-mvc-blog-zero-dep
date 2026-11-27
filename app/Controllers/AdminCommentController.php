<?php

declare(strict_types=1);

/**
 * Controller مدیریت نظرات — moderation (تأیید، هرزنامه، حذف)
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Session;
use App\Models\Comment;

final class AdminCommentController extends Controller
{
    /**
     * GET /admin/comments — لیست نظرات (با فیلتر وضعیت).
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        $page = max(1, (int) ($this->query('page', '1') ?: 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;
        $statusFilter = (string) ($this->query('status', '') ?? '');

        $comments = Comment::listForAdmin($perPage, $offset, $statusFilter);
        $total = Comment::countForAdmin($statusFilter);
        $totalPages = (int) ceil($total / $perPage);

        $counts = [
            'all' => Comment::countForAdmin(),
            'pending' => Comment::countByStatus('pending'),
            'approved' => Comment::countByStatus('approved'),
            'spam' => Comment::countByStatus('spam'),
        ];

        $this->view('admin/comments/index', [
            'title' => 'مدیریت نظرات',
            'comments' => $comments,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'statusFilter' => $statusFilter,
            'counts' => $counts,
        ], 'layouts/admin');
    }

    /**
     * POST /admin/comments/{id}/approve — تأیید نظر.
     *
     * @param array<string, mixed> $ctx
     */
    public function approve(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->json(['error' => 'invalid id'], 400);
            return;
        }

        $comment = Comment::find($id);
        if ($comment === null) {
            $this->json(['error' => 'not found'], 404);
            return;
        }

        $comment->approve();

        $this->app->logger()->info('Comment approved', ['comment_id' => $id]);

        Session::flashType('success', 'نظر تأیید شد.');
        $this->redirect('/admin/comments?status=pending');
    }

    /**
     * POST /admin/comments/{id}/spam — علامت‌گذاری به‌عنوان هرزنامه.
     *
     * @param array<string, mixed> $ctx
     */
    public function spam(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->json(['error' => 'invalid id'], 400);
            return;
        }

        $comment = Comment::find($id);
        if ($comment === null) {
            $this->json(['error' => 'not found'], 404);
            return;
        }

        $comment->markSpam();

        $this->app->logger()->info('Comment marked as spam', ['comment_id' => $id]);

        Session::flashType('success', 'نظر به‌عنوان هرزنامه علامت‌گذاری شد.');
        $this->redirect('/admin/comments?status=pending');
    }

    /**
     * POST /admin/comments/{id}/pending — بازگرداندن به وضعیت در انتظار.
     *
     * @param array<string, mixed> $ctx
     */
    public function pending(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->json(['error' => 'invalid id'], 400);
            return;
        }

        $comment = Comment::find($id);
        if ($comment === null) {
            $this->json(['error' => 'not found'], 404);
            return;
        }

        $comment->updateStatus('pending');

        $this->app->logger()->info('Comment set to pending', ['comment_id' => $id]);

        Session::flashType('success', 'نظر به وضعیت در انتظار بازگشت.');
        $this->redirect('/admin/comments');
    }

    /**
     * POST /admin/comments/{id}/delete — حذف نظر.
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

        $comment = Comment::find($id);
        if ($comment === null) {
            $this->json(['error' => 'not found'], 404);
            return;
        }

        $comment->delete();

        $this->app->logger()->info('Comment deleted', ['comment_id' => $id]);

        Session::flashType('success', 'نظر حذف شد.');
        $this->redirect('/admin/comments');
    }
}
