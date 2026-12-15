<?php

/** Utilidades comunes a los controladores. */
abstract class Controller
{
    protected function redirect(string $controller, string $action, array $params = []): void
    {
        $query = http_build_query(['controller' => $controller, 'action' => $action] + $params);
        header('Location: /index.php?' . $query);
        exit;
    }

    /** Valida el token CSRF en peticiones que modifican datos. */
    protected function requireCsrf(): void
    {
        if (!Csrf::verify($_POST[Csrf::FIELD] ?? null)) {
            http_response_code(419);
            $message = 'La sesión del formulario expiró. Vuelve atrás y reintenta.';
            require BASE_PATH . '/views/layouts/error.php';
            exit;
        }
    }

    /** Devuelve un identificador entero positivo o null. */
    protected function intId($value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }
}
