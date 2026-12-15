# SPEC 007 — Productos, inventario y cierre integral
- **Productos**: CRUD, SKU único, categorías, precio, stock mínimo, desactivar/reactivar, filtros y alerta de stock bajo.
- **Inventario**: entradas, salidas y ajustes (motivo obligatorio) en transacción con bloqueo de fila; guarda stock antes/después y operador;
  nunca negativo (CHECK + validación); movimientos inmutables (trigger): los errores se corrigen con ajustes.
- **Cierre integral**: home pública con fotografía, login, seeder demo idempotente (solo `APP_ENV=demo`), revisión visual 375/1440 px en ambos temas,
  despliegue en dos nodos (nginx → PHP → PostgreSQL) con prueba y job de CI, material heredado movido a `legacy/`.
## Criterios
- [x] `ProductTest` (8) · [x] seeder idempotente · [x] `bin/test-two-nodes.sh` · [x] revisión visual con capturas Playwright · [ ] dos equipos físicos (estudiante)
