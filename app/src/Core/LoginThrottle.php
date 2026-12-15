<?php

declare(strict_types=1);

namespace Atud\Core;

/**
 * Giới hạn số lần đăng nhập sai để chống vét cạn mật khẩu.
 *
 * Ngưỡng và cửa sổ thời gian lấy từ cấu hình .env nên quản trị viên có thể
 * điều chỉnh mà không phải sửa mã nguồn. Ở cấu hình có lỗi, toàn bộ cơ chế
 * bị vô hiệu hóa để trình diễn tấn công vét cạn.
 */
class LoginThrottle
{
    private const DEFAULT_MAX_FAILURES = 5;
    private const DEFAULT_WINDOW_MINUTES = 15;
    private const DEFAULT_LOCK_MINUTES = 15;

    public static function maxFailures(): int
    {
        return self::readInt('LOGIN_MAX_FAILURES', self::DEFAULT_MAX_FAILURES, 1, 1000);
    }

    public static function windowMinutes(): int
    {
        return self::readInt('LOGIN_WINDOW_MINUTES', self::DEFAULT_WINDOW_MINUTES, 1, 1440);
    }

    public static function lockMinutes(): int
    {
        return self::readInt('LOGIN_LOCK_MINUTES', self::DEFAULT_LOCK_MINUTES, 1, 1440);
    }

    /**
     * Số lần đăng nhập sai gần đây trong cửa sổ khóa, dùng cho cả kiểm tra
     * khóa lẫn hiển thị cho quản trị viên.
     */
    public static function recentFailures(string $username, string $ip): int
    {
        // lockMinutes() trả về số nguyên đã kiểm tra và giới hạn, nên nội suy
        // trực tiếp là an toàn và tránh lỗi placeholder trong mệnh đề INTERVAL.
        $minutes = self::lockMinutes();

        return Database::count(
            'SELECT COUNT(*) FROM login_attempts
             WHERE success = 0
               AND created_at >= DATE_SUB(NOW(), INTERVAL ' . $minutes . ' MINUTE)
               AND (username = ? OR ip = ?)',
            [$username, $ip]
        );
    }

    public static function isLocked(string $username, string $ip): bool
    {
        if (Lab::isVulnerable()) {
            return false;
        }

        return self::recentFailures($username, $ip) >= self::maxFailures();
    }

    public static function record(string $username, string $ip, bool $success): void
    {
        Database::run(
            'INSERT INTO login_attempts (username, ip, success) VALUES (?, ?, ?)',
            [substr($username, 0, 50), substr($ip, 0, 45), $success ? 1 : 0]
        );
    }

    public static function clearFailures(string $username, string $ip): void
    {
        if (Lab::isVulnerable()) {
            return;
        }

        Database::run(
            'DELETE FROM login_attempts WHERE success = 0 AND username = ? AND ip = ?',
            [$username, $ip]
        );
    }

    /**
     * Danh sách tài khoản/địa chỉ đang bị khóa tạm, phục vụ trang nhật ký của
     * quản trị viên.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function lockedEntries(): array
    {
        $minutes = self::lockMinutes();
        $max = self::maxFailures();

        return Database::all(
            'SELECT username, ip, COUNT(*) AS failures, MAX(created_at) AS last_attempt
             FROM login_attempts
             WHERE success = 0
               AND created_at >= DATE_SUB(NOW(), INTERVAL ' . $minutes . ' MINUTE)
             GROUP BY username, ip
             HAVING failures >= ' . $max . '
             ORDER BY last_attempt DESC'
        );
    }

    private static function readInt(string $key, int $default, int $min, int $max): int
    {
        $raw = Config::get($key);
        if ($raw === null || !ctype_digit(ltrim($raw, '+'))) {
            return $default;
        }

        $value = (int) $raw;

        return max($min, min($max, $value));
    }
}
