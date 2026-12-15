<?php

class Service extends Model
{
    public const CATEGORIES = [
        'Entrenamiento personalizado',
        'Evaluación física',
        'Asesoría',
        'Clases especiales',
        'Bienestar',
    ];
    public const MODALITIES = ['presencial' => 'Presencial', 'virtual' => 'Virtual', 'mixta' => 'Mixta'];

    /**
     * @param array{q?:string,category?:string,status?:string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function search(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(name ILIKE :q OR description ILIKE :q)';
            $params['q'] = '%' . addcslashes($filters['q'], '%_\\') . '%';
        }
        if (($filters['category'] ?? '') !== '') {
            $where[] = 'category = :category';
            $params['category'] = $filters['category'];
        }
        if (($filters['status'] ?? '') === 'active') {
            $where[] = 'active = TRUE';
        } elseif (($filters['status'] ?? '') === 'inactive') {
            $where[] = 'active = FALSE';
        }
        $sql = 'SELECT * FROM services' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY active DESC, category, name';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Solo servicios disponibles (activos). */
    public function listAvailable(): array
    {
        return $this->search(['status' => 'active']);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM services WHERE LOWER(name) = LOWER(:n) AND id <> :id'
        );
        $stmt->execute(['n' => $name, 'id' => $excludeId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO services (name, description, category, price, duration_minutes, modality, active)
             VALUES (:name, :description, :category, :price, :duration, :modality, :active) RETURNING id'
        );
        $stmt->execute($this->bind($d));
        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    public function update(int $id, array $d): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE services SET name = :name, description = :description, category = :category, price = :price,
                duration_minutes = :duration, modality = :modality, active = :active, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        return $stmt->execute($this->bind($d) + ['id' => $id]);
    }

    public function setActive(int $id, bool $active): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE services SET active = :a, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->bindValue('a', $active, PDO::PARAM_BOOL);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** @param array<string, mixed> $d */
    private function bind(array $d): array
    {
        return [
            'name' => $d['name'],
            'description' => ($d['description'] ?? '') === '' ? null : $d['description'],
            'category' => $d['category'],
            'price' => $d['price'],
            'duration' => ($d['duration_minutes'] ?? '') === '' ? null : (int) $d['duration_minutes'],
            'modality' => $d['modality'],
            'active' => !empty($d['active']) ? 'true' : 'false',
        ];
    }
}
