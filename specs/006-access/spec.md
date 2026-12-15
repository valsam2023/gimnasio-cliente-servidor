# SPEC 006 — Gestión de accesos
Pantalla de recepción: buscar miembro (nombre, correo o número), ver vigencia, registrar ingreso/salida; historial con filtros por fecha, miembro y resultado.
## Reglas (validadas en servidor, bajo bloqueo del miembro)
- Vigencia = último pago + duración del tipo de membresía. Se deniega (y se registra el motivo) si el miembro no está activo, no tiene pagos, está vencido o ya tiene un ingreso abierto.
- No se registra salida sin ingreso abierto (índice único parcial garantiza un solo ingreso abierto por miembro).
- Cada evento guarda operador (usuario autenticado), fecha/hora y resultado.
## Criterios
- [x] `AccessTest` (8 pruebas) · [x] mensajes de denegación visibles a recepción (flash de sesión) · [x] POST + CSRF · [x] contadores en el panel
