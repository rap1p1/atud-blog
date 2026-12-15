<?php

declare(strict_types=1);

namespace Atud\Core;

class Validator
{
    public static function email(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false && strlen($value) <= 190;
    }

    public static function username(string $value): bool
    {
        return preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $value) === 1;
    }

    public static function length(string $value, int $min, int $max): bool
    {
        $length = strlen($value);

        return $length >= $min && $length <= $max;
    }

    /**
     * Chính sách mật khẩu phụ thuộc cấu hình.
     *
     * - Cấu hình CÓ LỖI (vulnerable): lỏng (tối thiểu 6 ký tự) để có thể tạo
     *   tài khoản mật khẩu yếu phục vụ demo tấn công vét cạn.
     * - Cấu hình ĐÃ VÁ (fixed): mật khẩu mạnh theo chuẩn an toàn hiện nay —
     *   đây là biện pháp gốc chống vét cạn (mật khẩu mạnh không nằm trong các
     *   từ điển), đồng thời giảm phụ thuộc vào khóa tài khoản (vốn có rủi ro DoS).
     */
    public static function password(string $value): bool
    {
        if (Lab::isVulnerable()) {
            return strlen($value) >= 6 && strlen($value) <= 128;
        }

        return self::strongPassword($value);
    }

    /**
     * Mật khẩu mạnh: 12–128 ký tự, có đủ ít nhất 3 trong 4 nhóm (chữ thường,
     * chữ hoa, chữ số, ký tự đặc biệt), và không chứa cụm phổ biến/dễ đoán.
     */
    public static function strongPassword(string $value): bool
    {
        $len = strlen($value);
        if ($len < 12 || $len > 128) {
            return false;
        }

        $classes = 0;
        $classes += preg_match('/[a-z]/', $value);
        $classes += preg_match('/[A-Z]/', $value);
        $classes += preg_match('/[0-9]/', $value);
        $classes += preg_match('/[^A-Za-z0-9]/', $value);
        if ($classes < 3) {
            return false;
        }

        $lower = strtolower($value);
        // Lưu ý: không được thêm chuỗi rỗng '' vào danh sách này — str_contains($x, '')
        // luôn trả về true trong PHP, khiến MỌI mật khẩu bị từ chối (lỗi fail-closed
        // thật đã phát hiện khi kiểm thử trực tiếp chế độ đã vá).
        $blocklist = ['password', '123456', '12345678', 'qwerty', 'admin', 'iloveyou', 'welcome', 'abc123', 'letmein', 'matkhau'];
        foreach ($blocklist as $bad) {
            if ($bad !== '' && str_contains($lower, $bad)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Mô tả chính sách mật khẩu hiện hành để hiển thị cho người dùng.
     */
    public static function passwordRule(): string
    {
        if (Lab::isVulnerable()) {
            return 'Mật khẩu phải có từ 6 đến 128 ký tự.';
        }

        return 'Mật khẩu phải từ 12 đến 128 ký tự, gồm ít nhất 3 trong 4 nhóm: chữ thường, chữ hoa, chữ số, ký tự đặc biệt; không chứa cụm phổ biến (ví dụ password, 123456).';
    }

    public static function integerId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $id = (int) $value;

            return $id > 0 ? $id : null;
        }

        return null;
    }
}
