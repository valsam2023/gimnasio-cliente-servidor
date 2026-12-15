# Evidencias y guion del video (5 min)

## Antes de grabar (lo hace la estudiante)
1. Levantar ambos nodos (`docs/despliegue-dos-nodos.md`) y anotar las **IP reales** (`ipconfig`). No usar IP de ejemplo.
2. Cargar datos demo en el servidor (`seed-demo.php`) y crear el usuario administrador con su propia contraseña.
3. Tener abiertas: ambas terminales, el navegador en el cliente y la pestaña *Actions* del repositorio.

| Tiempo | Qué mostrar | Qué decir |
|---|---|---|
| 0:00–0:40 | Portada ROBLE; `ipconfig` en ambos equipos | Cliente-Servidor en dos nodos: IP cliente `<IP_CLIENTE>:8081`, IP servidor `<IP_SERVIDOR>:8080`; HTTP entre nodos |
| 0:40–1:20 | `docker compose ps` en cada nodo; `bin/test-two-nodes.sh` | El cliente sirve CSS/JS y reenvía al servidor; el servidor ejecuta Router → Controlador → Modelo (PDO) → PostgreSQL; la BD no está expuesta |
| 1:20–2:50 | Login; Panel; Servicios; Casilleros (asignar/liberar); Rutinas (semana); Alimentación; Accesos (denegado por vencida); Productos (stock bajo, movimiento); Miembros/Clases/Pagos/Instructores | Cada módulo persiste en PostgreSQL y valida en servidor; tema claro/oscuro y vista móvil |
| 2:50–4:25 | GitHub Actions del PR final y de `main` | Calidad (PSR-12, PHPStan), PHPUnit con PostgreSQL, migraciones, prueba HTTP, dos nodos, Composer Audit, Gitleaks, Semgrep; errores detectados y corregidos (ver abajo) |
| 4:25–5:00 | Repositorio y ramas | Siete specs, siete PR con Squash Merge, ramas conservadas |

## Errores reales que detectó el pipeline y cómo se corrigieron
- SPEC 001: `ci-cd.yml` inválido por una cadena YAML con escape; `smoke-http.sh` sin permiso de ejecución en Linux (falló el job de pruebas).
- SPEC 007: PHPStan y PHPCS detectaron `??` innecesario y líneas largas; Semgrep marcó una instanciación dinámica (falso positivo: la clase sale de la lista blanca del Router, suprimido con justificación).
- Los tests chocaban con datos demo al compartir BD: se aislaron con nombres propios.

## Enlaces de CI (PR → resultado)
Rellenados al integrar cada PR (ver `docs/estado-ejecucion.md`).

## Pendiente
Prueba con dos equipos físicos y la grabación del video: **no realizadas** por el agente.
