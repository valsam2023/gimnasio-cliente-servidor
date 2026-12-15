# Sistema de diseño
- **Tokens** en `public/assets/css/roble.css` (`--bg`, `--surface`, `--forest`, `--copper`, `--ink`, `--muted`, `--line`, estados `--ok/--warn/--danger`) con variantes `[data-theme="light|dark"]`.
- **Tema**: `theme.js` (en `<head>`, sin parpadeo) guarda `light | dark | system` en `localStorage`; el botón del topbar cicla (sol, luna, pantalla) y respeta `prefers-color-scheme`.
- **Tipografía**: Georgia (títulos, cifras), Segoe UI/system-ui (texto). **Componentes**: botones (`btn-primary|secondary|danger|copper`, `loading`), formularios con error junto al campo, filtros,
  tablas con scroll (y `table-stack` apilada en móvil), tarjetas, insignias, alertas, cuadrícula de casilleros (estado por texto + borde, no solo color), semana de 7 días.
- **Estados**: hover, `:focus-visible` (anillo cobre), active, disabled, loading, vacío útil. Animaciones discretas; `prefers-reduced-motion` las desactiva.
- **Responsive**: sidebar fija ≥ 901 px y menú hamburguesa debajo; revisado a 375 y 1440 px en ambos temas (`bin/screenshots.py`).
