<?php

define('BASE_PATH', __DIR__);

if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
} else {
    // Despliegue sin Composer: autoload por nombre de archivo.
    spl_autoload_register(function (string $class): void {
        foreach (['core', 'config', 'models', 'controllers'] as $dir) {
            $path = BASE_PATH . "/{$dir}/{$class}.php";
            if (is_file($path)) {
                require_once $path;
                return;
            }
        }
    });
}
require_once BASE_PATH . '/core/helpers.php';
