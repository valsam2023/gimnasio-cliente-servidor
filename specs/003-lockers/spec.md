# SPEC 003 — Casilleros
CRUD de casilleros (código único sin distinguir mayúsculas, zona, estado, notas), asignar/liberar a miembros, historial, ocupación, filtros y cuadrícula visual con leyenda (estado por texto, borde y patrón, no solo color).
## Reglas
- Un casillero tiene una sola asignación activa (índice único parcial en PostgreSQL + `SELECT … FOR UPDATE`).
- No se asigna en mantenimiento/fuera de servicio/ocupado. Un miembro tiene un solo casillero activo y debe estar activo.
- Liberar no borra historial (`released_at`). Un casillero ocupado no cambia de estado hasta liberarlo. Operaciones en transacción.
## Criterios
- [x] reglas cubiertas por `LockerTest` (8 pruebas) · [x] rutas asignar/liberar solo POST+CSRF · [x] ocupación en el panel
