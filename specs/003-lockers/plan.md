# Plan SPEC 003
Migración 004 (`lockers`, `locker_assignments`). `Locker` usa `Model::transaction()` (savepoint si ya hay transacción). Controlador `LockerController`
(index/create/store/edit/update/assignForm/assign/release/history). Vistas en `views/lockers/`. CSS de cuadrícula en `roble.css`.
