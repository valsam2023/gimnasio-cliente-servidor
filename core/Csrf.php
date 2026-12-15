<?php

/** Protección CSRF basada en token de sesión. */
class Csrf
{
    public const FIELD = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION[self::FIELD])) {
            $_SESSION[self::FIELD] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::FIELD];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $submitted): bool
    {
        $expected = $_SESSION[self::FIELD] ?? '';
        return is_string($submitted) && $expected !== '' && hash_equals($expected, $submitted);
    }
}
