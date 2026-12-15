<?php

class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::user() !== null) {
            $this->redirect('dashboard', 'index');
        }
        $error = null;
        require BASE_PATH . '/views/auth/login.php';
    }

    public function authenticate(): void
    {
        $this->requireCsrf();
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username !== '' && $password !== '' && Auth::attempt(new User(), $username, $password)) {
            $this->redirect('dashboard', 'index');
        }
        http_response_code(401);
        $error = 'Usuario o contraseña incorrectos.';
        require BASE_PATH . '/views/auth/login.php';
    }

    public function logout(): void
    {
        $this->requireCsrf();
        Auth::logout();
        header('Location: /index.php?controller=auth&action=login');
        exit;
    }
}
