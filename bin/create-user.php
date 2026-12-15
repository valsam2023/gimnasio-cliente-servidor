<?php

/**
 * Crea un usuario. Uso: ADMIN_USER=... ADMIN_PASSWORD=... [ADMIN_ROLE=admin] php bin/create-user.php
 * La contraseña llega por entorno: no queda en el repositorio ni en el historial.
 */

require dirname(__DIR__) . '/bootstrap.php';
Env::load();

$user = Env::get('ADMIN_USER');
$pass = Env::get('ADMIN_PASSWORD');
$role = Env::get('ADMIN_ROLE', 'admin');
if (!$user || !$pass || strlen($pass) < 10) {
    fwrite(STDERR, "Define ADMIN_USER y ADMIN_PASSWORD (mínimo 10 caracteres).\n");
    exit(1);
}
$model = new User();
if ($model->findByUsername($user)) {
    echo "El usuario ya existe: {$user}\n";
    exit(0);
}
$model->create($user, $pass, $role);
echo "Usuario creado: {$user} ({$role})\n";
