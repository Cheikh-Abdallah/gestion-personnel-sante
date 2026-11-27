<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (!self::has()) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function has(): bool
    {
        return !empty($_SESSION[self::KEY]);
    }

    public static function verify(?string $token): bool
    {
        return self::has() && is_string($token)
            && hash_equals($_SESSION[self::KEY], $token);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}