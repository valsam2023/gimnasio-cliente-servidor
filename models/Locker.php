<?php

class Locker extends Model
{
    public const STATUSES = [
        'available' => 'Disponible',
        'occupied' => 'Ocupado',
        'maintenance' => 'Mantenimiento',
        'out_of_service' => 'Fuera de servicio',
    ];

    /**
     * @param array{q?:string,zone?:string,status?:string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function search(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(l.code ILIKE :q OR m.name ILIKE :q)';
            $params['q'] = '%' . addcslashes($filters['q'], '%_\\') . '%';
        }
        if (($filters['zone'] ?? '') !== '') {
            $where[] = 'l.zone = :zone';
            $params['zone'] = $filters['zone'];
        }
        if (isset(self::STATUSES[$filters['status'] ?? ''])) {
            $where[] = 'l.status = :status';
            $params['status'] = $filters['status'];
        }
        $sql = 'SELECT l.*, a.id AS assignment_id, a.assigned_at, m.id AS member_id, m.name AS member_name
                FROM lockers l
                LEFT JOIN locker_assignments a ON a.locker_id = l.id AND a.released_at IS NULL
                LEFT JOIN members m ON m.id = a.member_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY l.zone, l.code';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<int, string> */
    public function zones(): array
    {
        return $this->db->query('SELECT DISTINCT zone FROM lockers ORDER BY zone')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM lockers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM lockers WHERE UPPER(code) = UPPER(:c) AND id <> :id');
        $stmt->execute(['c' => $code, 'id' => $excludeId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** @param array<string, mixed> $d */
    public function create(array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO lockers (code, zone, status, notes) VALUES (:code, :zone, :status, :notes) RETURNING id'
        );
        $stmt->execute([
            'code' => $d['code'], 'zone' => $d['zone'], 'status' => $d['status'],
            'notes' => ($d['notes'] ?? '') === '' ? null : $d['notes'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Edita datos. El estado solo cambia si el casillero no está ocupado: primero hay que liberarlo.
     *
     * @param array<string, mixed> $d
     */
    public function update(int $id, array $d): void
    {
        $this->transaction(function () use ($id, $d): void {
            $stmt = $this->db->prepare('SELECT status FROM lockers WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $current = $stmt->fetchColumn();
            if ($current === false) {
                throw new DomainException('El casillero no existe.');
            }
            $status = $d['status'];
            if ($current === 'occupied' && $status !== 'occupied') {
                throw new DomainException('El casillero está ocupado: libéralo antes de cambiar su estado.');
            }
            if ($current !== 'occupied' && $status === 'occupied') {
                throw new DomainException('Un casillero pasa a ocupado solo al asignarlo a un miembro.');
            }
            $upd = $this->db->prepare(
                'UPDATE lockers SET code = :code, zone = :zone, status = :status, notes = :notes WHERE id = :id'
            );
            $upd->execute([
                'code' => $d['code'], 'zone' => $d['zone'], 'status' => $status, 'id' => $id,
                'notes' => ($d['notes'] ?? '') === '' ? null : $d['notes'],
            ]);
        });
    }

    /** @throws DomainException si la regla de negocio no se cumple */
    public function assign(int $lockerId, int $memberId, ?string $notes = null): int
    {
        return $this->transaction(function () use ($lockerId, $memberId, $notes): int {
            $stmt = $this->db->prepare('SELECT status FROM lockers WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $lockerId]);
            $status = $stmt->fetchColumn();
            if ($status === false) {
                throw new DomainException('El casillero no existe.');
            }
            if ($status !== 'available') {
                throw new DomainException('El casillero no está disponible (' . (self::STATUSES[$status] ?? $status) . ').');
            }
            $m = $this->db->prepare('SELECT status FROM members WHERE id = :id');
            $m->execute(['id' => $memberId]);
            $memberStatus = $m->fetchColumn();
            if ($memberStatus === false) {
                throw new DomainException('El miembro no existe.');
            }
            if ($memberStatus !== 'active') {
                throw new DomainException('Solo se pueden asignar casilleros a miembros activos.');
            }
            $has = $this->db->prepare(
                'SELECT l.code FROM locker_assignments a JOIN lockers l ON l.id = a.locker_id
                 WHERE a.member_id = :m AND a.released_at IS NULL'
            );
            $has->execute(['m' => $memberId]);
            if (($code = $has->fetchColumn()) !== false) {
                throw new DomainException("El miembro ya tiene asignado el casillero {$code}.");
            }
            $ins = $this->db->prepare(
                'INSERT INTO locker_assignments (locker_id, member_id, notes) VALUES (:l, :m, :n) RETURNING id'
            );
            $ins->execute(['l' => $lockerId, 'm' => $memberId, 'n' => $notes === '' ? null : $notes]);
            $id = (int) $ins->fetchColumn();
            $this->db->prepare("UPDATE lockers SET status = 'occupied' WHERE id = :id")->execute(['id' => $lockerId]);
            return $id;
        });
    }

    /** Libera el casillero conservando el historial. */
    public function release(int $lockerId): void
    {
        $this->transaction(function () use ($lockerId): void {
            $stmt = $this->db->prepare('SELECT status FROM lockers WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $lockerId]);
            if ($stmt->fetchColumn() !== 'occupied') {
                throw new DomainException('El casillero no está ocupado.');
            }
            $this->db->prepare(
                'UPDATE locker_assignments SET released_at = CURRENT_TIMESTAMP WHERE locker_id = :id AND released_at IS NULL'
            )->execute(['id' => $lockerId]);
            $this->db->prepare("UPDATE lockers SET status = 'available' WHERE id = :id")->execute(['id' => $lockerId]);
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function history(?int $lockerId = null, int $limit = 200): array
    {
        $sql = 'SELECT a.*, l.code, l.zone, m.name AS member_name
                FROM locker_assignments a JOIN lockers l ON l.id = a.locker_id JOIN members m ON m.id = a.member_id'
            . ($lockerId ? ' WHERE a.locker_id = :l' : '') . ' ORDER BY a.assigned_at DESC, a.id DESC LIMIT ' . (int) $limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($lockerId ? ['l' => $lockerId] : []);
        return $stmt->fetchAll();
    }

    /** @return array<string, int> */
    public function occupancy(): array
    {
        $rows = $this->db->query('SELECT status, COUNT(*) AS n FROM lockers GROUP BY status')->fetchAll();
        $out = ['total' => 0] + array_fill_keys(array_keys(self::STATUSES), 0);
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['n'];
            $out['total'] += (int) $r['n'];
        }
        return $out;
    }
}
