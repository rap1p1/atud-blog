<?php

declare(strict_types=1);

namespace Atud\Controllers;

use Atud\Core\Audit;
use Atud\Core\Auth;
use Atud\Core\Config;
use Atud\Core\Csrf;
use Atud\Core\Database;
use Atud\Core\Lab;
use Atud\Core\LoginThrottle;
use Atud\Core\Security;
use Atud\Core\Session;
use Atud\Core\Validator;
use Atud\Core\View;
use PDOException;

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/');
        }

        View::render('login', ['title' => 'Đăng nhập']);
    }

    public function login(): void
    {
        if (!method_is('POST')) {
            redirect('/login');
        }

        if (!Lab::isVulnerable()) {
            Csrf::requireValid($_POST['_csrf'] ?? null);
        }

        $username = (string) ($_POST['username'] ?? '');
        if (!Lab::isVulnerable()) {
            $username = trim($username);
        }
        $password = (string) ($_POST['password'] ?? '');
        $ip = client_ip();
        $user = null;

        if (!Lab::isVulnerable() && LoginThrottle::isLocked($username, $ip)) {
            http_response_code(429);
            Audit::record(null, 'login.locked', 'Tài khoản: ' . substr($username, 0, 50));
            View::render('login', [
                'title' => 'Đăng nhập',
                'error' => 'Tài khoản đang tạm khóa do nhiều lần đăng nhập không thành công. Vui lòng thử lại sau '
                    . LoginThrottle::lockMinutes() . ' phút.',
                'username' => $username,
            ]);
            return;
        }

        if (Lab::isVulnerable()) {
            $query = "SELECT id, username, email, role, is_active FROM users
                      WHERE username = '{$username}' AND password_legacy = MD5('{$password}') AND is_active = 1 LIMIT 1";

            try {
                $user = Database::pdo()->query($query)->fetch();
            } catch (PDOException) {
                $user = null;
            }

            if ($user !== false && $user !== null) {
                $user = (array) $user;
            } else {
                $user = null;
            }
        } elseif (Validator::length($username, 1, 50) && $password !== '') {
            $candidate = Database::one(
                'SELECT id, username, email, role, is_active, password_hash FROM users WHERE username = ? LIMIT 1',
                [$username]
            );

            if ($candidate !== null
                && (int) $candidate['is_active'] === 1
                && password_verify($password, (string) $candidate['password_hash'])) {
                $user = $candidate;
            }
        }

        if ($user === null) {
            LoginThrottle::record($username, $ip, false);
            Audit::record(null, 'login.fail', 'Tài khoản: ' . substr($username, 0, 50));

            View::render('login', [
                'title' => 'Đăng nhập',
                'error' => 'Tên đăng nhập hoặc mật khẩu không đúng.',
                'username' => $username,
            ]);
            return;
        }

        LoginThrottle::record($username, $ip, true);
        LoginThrottle::clearFailures($username, $ip);
        Auth::login($user);
        Audit::record((int) $user['id'], 'login.success', 'Vai trò: ' . $user['role']);

        flash('success', 'Đăng nhập thành công với tài khoản ' . $user['username'] . '.');
        redirect($user['role'] === 'admin' ? '/admin' : '/');
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user !== null) {
            Audit::record((int) $user['id'], 'logout', '');
        }

        Auth::logout();
        Session::start();
        flash('success', 'Đã đăng xuất.');
        redirect('/login');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect('/');
        }

        View::render('register', ['title' => 'Đăng ký tài khoản']);
    }

    public function register(): void
    {
        if (!method_is('POST')) {
            redirect('/register');
        }

        if (!Lab::isVulnerable()) {
            Csrf::requireValid($_POST['_csrf'] ?? null);
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        $errors = [];

        if (!Validator::username($username)) {
            $errors[] = 'Tên đăng nhập gồm 3 đến 50 ký tự chữ, số, dấu chấm, gạch ngang hoặc gạch dưới.';
        }
        if (!Validator::email($email)) {
            $errors[] = 'Địa chỉ email không hợp lệ.';
        }
        if (!Validator::password($password)) {
            $errors[] = Validator::passwordRule();
        }
        if ($password !== $confirm) {
            $errors[] = 'Mật khẩu nhập lại không khớp.';
        }

        if ($errors === [] && Database::count('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?', [$username, $email]) > 0) {
            $errors[] = 'Tên đăng nhập hoặc email đã được sử dụng.';
        }

        if ($errors !== []) {
            View::render('register', [
                'title' => 'Đăng ký tài khoản',
                'errors' => $errors,
                'username' => $username,
                'email' => $email,
            ]);
            return;
        }

        // Đặc quyền tối thiểu: tài khoản tự đăng ký luôn nhận vai trò "user" (độc giả),
        // đúng như đã công bố ở giao diện đăng ký. Vai trò "author" (được phép tự xuất
        // bản bài viết mà không cần quản trị viên duyệt) chỉ do quản trị viên cấp sau
        // khi xác minh, không bao giờ được tự chọn hay tự động cấp qua biểu mẫu công khai.
        Database::run(
            'INSERT INTO users (username, email, password_hash, password_legacy, role) VALUES (?, ?, ?, ?, ?)',
            [$username, $email, password_hash($password, PASSWORD_DEFAULT), md5($password), 'user']
        );

        Audit::record(null, 'register', 'Tài khoản: ' . $username);
        flash('success', 'Đã tạo tài khoản. Hãy đăng nhập.');
        redirect('/login');
    }

}
