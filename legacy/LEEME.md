# Material heredado del repositorio del profesor (solo referencia)

Estos archivos se conservan como referencia, pero **ya no se usan** en ROBLE porque describen o automatizan
una estructura anterior. Ver los reemplazos:

| Heredado | Defecto encontrado | Reemplazo |
|---|---|---|
| `deploy-cliente.sh` | `const SERVER_URL` no define `window.SERVER_URL`; IP por defecto fija en `client.js`; CORS sin puerto ni credenciales | `nodos/cliente/` (nginx reverse proxy) |
| `deploy-servidor.sh` | Usa `database/schema.sql` y `config/database.php` (ya no existen); CORS abierto a un origen | `nodos/servidor/` + `bin/migrate.php` |
| `run.sh`, `setup-db.sh`, `run-pipeline.sh` | Esperan `config/database.php` con credenciales y `schema.sql` | `docker-compose.yml`, `bin/migrate.php`, GitHub Actions |
| `DESPLIEGUE_DOS_NODOS.md`, `INSTALACION_WINDOWS.md`, `INSTRUCCIONES_EJECUCION.md`, `DEVSECOPS.md`, `GUIA_ESTUDIANTE.md` | Describen el flujo anterior | `docs/` y `README.md` |
