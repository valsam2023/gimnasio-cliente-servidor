<?php

class MealPlan extends Model
{
    /**
     * @param array{q?:string,status?:string} $f
     * @return array<int, array<string, mixed>>
     */
    public function search(array $f = []): array
    {
        $w = [];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $w[] = 'name ILIKE :q';
            $p['q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        $status = $f['status'] ?? 'active';
        if (in_array($status, ['active', 'archived'], true)) {
            $w[] = 'status = :s';
            $p['s'] = $status;
        }
        $sql = 'SELECT mp.*,
                  (SELECT COUNT(*) FROM meal_plan_items i WHERE i.plan_id = mp.id) AS item_count,
                  (SELECT COUNT(*) FROM member_meal_plans a WHERE a.plan_id = mp.id AND a.status = \'active\') AS member_count
                FROM meal_plans mp' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY mp.name';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM meal_plans WHERE id = :id');
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    public function nameExists(string $name, ?int $exclude = null): bool
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM meal_plans WHERE LOWER(name) = LOWER(:n) AND id <> :id');
        $s->execute(['n' => $name, 'id' => $exclude ?? 0]);
        return (int) $s->fetchColumn() > 0;
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $s = $this->db->prepare(
            'INSERT INTO meal_plans (name, description, notes, status) VALUES (:name, :description, :notes, :status) RETURNING id'
        );
        $s->execute($this->bind($d));
        return (int) $s->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): void
    {
        $s = $this->db->prepare(
            'UPDATE meal_plans SET name = :name, description = :description, notes = :notes, status = :status WHERE id = :id'
        );
        $s->execute($this->bind($d) + ['id' => $id]);
    }

    /** @return array<int, array<int, array<string, mixed>>> comidas por día (1..7), ordenadas por hora */
    public function week(int $planId): array
    {
        $s = $this->db->prepare(
            'SELECT * FROM meal_plan_items WHERE plan_id = :p ORDER BY day_of_week, meal_time NULLS LAST, id'
        );
        $s->execute(['p' => $planId]);
        $week = array_fill_keys(array_keys(Routine::DAYS), []);
        foreach ($s->fetchAll() as $row) {
            $week[(int) $row['day_of_week']][] = $row;
        }
        return $week;
    }

    /** @param array<string, mixed> $d @throws DomainException */
    public function addMeal(int $planId, array $d): int
    {
        $plan = $this->getById($planId);
        if (!$plan || $plan['status'] !== 'active') {
            throw new DomainException('Solo se pueden editar planes activos.');
        }
        $s = $this->db->prepare(
            'INSERT INTO meal_plan_items (plan_id, day_of_week, meal_name, foods, portions, meal_time, notes)
             VALUES (:p, :d, :n, :f, :po, :t, :no) RETURNING id'
        );
        $s->execute([
            'p' => $planId, 'd' => $d['day_of_week'], 'n' => $d['meal_name'], 'f' => $d['foods'],
            'po' => ($d['portions'] ?? '') === '' ? null : $d['portions'],
            't' => ($d['meal_time'] ?? '') === '' ? null : $d['meal_time'],
            'no' => ($d['notes'] ?? '') === '' ? null : $d['notes'],
        ]);
        return (int) $s->fetchColumn();
    }

    public function removeMeal(int $planId, int $itemId): void
    {
        $this->db->prepare('DELETE FROM meal_plan_items WHERE id = :i AND plan_id = :p')->execute(['i' => $itemId, 'p' => $planId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function assignments(int $planId): array
    {
        $s = $this->db->prepare(
            'SELECT a.*, m.name AS member_name FROM member_meal_plans a JOIN members m ON m.id = a.member_id
             WHERE a.plan_id = :p ORDER BY a.status, a.start_date DESC, a.id DESC'
        );
        $s->execute(['p' => $planId]);
        return $s->fetchAll();
    }

    /**
     * Asigna el plan y cierra el plan vigente anterior del miembro (queda en el historial).
     *
     * @throws DomainException
     */
    public function assign(int $planId, int $memberId, string $startDate): int
    {
        return $this->transaction(function () use ($planId, $memberId, $startDate): int {
            $plan = $this->getById($planId);
            if (!$plan || $plan['status'] !== 'active') {
                throw new DomainException('El plan no está activo.');
            }
            $c = $this->db->prepare('SELECT COUNT(*) FROM meal_plan_items WHERE plan_id = :p');
            $c->execute(['p' => $planId]);
            if ((int) $c->fetchColumn() === 0) {
                throw new DomainException('El plan no tiene comidas todavía.');
            }
            $m = $this->db->prepare('SELECT status FROM members WHERE id = :id FOR UPDATE');
            $m->execute(['id' => $memberId]);
            if ($m->fetchColumn() !== 'active') {
                throw new DomainException('El miembro no existe o no está activo.');
            }
            $this->db->prepare(
                "UPDATE member_meal_plans SET status = 'finished', end_date = GREATEST(start_date, :d::date)
                 WHERE member_id = :m AND status = 'active'"
            )->execute(['d' => $startDate, 'm' => $memberId]);
            $i = $this->db->prepare(
                'INSERT INTO member_meal_plans (plan_id, member_id, start_date) VALUES (:p, :m, :d) RETURNING id'
            );
            $i->execute(['p' => $planId, 'm' => $memberId, 'd' => $startDate]);
            return (int) $i->fetchColumn();
        });
    }

    public function finishAssignment(int $id): void
    {
        $this->db->prepare(
            "UPDATE member_meal_plans SET status = 'finished', end_date = GREATEST(CURRENT_DATE, start_date)
             WHERE id = :id AND status = 'active'"
        )->execute(['id' => $id]);
    }

    /** @param array<string, mixed> $d */
    private function bind(array $d): array
    {
        return [
            'name' => $d['name'],
            'description' => ($d['description'] ?? '') === '' ? null : $d['description'],
            'notes' => ($d['notes'] ?? '') === '' ? null : $d['notes'],
            'status' => $d['status'],
        ];
    }
}
