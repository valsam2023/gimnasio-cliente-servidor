-- Migración 006: planes de alimentación semanales y su asignación (con historial)
CREATE TABLE IF NOT EXISTS meal_plans (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    notes TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'archived')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX IF NOT EXISTS meal_plans_name_unique ON meal_plans (LOWER(name));

CREATE TABLE IF NOT EXISTS meal_plan_items (
    id SERIAL PRIMARY KEY,
    plan_id INTEGER NOT NULL REFERENCES meal_plans(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    meal_name VARCHAR(100) NOT NULL,
    foods TEXT NOT NULL,
    portions VARCHAR(100),
    meal_time TIME,
    notes TEXT
);
CREATE INDEX IF NOT EXISTS meal_plan_items_plan_idx ON meal_plan_items (plan_id, day_of_week, meal_time);

CREATE TABLE IF NOT EXISTS member_meal_plans (
    id SERIAL PRIMARY KEY,
    plan_id INTEGER NOT NULL REFERENCES meal_plans(id),
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    start_date DATE NOT NULL DEFAULT CURRENT_DATE,
    end_date DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'finished')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_date IS NULL OR end_date >= start_date)
);
-- Un miembro tiene un solo plan vigente a la vez.
CREATE UNIQUE INDEX IF NOT EXISTS member_meal_plans_active_unique ON member_meal_plans (member_id) WHERE status = 'active';
