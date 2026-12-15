<?php

class Routine extends Model
{
    public const DAYS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    /**
     * @param array{q?:string,level?:string,status?:string} $f
     * @return array<int, array<string, mixed>>
     */
    public function search(array $f = []): array
    {
        $w = [];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $w[] = 'r.name ILIKE :q';
            $p['q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if (isset(Exercise::LEVELS[$f['level'] ?? ''])) {
            $w[] = 'r.level = :l';
            $p['l'] = $f['level'];
        }
        if (in_array($f['status'] ?? 'active', ['active', 'archived'], true)) {
            $w[] = 'r.status = :s';
            $p['s'] = $f['status'] ?? 'active';
        }
        $sql = 'SELECT r.*, i.name AS instructor_name,
                  (SELECT COUNT(*) FROM routine_exercises re WHERE re.routine_id = r.id) AS exercise_count,
                  (SELECT COUNT(*) FROM member_routines mr WHERE mr.routine_id = r.id AND mr.status = \'active\') AS member_count
                FROM routines r LEFT JOIN instructors i ON i.id = r.instructor_id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY r.name';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT r.*, i.name AS instructor_name FROM routines r LEFT JOIN instructors i ON i.id = r.instructor_id WHERE r.id = :id'
        );
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    public function nameExists(string $name, ?int $exclude = null): bool
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM routines WHERE LOWER(name) = LOWER(:n) AND id <> :id');
        $s->execute(['n' => $name, 'id' => $exclude ?? 0]);
        return (int) $s->fetchColumn() > 0;
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $s = $this->db->prepare(
            'INSERT INTO routines (name, description, level, instructor_id, status)
             VALUES (:name, :description, :level, :instructor, :status) RETURNING id'
        );
        $s->execute($this->bind($d));
        return (int) $s->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): void
    {
        $s = $this->db->prepare(
            'UPDATE routines SET name = :name, description = :description, level = :level, instructor_id = :instructor,
             status = :status WHERE id = :id'
        );
        $s->execute($this->bind($d) + ['id' => $id]);
    }

    /** @return array<int, array<int, array<string, mixed>>> ejercicios agrupados por día (1..7) */
    public function plan(int $routineId): array
    {
        $s = $this->db->prepare(
            'SELECT re.*, e.name, e.muscle_group FROM routine_exercises re JOIN exercises e ON e.id = re.exercise_id
             WHERE re.routine_id = :r ORDER BY re.day_of_week, re.position, re.id'
        );
        $s->execute(['r' => $routineId]);
        $plan = array_fill_keys(array_keys(self::DAYS), []);
        foreach ($s->fetchAll() as $row) {
            $plan[(int) $row['day_of_week']][] = $row;
        }
        return $plan;
    }

    /** @param array<string, mixed> $d @throws DomainException */
    public function addExercise(int $routineId, array $d): int
    {
        return $this->transaction(function () use ($routineId, $d): int {
            $r = $this->db->prepare('SELECT status FROM routines WHERE id = :id FOR UPDATE');
            $r->execute(['id' => $routineId]);
            if ($r->fetchColumn() !== 'active') {
                throw new DomainException('Solo se pueden editar rutinas activas.');
            }
            $e = $this->db->prepare('SELECT active FROM exercises WHERE id = :id');
            $e->execute(['id' => $d['exercise_id']]);
            $active = $e->fetchColumn();
            if ($active === false || !$active) {
                throw new DomainException('El ejercicio no existe o está inactivo.');
            }
            $pos = $this->db->prepare(
                'SELECT COALESCE(MAX(position), 0) + 1 FROM routine_exercises WHERE routine_id = :r AND day_of_week = :d'
            );
            $pos->execute(['r' => $routineId, 'd' => $d['day_of_week']]);
            $ins = $this->db->prepare(
                'INSERT INTO routine_exercises (routine_id, exercise_id, day_of_week, position, sets, reps, duration_seconds, rest_seconds)
                 VALUES (:r, :e, :d, :pos, :sets, :reps, :dur, :rest) RETURNING id'
            );
            $ins->execute([
                'r' => $routineId, 'e' => $d['exercise_id'], 'd' => $d['day_of_week'], 'pos' => (int) $pos->fetchColumn(),
                'sets' => $d['sets'], 'reps' => $d['reps'],
                'dur' => ($d['duration_seconds'] ?? '') === '' ? null : $d['duration_seconds'], 'rest' => $d['rest_seconds'],
            ]);
            return (int) $ins->fetchColumn();
        });
    }

    public function removeExercise(int $routineId, int $rowId): void
    {
        $s = $this->db->prepare('DELETE FROM routine_exercises WHERE id = :id AND routine_id = :r');
        $s->execute(['id' => $rowId, 'r' => $routineId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function assignments(int $routineId): array
    {
        $s = $this->db->prepare(
            'SELECT mr.*, m.name AS member_name FROM member_routines mr JOIN members m ON m.id = mr.member_id
             WHERE mr.routine_id = :r ORDER BY mr.status, mr.start_date DESC, mr.id DESC'
        );
        $s->execute(['r' => $routineId]);
        return $s->fetchAll();
    }

    /** @throws DomainException */
    public function assign(int $routineId, int $memberId, string $startDate): int
    {
        return $this->transaction(function () use ($routineId, $memberId, $startDate): int {
            $r = $this->db->prepare('SELECT status FROM routines WHERE id = :id');
            $r->execute(['id' => $routineId]);
            if ($r->fetchColumn() !== 'active') {
                throw new DomainException('La rutina no está activa.');
            }
            $c = $this->db->prepare('SELECT COUNT(*) FROM routine_exercises WHERE routine_id = :id');
            $c->execute(['id' => $routineId]);
            if ((int) $c->fetchColumn() === 0) {
                throw new DomainException('La rutina no tiene ejercicios todavía.');
            }
            $m = $this->db->prepare('SELECT status FROM members WHERE id = :id');
            $m->execute(['id' => $memberId]);
            if ($m->fetchColumn() !== 'active') {
                throw new DomainException('El miembro no existe o no está activo.');
            }
            $dup = $this->db->prepare(
                "SELECT COUNT(*) FROM member_routines WHERE member_id = :m AND routine_id = :r AND status = 'active'"
            );
            $dup->execute(['m' => $memberId, 'r' => $routineId]);
            if ((int) $dup->fetchColumn() > 0) {
                throw new DomainException('El miembro ya tiene esta rutina activa.');
            }
            $i = $this->db->prepare(
                'INSERT INTO member_routines (routine_id, member_id, start_date) VALUES (:r, :m, :d) RETURNING id'
            );
            $i->execute(['r' => $routineId, 'm' => $memberId, 'd' => $startDate]);
            return (int) $i->fetchColumn();
        });
    }

    public function finishAssignment(int $assignmentId): void
    {
        $s = $this->db->prepare(
            "UPDATE member_routines SET status = 'finished', end_date = GREATEST(CURRENT_DATE, start_date)
             WHERE id = :id AND status = 'active'"
        );
        $s->execute(['id' => $assignmentId]);
    }

    /** @param array<string, mixed> $d */
    private function bind(array $d): array
    {
        return [
            'name' => $d['name'],
            'description' => ($d['description'] ?? '') === '' ? null : $d['description'],
            'level' => $d['level'],
            'instructor' => ($d['instructor_id'] ?? '') === '' ? null : (int) $d['instructor_id'],
            'status' => $d['status'],
        ];
    }
}
