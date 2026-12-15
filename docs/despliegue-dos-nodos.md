# Despliegue en dos nodos (Cliente-Servidor)

## Decisión arquitectónica
El material heredado hacía peticiones *cross-origin* desde HTML estático (CORS + `window.SERVER_URL`). Con sesión por cookie, CSRF y vistas
renderizadas en el servidor eso obliga a abrir CORS con credenciales, es frágil y reduce la seguridad. La alternativa segura más simple
compatible con el enunciado:

```
Navegador ──HTTP──► NODO CLIENTE (nginx :8081)  ──HTTP──► NODO SERVIDOR (PHP MVC :8080) ──PDO──► PostgreSQL (solo red interna)
                    · sirve /assets (CSS, JS, imágenes)      · Router → Controlador → Modelo → Vista
                    · reenvía el resto al servidor           · sesiones, CSRF, validación, reglas de negocio
                    · sin credenciales de BD                 · PostgreSQL sin puertos publicados
```
El navegador solo habla con un origen (el cliente), así que **no hace falta CORS** (el servidor no envía cabeceras CORS: cualquier otro origen queda
denegado por defecto) y la autenticación, las cookies HttpOnly y el CSRF funcionan sin debilitarse.

## Requisitos
Docker (Docker Desktop en Windows) en ambos nodos y una copia del repositorio en cada uno (el cliente monta `public/assets`).

## Nodo servidor (equipo 2)
```powershell
cd nodos\servidor
copy .env.example .env        # edita DB_PASSWORD, ADMIN_USER y ADMIN_PASSWORD (mín. 10 caracteres)
docker compose up -d --build  # instala dependencias, aplica migraciones y arranca PHP en :8080
docker compose exec web php bin/create-user.php
ipconfig                      # anota la IP real del servidor
```
Firewall: permitir **solo** al nodo cliente (PostgreSQL no se publica).
```powershell
New-NetFirewallRule -DisplayName "ROBLE servidor" -Direction Inbound -Protocol TCP -LocalPort 8080 -RemoteAddress <IP_DEL_CLIENTE> -Action Allow
```
Linux: `sudo ufw allow from <IP_DEL_CLIENTE> to any port 8080 proto tcp`.

Datos de demostración (opcional, solo para la demo): poner `APP_ENV=demo` en `.env`, `docker compose up -d`, luego
`docker compose exec web php bin/seed-demo.php` (idempotente) y volver a `APP_ENV=production`.

## Nodo cliente (equipo 1)
```powershell
cd nodos\cliente
copy .env.example .env        # SERVER_URL=http://<IP_DEL_SERVIDOR>:8080
docker compose up -d
New-NetFirewallRule -DisplayName "ROBLE cliente" -Direction Inbound -Protocol TCP -LocalPort 8081 -Action Allow
```
Abrir `http://<IP_DEL_CLIENTE>:8081` desde cualquier navegador de la red.

## Verificación (comandos reproducibles)
```bash
bin/test-two-nodes.sh http://<IP_DEL_CLIENTE>:8081 <usuario> <clave> <IP_DEL_SERVIDOR>
```
Comprueba: assets servidos por el nodo cliente (`X-Roble-Node: cliente`), home vía HTTP al servidor, login/CSRF/router, creación y consulta de un
registro (Servicios) persistido en PostgreSQL, rechazo 422 de datos inválidos y que `5432` no responde desde el cliente.
Servidor caído: el cliente devuelve 502 con la página «Servidor no disponible» y se recupera al volver el servidor.

## Estado real de las pruebas
| Prueba | Resultado |
|---|---|
| `bin/test-two-nodes.sh` con las pilas `nodos/servidor` y `nodos/cliente` (Docker, **un solo equipo**, localhost) | superada |
| Mismo script en el pipeline (job «Dos nodos») | ver enlaces en `docs/evidencias-video.md` |
| Servidor detenido → 502 «Servidor no disponible» → recuperación | comprobado en un solo equipo |
| **Dos equipos físicos con IP reales** | **PENDIENTE (lo hace la estudiante)**; no hay IP registradas |

Notas: PHP usa su servidor integrado (suficiente para el taller; en producción usar PHP-FPM + nginx/Apache y HTTPS con `SESSION_SECURE=1`).
