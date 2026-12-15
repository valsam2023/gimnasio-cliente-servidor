-- Migración 003: servicios del gimnasio (distintos de clases y productos)
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL,
    price NUMERIC(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER CHECK (duration_minutes IS NULL OR duration_minutes > 0),
    modality VARCHAR(20) NOT NULL DEFAULT 'presencial' CHECK (modality IN ('presencial', 'virtual', 'mixta')),
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX IF NOT EXISTS services_name_unique ON services (LOWER(name));
CREATE INDEX IF NOT EXISTS services_category_idx ON services (category);
