# SPEC 004 — Ejercicios y rutinas
Catálogo de ejercicios (nombre único, grupo muscular, nivel, activo/inactivo); rutinas con instructor responsable y estado (activa/archivada);
plan semanal lunes–domingo con series, repeticiones, duración y descanso; asignación de rutinas a miembros con inicio/fin.
## Reglas
- Solo se editan rutinas activas; solo ejercicios activos entran al plan; rangos validados en servidor y con CHECK en PostgreSQL.
- Asignar exige rutina activa con al menos un ejercicio y miembro activo; sin duplicado activo (índice único parcial); finalizar permite reasignar.
## Criterios
- [x] `RoutineTest` (5 pruebas) · [x] vista semanal por día · [x] operaciones de escritura solo POST + CSRF
