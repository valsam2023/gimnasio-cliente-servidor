# SPEC 002 — Servicios (+ shell visual ROBLE y panel)
Catálogo de servicios del gimnasio, distinto de clases y productos.
- Crear, listar, consultar, editar, desactivar/reactivar. Campos: nombre (único, sin distinguir mayúsculas), descripción,
  categoría (lista fija), precio ≥ 0, duración (min, opcional), modalidad, estado.
- Búsqueda por texto, filtro por categoría y estado (por defecto solo activos).
- Validación en servidor (422 con errores junto al campo); CHECK y UNIQUE en PostgreSQL.
- Incluye: identidad visual (tokens claro/oscuro, logo SVG, selector de tema, sidebar responsive) y panel con datos reales.
## Criterios
- [x] Persistencia en PostgreSQL · [x] validación servidor · [x] filtros · [x] inactivos no se muestran como disponibles
- [x] Pruebas de modelo (`ServiceTest`) y router
