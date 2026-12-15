# Arquitectura
Cliente (navegador) → HTTP → `public/index.php` → `Router` (lista blanca) → Controlador → Modelo (PDO) → PostgreSQL → Vista → respuesta.
- Vistas no acceden a la BD; JavaScript no tiene credenciales.
- Autenticación por sesión (`ROBLESESSID`, HttpOnly, SameSite=Lax); roles `admin` y `reception`.
- CSRF obligatorio en POST; borrado solo POST + admin. Errores internos se registran con `error_log`, no se muestran.
