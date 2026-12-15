<?php

/** Escapa texto para salida HTML. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Elementos de navegación por grupo: [controlador, etiqueta].
 * Solo se muestran los controladores registrados en el Router.
 *
 * @return array<string, array<int, array{0:string,1:string}>>
 */
function nav_items(): array
{
    $groups = [
        'General' => [['dashboard', 'Panel']],
        'Personas' => [['member', 'Miembros'], ['instructor', 'Instructores'], ['access', 'Accesos']],
        'Actividad' => [['class', 'Clases'], ['routine', 'Rutinas'], ['nutrition', 'Alimentación'], ['service', 'Servicios']],
        'Instalaciones' => [['locker', 'Casilleros'], ['product', 'Productos']],
        'Finanzas' => [['payment', 'Pagos']],
    ];
    $routes = Router::routes();
    $out = [];
    foreach ($groups as $group => $items) {
        $visible = array_values(array_filter($items, fn ($i) => isset($routes[$i[0]])));
        if ($visible) {
            $out[$group] = $visible;
        }
    }
    return $out;
}
