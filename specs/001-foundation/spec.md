# SPEC 001 — Fundación, auditoría y DevSecOps

**Objetivo**: base técnica estable antes de añadir los seis módulos nuevos.

## Alcance
Configuración por entorno, autoload coherente, router seguro, autenticación (login/logout, roles admin/reception),
CSRF, migraciones, módulo Instructores completo, pruebas, workflows sin controles ocultos, docs SDD, tokens ROBLE.

## Reglas
- Sin credenciales en el código. Borrar solo por POST con CSRF y rol admin. Errores internos nunca al navegador.

## Criterios de aceptación
- [x] Miembros, clases y pagos siguen funcionando (rutas conservadas).
- [x] PHP conecta con PostgreSQL por `DB_*`; sin credenciales heredadas.
- [x] Composer/autoload funcionan (`composer validate --strict`, `install`).
- [x] El esquema se crea desde una BD limpia con `bin/migrate.php`, y es idempotente.
- [x] PHPUnit (unitarias + integración) pasa; PHPCS y PHPStan limpios.
- [x] Workflows sin `|| true` ni `continue-on-error`.
- [x] Prueba HTTP: anónimo→302, controlador inexistente→404, GET a acción POST→405, POST sin CSRF→419, login 401/302.

## Auditoría (estado real encontrado)
| Hallazgo | Resolución |
|---|---|
| `composer.json` apuntaba a `src/` inexistente | classmap sobre core/config/models/controllers |
| `config/database.php` / `models/Class.php` no coincidían con la clase (falla en Linux) | renombrados `Database.php`, `ClassModel.php` |
| Credenciales `xavicrip` en código | variables `DB_*`, `.env.example`, `.env` ignorado |
| `die()` con mensaje de excepción | log al servidor + vista de error genérica |
| Router ejecutaba cualquier método público | lista blanca de controlador/acción/método HTTP/rol |
| Borrado por GET sin CSRF | POST + CSRF + rol admin |
| Instructores: modelo/controlador sin tabla, vistas ni ruta | migración 002, 3 vistas, ruta `instructor` |
| CI con `|| true` y `continue-on-error`; rama `develop` | reescritos; PRs a `main` y ramas `feature/**` |
| `deploy.yml` presentado como "deploy a producción" | documentado: solo genera artifact |
| `deploy-cliente.sh`: `const SERVER_URL` ≠ `window.SERVER_URL` | **Registrado**, se corrige con el despliegue de dos nodos |
| Scripts `run.sh`, `setup-db.sh`, `run-pipeline.sh`, `deploy-servidor.sh` usan `database/schema.sql` y `config/database.php` | **Registrado** (obsoletos; usar `bin/migrate.php` / docker-compose) |
