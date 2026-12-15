<?php

class Access extends Model
{
    /** @return array<int, array<string, mixed>> miembros que coinciden por nombre, correo o id, con su vigencia */
    public function findMembers(string $q, int $limit = 15): array
    {
        $params = ['q' => '%' . addcslashes($q, '%_\\') . '%', 'id' => ctype_digit($q) ? (int) $q : 0];
        $s = $this->db->prepare(
            'SELECT m.id, m.name, m.email, m.status, ' . $this->expirySql() . ' AS expires_on,
                    EXISTS (SELECT 1 FROM access_logs a WHERE a.member_id = m.id AND a.result = \'allowed\' AND a.exit_at IS NULL) AS inside
             FROM members m WHERE m.name ILIKE :q OR m.email ILIKE :q OR m.id = :id ORDER BY m.name LIMIT ' . (int) $limit
        );
        $s->execute($params);
        return $s->fetchAll();
    }

    /** Fecha hasta la que el miembro tiene membresía pagada (null si nunca pagó). */
    public function membershipExpiry(int $memberId): ?string
    {
        $s = $this->db->prepare('SELECT ' . $this->expirySql() . ' FROM members m WHERE m.id = :id');
        $s->execute(['id' => $memberId]);
        $v = $s->fetchColumn();
        return $v === false || $v === null ? null : (string) $v;
    }

    /**
     * Registra un ingreso: permitido o denegado (con motivo). Valida en servidor y bajo bloqueo del miembro.
     *
     * @return array{result:string,reason:?string,id:int}
     * @throws DomainException si el miembro no existe
     */
    public function checkIn(int $memberId, ?int $operatorId): array
    {
        return $this->transaction(function () use ($memberId, $operatorId): array {
            $m = $this->db->prepare('SELECT name, status FROM members WHERE id = :id FOR UPDATE');
            $m->execute(['id' => $memberId]);
            $member = $m->fetch();
            if (!$member) {
                throw new DomainException('El miembro no existe.');
            }
            $reason = $this->denialReason($memberId, (string) $member['status']);
            $ins = $this->db->prepare(
                'INSERT INTO access_logs (member_id, result, denial_reason, operator_id)
                 VALUES (:m, :r, :d, :o) RETURNING id'
            );
            $ins->execute([
                'm' => $memberId, 'r' => $reason ? 'denied' : 'allowed', 'd' => $reason, 'o' => $operatorId,
            ]);
            return ['result' => $reason ? 'denied' : 'allowed', 'reason' => $reason, 'id' => (int) $ins->fetchColumn()];
        });
    }

    /** @throws DomainException si no hay ingreso abierto */
    public function checkOut(int $memberId): void
    {
        $this->transaction(function () use ($memberId): void {
            $this->db->prepare('SELECT id FROM members WHERE id = :id FOR UPDATE')->execute(['id' => $memberId]);
            $u = $this->db->prepare(
                "UPDATE access_logs SET exit_at = GREATEST(CURRENT_TIMESTAMP, entry_at)
                 WHERE member_id = :m AND result = 'allowed' AND exit_at IS NULL"
            );
            $u->execute(['m' => $memberId]);
            if ($u->rowCount() === 0) {
                throw new DomainException('No hay un ingreso abierto para este miembro.');
            }
        });
    }

    /** @return array<int, array<string, mixed>> personas dentro ahora */
    public function inside(): array
    {
        return $this->db->query(
            "SELECT a.id, a.entry_at, m.id AS member_id, m.name FROM access_logs a JOIN members m ON m.id = a.member_id
             WHERE a.result = 'allowed' AND a.exit_at IS NULL ORDER BY a.entry_at"
        )->fetchAll();
    }

    /** @return array{allowed:int,denied:int} accesos del día */
    public function todayCounts(): array
    {
        $rows = $this->db->query(
            "SELECT result, COUNT(*) AS n FROM access_logs WHERE entry_at::date = CURRENT_DATE GROUP BY result"
        )->fetchAll();
        $out = ['allowed' => 0, 'denied' => 0];
        foreach ($rows as $r) {
            $out[$r['result']] = (int) $r['n'];
        }
        return $out;
    }

    /**
     * @param array{from?:string,to?:string,q?:string,result?:string} $f
     * @return array<int, array<string, mixed>>
     */
    public function history(array $f = [], int $limit = 300): array
    {
        $w = [];
        $p = [];
        if (($f['from'] ?? '') !== '') {
            $w[] = 'a.entry_at::date >= :from';
            $p['from'] = $f['from'];
        }
        if (($f['to'] ?? '') !== '') {
            $w[] = 'a.entry_at::date <= :to';
            $p['to'] = $f['to'];
        }
        if (($f['q'] ?? '') !== '') {
            $w[] = '(m.name ILIKE :q OR m.email ILIKE :q)';
            $p['q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if (in_array($f['result'] ?? '', ['allowed', 'denied'], true)) {
            $w[] = 'a.result = :r';
            $p['r'] = $f['result'];
        }
        $s = $this->db->prepare(
            'SELECT a.*, m.name AS member_name, u.username AS operator FROM access_logs a
             JOIN members m ON m.id = a.member_id LEFT JOIN users u ON u.id = a.operator_id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY a.entry_at DESC, a.id DESC LIMIT ' . (int) $limit
        );
        $s->execute($p);
        return $s->fetchAll();
    }

    private function denialReason(int $memberId, string $status): ?string
    {
        if ($status !== 'active') {
            return 'Membresía ' . (['inactive' => 'inactiva', 'suspended' => 'suspendida'][$status] ?? $status) . '.';
        }
        $expiry = $this->membershipExpiry($memberId);
        if ($expiry === null) {
            return 'Sin pagos de membresía registrados.';
        }
        if ($expiry < date('Y-m-d')) {
            return 'Membresía vencida el ' . $expiry . '.';
        }
        $open = $this->db->prepare(
            "SELECT COUNT(*) FROM access_logs WHERE member_id = :m AND result = 'allowed' AND exit_at IS NULL"
        );
        $open->execute(['m' => $memberId]);
        return (int) $open->fetchColumn() > 0 ? 'Ya tiene un ingreso abierto sin salida.' : null;
    }

    /** Expresión SQL: último día cubierto por los pagos (pago + duración del tipo de membresía). */
    private function expirySql(): string
    {
        return '(SELECT MAX(p.payment_date + t.duration_days) FROM payments p
                 JOIN membership_types t ON t.id = p.membership_type_id WHERE p.member_id = m.id)';
    }
}
