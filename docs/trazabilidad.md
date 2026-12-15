# Trazabilidad
| Requisito del profesor | Spec | Implementación | Prueba |
|---|---|---|---|
| Base MVC/Cliente-Servidor, seguridad, pipeline | 001 | `core/`, `bootstrap.php`, migraciones 001-002, workflows | `RouterTest`, `CsrfTest`, `SchemaTest`, `bin/smoke-http.sh` |
| Servicios | 002 | `Service`, `ServiceController`, `views/services` | `ServiceTest` |
| Casilleros | 003 | `Locker`, `LockerController`, migración 004 | `LockerTest` |
| Rutinas de ejercicios | 004 | `Exercise`, `Routine`, controladores, migración 005 | `RoutineTest` |
| Alimentación (dieta semanal) | 005 | `MealPlan`, `NutritionController`, migración 006 | `MealPlanTest` |
| Accesos | 006 | `Access`, `AccessController`, migración 007 | `AccessTest` |
| Productos | 007 | `Product`, `ProductController`, migración 008 | `ProductTest` |
| Conservar miembros, clases, pagos (+ instructores completado) | 001 | controladores/vistas originales adaptados a CSRF/POST | `SchemaTest`, smoke |
| Dos nodos | 007 | `nodos/`, `bin/test-two-nodes.sh`, job «Dos nodos» en CI | `bin/test-two-nodes.sh` (un equipo); **físico: pendiente** |
| DevSecOps | 001–007 | `.github/workflows/` | ver `docs/devsecops.md` |
| Video de 5 min | — | guion en `docs/evidencias-video.md` | **pendiente (estudiante)** |
