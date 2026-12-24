<?php

/**
 * 管理员密码规则：至少 6 位；只允许 ASCII 英文字母、数字和常见英文符号；
 * 不能包含 123/234/…、987/876/… 或 111/222/… 这类连续/重复数字段。
 * 返回空字符串表示通过，否则返回可直接展示给用户的错误信息。
 */
if (!function_exists('shop_admin_password_error')) {
    function shop_admin_password_error($password) {
        $pw = (string)$password;
        $len = strlen($pw);
        if ($len < 6) return '管理员密码至少 6 位';
        if ($len > 128) return '管理员密码不能超过 128 位';
        if (!preg_match('/^[\x21-\x7E]+\z/', $pw)) {
            return '管理员密码只能使用英文大小写字母、数字和常见英文符号，不能包含中文或空格';
        }
        for ($i = 0; $i + 2 < $len; $i++) {
            $a = ord($pw[$i]);
            $b = ord($pw[$i + 1]);
            $c = ord($pw[$i + 2]);
            if ($a < 48 || $a > 57 || $b < 48 || $b > 57 || $c < 48 || $c > 57) continue;
            if (($b === $a + 1 && $c === $b + 1)
                || ($b === $a - 1 && $c === $b - 1)
                || ($a === $b && $b === $c)) {
                return '管理员密码不能包含 123、321、111 这类连续或重复的数字段';
            }
        }
        return '';
    }
}

if (!function_exists('shop_admin_username_error')) {
    function shop_admin_username_error($username) {
        $name = (string)$username;
        if (!preg_match('/^[A-Za-z0-9_-]{2,32}\z/', $name)) {
            return '管理员账号需 2-32 位，只能使用英文字母、数字、下划线或短横线';
        }
        return '';
    }
}
