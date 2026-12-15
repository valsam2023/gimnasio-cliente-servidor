# ROBLE — Sistema de Gestión de Gimnasio

Aplicación Cliente-Servidor en **PHP 8.2 (MVC) + PostgreSQL (PDO)**, desarrollada con SDD en siete specs (`specs/`).
Base: repositorio del profesor `ArquitecturaSoftwareXavicrip/ClienteServidor`.

## Estado
Miembros, clases, pagos e instructores operativos. Los módulos Servicios, Casilleros, Rutinas, Alimentación, Accesos
y Productos se añaden en las specs 002–007 (ver `docs/trazabilidad.md`).

## Arrancar (Docker, recomendado en Windows)
```bash
cp .env.example .env          # edita DB_PASSWORD y ADMIN_PASSWORD
docker compose up -d
docker compose run --rm web composer install
docker compose run --rm web php bin/migrate.php
docker compose run --rm web php bin/create-user.php
# http://localhost:8080  (WEB_PORT en .env)
```

## Verificar
```bash
docker compose run --rm web sh -c "vendor/bin/phpcs && vendor/bin/phpstan analyse && vendor/bin/phpunit"
```

## Documentación
`docs/arquitectura.md` · `docs/devsecops.md` · `docs/despliegue-dos-nodos.md` · `docs/trazabilidad.md` · `AGENTS.md`.
Los documentos heredados del profesor (`GUIA_ESTUDIANTE.md`, `INSTALACION_WINDOWS.md`, …) se conservan como referencia.
