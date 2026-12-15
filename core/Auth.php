<?php

/** Sesiones seguras y autenticación basada en la tabla users. */
class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = Env::get('SESSION_SECURE', '0') === '1'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_name('ROBLESESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    /** @return array{id:int,username:string,role:string}|null */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function attempt(User $users, string $username, string $password): bool
    {
        $row = $users->findByUsername($username);
        // Verificación con hash ficticio si el usuario no existe: tiempo similar.
        $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsaltuOcrlwh/5Tj6yP4h8o0yJH6o5K3pS';
        $ok = password_verify($password, $hash);
        if (!$row || !$ok || !$row['active']) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $row['id'],
            'username' => $row['username'],
            'role' => $row['role'],
        ];
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $p['path'],
                'secure' => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }
}
