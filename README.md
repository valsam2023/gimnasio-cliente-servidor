# ROBLE — Sistema de Gestión de Gimnasio

Aplicación Cliente-Servidor en **PHP 8.2 (MVC) + PostgreSQL (PDO)**, desarrollada con Specification-Driven Development en siete specs (`specs/`).
Base: repositorio del profesor `ArquitecturaSoftwareXavicrip/ClienteServidor`.

**Módulos:** miembros, instructores, clases, pagos (originales) · servicios · casilleros · rutinas y ejercicios · alimentación semanal · accesos · productos e inventario · panel con datos reales.

## Arrancar en local (Docker; no requiere PHP ni PostgreSQL instalados)
```bash
cp .env.example .env            # edita DB_PASSWORD y ADMIN_PASSWORD (mín. 10 caracteres)
docker compose up -d
docker compose run --rm web composer install
docker compose run --rm web php bin/migrate.php
docker compose run --rm web php bin/create-user.php     # crea el usuario de ADMIN_USER/ADMIN_PASSWORD
# Datos de demostración (opcional; exige APP_ENV=demo en .env):
docker compose run --rm web php bin/seed-demo.php
# → http://localhost:8080 (puerto configurable con WEB_PORT)
```
Roles: `admin` (puede borrar) y `reception`. Las contraseñas nunca van en Git.

## Verificar
```bash
docker compose run --rm -e DB_HOST=db web sh -c "composer dump-autoload -q; vendor/bin/phpcs; vendor/bin/phpstan analyse; vendor/bin/phpunit"
bin/smoke-http.sh http://localhost:8080 <usuario> <clave>
```

## Dos nodos (cliente nginx → servidor PHP → PostgreSQL)
`docs/despliegue-dos-nodos.md` · prueba: `bin/test-two-nodes.sh`.

## Documentación
`docs/arquitectura.md` · `docs/devsecops.md` · `docs/trazabilidad.md` · `docs/sistema-de-diseno.md` · `docs/identidad-roble.md` ·
`docs/recursos-visuales.md` · `docs/evidencias-video.md` · `docs/estado-ejecucion.md` · `AGENTS.md`. Material heredado: `legacy/`.
