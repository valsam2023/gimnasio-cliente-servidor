# AGENTS.md — ROBLE (Sistema de Gestión de Gimnasio)

Instrucciones permanentes para agentes. Constitución completa: `docs/constitucion-sdd.md`.

- Repos: `origin` = valsam2023/gimnasio-cliente-servidor (aquí se publica); `upstream` = repo del profesor (**nunca** push).
- Stack: PHP 8.2 + PostgreSQL (PDO) + MVC + Cliente-Servidor. Sin frameworks, sin SPA.
- Flujo Git: 7 ramas `feature/spec-00N-*` desde `main` actualizado, un PR por spec, Squash Merge, **no borrar ramas**,
  sin force push, sin push directo a `main`.
- Cada spec: `specs/00N-*/{spec,plan,tasks}.md` breves + pruebas que cubran los criterios.
- Seguridad: consultas preparadas, `e()` en toda salida, CSRF en POST, borrados solo por POST + rol admin,
  rutas solo vía lista blanca en `core/Router.php`, secretos solo en `.env` (ignorado).
- Base de datos: migraciones incrementales en `database/migrations/NNN_*.sql`, aplicadas con `php bin/migrate.php`.
- Verificación local (sin PHP instalado): `docker compose run --rm web sh -c "vendor/bin/phpcs && vendor/bin/phpstan analyse && vendor/bin/phpunit"`.
- Prohibido: `|| true` / `continue-on-error` en controles obligatorios; declarar algo probado sin ejecutarlo.
