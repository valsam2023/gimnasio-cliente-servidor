# Despliegue en dos nodos — ESTADO: pendiente de corrección y prueba (spec posterior)
**No probado con dos equipos reales.** Defectos conocidos del material heredado:
1. `deploy-cliente.sh`: `const SERVER_URL` no define `window.SERVER_URL`; `client.js` cae a una IP por defecto fija.
2. CORS usa `Allow-Origin http://$CLIENTE_IP` sin puerto y sin `Allow-Credentials` (necesario con sesión por cookie).
3. `deploy-servidor.sh` usa `database/schema.sql` y `config/database.php`, que ya no existen (ver migraciones y `.env`).
4. Los scripts son Bash; en Windows se requiere guía manual (Apache/XAMPP).
Se resolverán y probarán con IP reales antes de la entrega; hasta entonces no se afirma que funcione.
