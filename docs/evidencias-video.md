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
| Spec | PR | Commit en `main` | Checks |
|---|---|---|---|
| 001 | [#1](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/1) | `8696fa8` | [ver checks](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/1/checks) — todos SUCCESS al integrar |
| 002 | [#2](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/2) | `2245030` | [ver checks](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/2/checks) — todos SUCCESS al integrar |
| 003 | [#3](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/3) | `e2d2f85` | [ver checks](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/3/checks) — todos SUCCESS al integrar |
| 004 | [#4](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/4) | `040f9f8` | [ver checks](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/4/checks) — todos SUCCESS al integrar |
| 005 | [#5](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/5) | `04620a4` | [ver checks](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/5/checks) — todos SUCCESS al integrar |
| 006 | [#6](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/6) | `104cc89` | [ver checks](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/6/checks) — todos SUCCESS al integrar |
| 007 | [#7](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/7) | `(al integrar)` | [ver checks](https://github.com/valsam2023/gimnasio-cliente-servidor/pull/7/checks) — todos SUCCESS al integrar |

Pipelines en general: https://github.com/valsam2023/gimnasio-cliente-servidor/actions. Pipeline final de `main`: se consulta en esa página tras integrar la SPEC 007 (workflows «CI - ROBLE», «Seguridad - ROBLE» y «Paquete de despliegue»).

## Pendiente
Prueba con dos equipos físicos y la grabación del video: **no realizadas** por el agente.
