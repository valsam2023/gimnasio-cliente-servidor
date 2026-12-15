<?php

class Exercise extends Model
{
    public const LEVELS = ['beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado'];
    public const GROUPS = ['Pecho', 'Espalda', 'Hombros', 'Brazos', 'Piernas', 'Glúteos', 'Core', 'Cardio', 'Cuerpo completo'];

    /**
     * @param array{q?:string,group?:string,status?:string} $f
     * @return array<int, array<string, mixed>>
     */
    public function search(array $f = []): array
    {
        $w = [];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $w[] = '(name ILIKE :q OR description ILIKE :q)';
            $p['q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if (($f['group'] ?? '') !== '') {
            $w[] = 'muscle_group = :g';
            $p['g'] = $f['group'];
        }
        $status = $f['status'] ?? 'active';
        if ($status === 'active') {
            $w[] = 'active = TRUE';
        } elseif ($status === 'inactive') {
            $w[] = 'active = FALSE';
        }
        $stmt = $this->db->prepare(
            'SELECT * FROM exercises' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY muscle_group, name'
        );
        $stmt->execute($p);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM exercises WHERE id = :id');
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    public function nameExists(string $name, ?int $exclude = null): bool
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM exercises WHERE LOWER(name) = LOWER(:n) AND id <> :id');
        $s->execute(['n' => $name, 'id' => $exclude ?? 0]);
        return (int) $s->fetchColumn() > 0;
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $s = $this->db->prepare(
            'INSERT INTO exercises (name, description, muscle_group, level, active)
             VALUES (:name, :description, :group, :level, :active) RETURNING id'
        );
        $s->execute($this->bind($d));
        return (int) $s->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): void
    {
        $s = $this->db->prepare(
            'UPDATE exercises SET name = :name, description = :description, muscle_group = :group, level = :level,
             active = :active WHERE id = :id'
        );
        $s->execute($this->bind($d) + ['id' => $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $s = $this->db->prepare('UPDATE exercises SET active = :a WHERE id = :id');
        $s->bindValue('a', $active, PDO::PARAM_BOOL);
        $s->bindValue('id', $id, PDO::PARAM_INT);
        $s->execute();
    }

    /** @param array<string, mixed> $d */
    private function bind(array $d): array
    {
        return [
            'name' => $d['name'],
            'description' => ($d['description'] ?? '') === '' ? null : $d['description'],
            'group' => $d['muscle_group'],
            'level' => $d['level'],
            'active' => !empty($d['active']) ? 'true' : 'false',
        ];
    }
}
