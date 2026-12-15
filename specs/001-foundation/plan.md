# Plan SPEC 001
- `core/`: Env, Auth (sesión segura), Csrf, Router (lista blanca, función pura testeable), Controller base, helpers `e()`.
- `bootstrap.php`: usa `vendor/autoload.php` o autoload por directorio (despliegue sin Composer).
- `database/migrations/001` (base) y `002` (users, instructors); `bin/migrate.php` registra en `schema_migrations`.
- Usuario inicial: `bin/create-user.php` con `ADMIN_USER`/`ADMIN_PASSWORD` por entorno (sin contraseñas en Git).
- Verificación en contenedor (`docker/php.Dockerfile`, `docker-compose.yml`); PostgreSQL no se publica al host.
- CI: `quality` (composer validate, php -l, PHPCS, PHPStan), `tests` (PostgreSQL 16, migraciones, PHPUnit, `bin/smoke-http.sh`),
  `build` (paquete). Seguridad: Composer Audit, Gitleaks, Semgrep.
