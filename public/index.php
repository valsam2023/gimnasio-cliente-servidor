<?php

/**
 * Punto de entrada (SERVIDOR). Flujo: petición HTTP -> Router (lista blanca)
 * -> Controlador -> Modelo (PDO/PostgreSQL) -> Vista -> respuesta HTTP.
 */

require dirname(__DIR__) . '/bootstrap.php';

Env::load();
Auth::startSession();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$controller = is_string($_GET['controller'] ?? null) ? $_GET['controller'] : (Auth::user() ? 'dashboard' : 'home');
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'index';

$result = Router::resolve($controller, $action, $method, Auth::user());

if ($result['status'] === 302) {
    header('Location: ' . $result['redirect']);
    exit;
}
if ($result['status'] !== 200) {
    http_response_code($result['status']);
    if (isset($result['allow'])) {
        header('Allow: ' . $result['allow']);
    }
    $messages = [404 => 'Página no encontrada.', 403 => 'No tienes permiso para esta acción.', 405 => 'Método no permitido.'];
    $message = $messages[$result['status']] ?? 'Solicitud no válida.';
    require BASE_PATH . '/views/layouts/error.php';
    exit;
}

try {
    // La clase proviene de la lista blanca de Router::routes(), nunca directamente de la petición.
    $instance = new $result['class'](); // nosemgrep: php.lang.security.injection.tainted-object-instantiation.tainted-object-instantiation
    $instance->{$result['action']}();
} catch (Throwable $e) {
    error_log('Error del servidor: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $message = 'Ocurrió un error interno. Inténtalo de nuevo más tarde.';
    require BASE_PATH . '/views/layouts/error.php';
}
