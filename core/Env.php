<?php

/**
 * Carga de variables de entorno desde .env (opcional) y el entorno del sistema.
 */
class Env
{
    private static bool $loaded = false;

    public static function load(?string $file = null): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;
        $file = $file ?? dirname(__DIR__) . '/.env';
        if (!is_readable($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\"'");
            if (getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        self::load();
        $value = getenv($key);
        return $value === false ? $default : $value;
    }

    public static function reset(): void
    {
        self::$loaded = false;
    }
}
