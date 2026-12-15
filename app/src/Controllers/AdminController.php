<?php

declare(strict_types=1);

namespace Atud\Controllers;

use Atud\Core\Audit;
use Atud\Core\Auth;
use Atud\Core\Csrf;
use Atud\Core\Database;
use Atud\Core\Lab;
use Atud\Core\LoginThrottle;
use Atud\Core\Validator;
use Atud\Core\View;

class AdminController
{
    public function index(): void
    {
        Auth::requireAdmin();

        $posts = Database::all(
            'SELECT p.*, u.username AS author_name
             FROM posts p JOIN users u ON u.id = p.author_id
             ORDER BY p.updated_at DESC, p.id DESC'
        );
        $comments = Database::all(
            'SELECT c.*, u.username AS author_name, p.title AS post_title
             FROM comments c
             JOIN users u ON u.id = c.user_id
             JOIN posts p ON p.id = c.post_id
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT 50'
        );

        $users = Database::all(
            'SELECT u.id, u.username, u.email, u.role, u.is_active, u.created_at,
                    COUNT(p.id) AS post_count
             FROM users u
             LEFT JOIN posts p ON p.author_id = u.id
             GROUP BY u.id, u.username, u.email, u.role, u.is_active, u.created_at
             ORDER BY u.id'
        );

        View::render('admin', [
            'title' => 'Trang quản trị',
            'posts' => $posts,
            'comments' => $comments,
            'users' => $users,
            'stats' => [
                'users' => Database::count('SELECT COUNT(*) FROM users'),
                'posts' => Database::count('SELECT COUNT(*) FROM posts'),
                'pending' => Database::count("SELECT COUNT(*) FROM posts WHERE status = 'pending'"),
                'comments' => Database::count('SELECT COUNT(*) FROM comments'),
            ],
        ]);
    }

    public function logs(): void
    {
        Auth::requireAdmin();

        $action = trim((string) ($_GET['action'] ?? ''));
        $params = [];
        $filter = '';
        if ($action !== '' && strlen($action) <= 80) {
            $filter = ' WHERE a.action = ?';
            $params[] = $action;
        }

        $audit = Database::all(
            'SELECT a.id, a.action, a.detail, a.ip, a.created_at, u.username
             FROM audit_log a LEFT JOIN users u ON u.id = a.user_id'
            . $filter .
            ' ORDER BY a.id DESC LIMIT 100',
            $params
        );

        $attempts = Database::all(
            'SELECT username, ip, success, created_at
             FROM login_attempts
             ORDER BY id DESC LIMIT 100'
        );

        $actions = Database::all(
            'SELECT action, COUNT(*) AS total FROM audit_log GROUP BY action ORDER BY total DESC'
        );

        View::render('admin-logs', [
            'title' => 'Nhật ký truy cập',
            'audit' => $audit,
            'attempts' => $attempts,
            'actions' => $actions,
            'activeAction' => $action,
            'locked' => LoginThrottle::lockedEntries(),
            'policy' => [
                'max' => LoginThrottle::maxFailures(),
                'window' => LoginThrottle::windowMinutes(),
                'lock' => LoginThrottle::lockMinutes(),
            ],
        ]);
    }

    public function publish(): void
    {
        Auth::requireAdmin();

        if (!method_is('POST')) {
            redirect('/admin');
        }

        if (!Lab::isVulnerable()) {
            Csrf::requireValid($_POST['_csrf'] ?? null);
        }

        $id = Validator::integerId($_POST['id'] ?? null);
        if ($id === null) {
            flash('error', 'Bài viết không hợp lệ.');
            redirect('/admin');
        }

        $post = Database::one('SELECT id, status FROM posts WHERE id = ? LIMIT 1', [$id]);
        if ($post === null || $post['status'] !== 'pending') {
            flash('error', 'Chỉ bài viết đang chờ duyệt mới được xuất bản.');
            redirect('/admin');
        }

        Database::run("UPDATE posts SET status = 'published' WHERE id = ? AND status = 'pending'", [$id]);
        Audit::record((int) Auth::user()['id'], 'post.publish', 'Bài viết #' . $id);
        flash('success', 'Đã xuất bản bài viết.');
        redirect('/admin');
    }

    public function deletePost(): void
    {
        Auth::requireAdmin();

        if (!method_is('POST')) {
            redirect('/admin');
        }

        if (!Lab::isVulnerable()) {
            Csrf::requireValid($_POST['_csrf'] ?? null);
        }

        $id = Validator::integerId($_POST['id'] ?? null);
        if ($id !== null) {
            Database::run('DELETE FROM posts WHERE id = ?', [$id]);
            Audit::record((int) Auth::user()['id'], 'post.delete', 'Bài viết #' . $id);
            flash('success', 'Đã xóa bài viết.');
        }

        redirect('/admin');
    }

    public function deleteComment(): void
    {
        Auth::requireAdmin();

        if (!method_is('POST')) {
            redirect('/admin');
        }

        if (!Lab::isVulnerable()) {
            Csrf::requireValid($_POST['_csrf'] ?? null);
        }

        $id = Validator::integerId($_POST['id'] ?? null);
        if ($id !== null) {
            Database::run('DELETE FROM comments WHERE id = ?', [$id]);
            Audit::record((int) Auth::user()['id'], 'comment.delete', 'Bình luận #' . $id);
            flash('success', 'Đã xóa bình luận.');
        }

        redirect('/admin');
    }
}
