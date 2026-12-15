# Constitución SDD de ROBLE

1. **Arquitectura**: Cliente-Servidor con MVC en PHP; PostgreSQL solo accesible por el backend.
2. **Alcance**: solo lo pedido en el taller; no ampliar con extras no solicitados.
3. **Spec primero**: cada incremento nace en `specs/00N-*/spec.md` con criterios de aceptación verificables.
4. **Seguridad por defecto**: validación en servidor, PDO preparado, escape de salida, CSRF, sesiones seguras, sin secretos en Git.
5. **Pruebas**: cada criterio de aceptación tiene al menos una prueba automatizada o un paso reproducible documentado.
6. **Pipeline honesto**: los controles obligatorios fallan ante errores reales; nunca se debilitan para lograr un check verde.
7. **Git**: siete ramas de spec conservadas, PRs con Squash Merge, historial sin reescribir.
8. **Honestidad**: no se declara completo, probado o grabado lo que no lo está.
