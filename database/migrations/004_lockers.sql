-- Migración 004: casilleros y su historial de asignaciones
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    code VARCHAR(20) NOT NULL,
    zone VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'available'
        CHECK (status IN ('available', 'occupied', 'maintenance', 'out_of_service')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX IF NOT EXISTS lockers_code_unique ON lockers (UPPER(code));

CREATE TABLE IF NOT EXISTS locker_assignments (
    id SERIAL PRIMARY KEY,
    locker_id INTEGER NOT NULL REFERENCES lockers(id),
    member_id INTEGER NOT NULL REFERENCES members(id),
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    released_at TIMESTAMP,
    notes TEXT,
    CHECK (released_at IS NULL OR released_at >= assigned_at)
);
-- Un casillero solo puede tener una asignación activa, y un miembro solo un casillero activo.
CREATE UNIQUE INDEX IF NOT EXISTS locker_active_unique ON locker_assignments (locker_id) WHERE released_at IS NULL;
CREATE UNIQUE INDEX IF NOT EXISTS locker_member_active_unique ON locker_assignments (member_id) WHERE released_at IS NULL;
CREATE INDEX IF NOT EXISTS locker_assignments_member_idx ON locker_assignments (member_id);
