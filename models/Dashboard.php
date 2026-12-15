<?php

/** Indicadores del panel, calculados desde PostgreSQL. */
class Dashboard extends Model
{
    /** @return array<string, mixed> */
    public function stats(): array
    {
        $q = fn (string $sql) => $this->db->query($sql)->fetchColumn();
        $stats = [
            'members_active' => (int) $q("SELECT COUNT(*) FROM members WHERE status = 'active'"),
            'members_total' => (int) $q('SELECT COUNT(*) FROM members'),
            'revenue_month' => (float) $q(
                "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE date_trunc('month', payment_date) = date_trunc('month', CURRENT_DATE)"
            ),
            'services_active' => (int) $q('SELECT COUNT(*) FROM services WHERE active = TRUE'),
            'lockers_occupied' => (int) $q("SELECT COUNT(*) FROM lockers WHERE status = 'occupied'"),
            'lockers_total' => (int) $q('SELECT COUNT(*) FROM lockers'),
            'access_today' => (int) $q("SELECT COUNT(*) FROM access_logs WHERE result = 'allowed' AND entry_at::date = CURRENT_DATE"),
            'inside_now' => (int) $q("SELECT COUNT(*) FROM access_logs WHERE result = 'allowed' AND exit_at IS NULL"),
            'low_stock' => (new Product())->lowStockCount(),
            'classes' => (int) $q('SELECT COUNT(*) FROM classes'),
        ];
        $stats['revenue_series'] = $this->db->query(
            "SELECT to_char(m, 'MM/YY') AS label, COALESCE(SUM(p.amount), 0) AS total
             FROM generate_series(
                 date_trunc('month', CURRENT_DATE) - INTERVAL '5 months',
                 date_trunc('month', CURRENT_DATE),
                 INTERVAL '1 month'
             ) AS m
             LEFT JOIN payments p ON date_trunc('month', p.payment_date) = m
             GROUP BY m ORDER BY m"
        )->fetchAll();
        $stats['recent_payments'] = $this->db->query(
            'SELECT p.amount, p.payment_date, m.name FROM payments p JOIN members m ON m.id = p.member_id
             ORDER BY p.payment_date DESC, p.id DESC LIMIT 5'
        )->fetchAll();
        return $stats;
    }
}
