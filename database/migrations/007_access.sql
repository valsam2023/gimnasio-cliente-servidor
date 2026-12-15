-- Migración 007: registro de accesos (ingresos/salidas) de miembros
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    entry_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    exit_at TIMESTAMP,
    result VARCHAR(10) NOT NULL CHECK (result IN ('allowed', 'denied')),
    denial_reason VARCHAR(200),
    operator_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    CHECK (exit_at IS NULL OR exit_at >= entry_at),
    CHECK ((result = 'denied' AND denial_reason IS NOT NULL AND exit_at IS NULL) OR (result = 'allowed' AND denial_reason IS NULL))
);
-- Solo un ingreso abierto (sin salida) por miembro.
CREATE UNIQUE INDEX IF NOT EXISTS access_open_unique ON access_logs (member_id) WHERE result = 'allowed' AND exit_at IS NULL;
CREATE INDEX IF NOT EXISTS access_logs_entry_idx ON access_logs (entry_at DESC);
