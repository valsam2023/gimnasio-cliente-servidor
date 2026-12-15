<?php

class Product extends Model
{
    public const CATEGORIES = ['Suplementos', 'Bebidas', 'Accesorios', 'Ropa', 'Otros'];
    public const TYPES = ['in' => 'Entrada', 'out' => 'Salida', 'adjust' => 'Ajuste'];

    /**
     * @param array{q?:string,category?:string,status?:string,low?:string} $f
     * @return array<int, array<string, mixed>>
     */
    public function search(array $f = []): array
    {
        $w = [];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $w[] = '(name ILIKE :q OR sku ILIKE :q OR description ILIKE :q)';
            $p['q'] = '%' . addcslashes($f['q'], '%_\\') . '%';
        }
        if (($f['category'] ?? '') !== '') {
            $w[] = 'category = :c';
            $p['c'] = $f['category'];
        }
        $status = $f['status'] ?? 'active';
        if ($status === 'active') {
            $w[] = 'active = TRUE';
        } elseif ($status === 'inactive') {
            $w[] = 'active = FALSE';
        }
        if (($f['low'] ?? '') === '1') {
            $w[] = 'stock <= min_stock';
        }
        $s = $this->db->prepare(
            'SELECT * FROM products' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY category, name'
        );
        $s->execute($p);
        return $s->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM products WHERE id = :id');
        $s->execute(['id' => $id]);
        return $s->fetch() ?: null;
    }

    public function skuExists(string $sku, ?int $exclude = null): bool
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM products WHERE UPPER(sku) = UPPER(:s) AND id <> :id');
        $s->execute(['s' => $sku, 'id' => $exclude ?? 0]);
        return (int) $s->fetchColumn() > 0;
    }

    /** Crea el producto; si trae existencias iniciales, las registra como movimiento de entrada. */
    public function create(array $d, ?int $operatorId = null): int
    {
        return $this->transaction(function () use ($d, $operatorId): int {
            $s = $this->db->prepare(
                'INSERT INTO products (sku, name, description, category, price, stock, min_stock, active)
                 VALUES (:sku, :name, :description, :category, :price, 0, :min, :active) RETURNING id'
            );
            $s->execute($this->bind($d));
            $id = (int) $s->fetchColumn();
            $initial = (int) ($d['stock'] ?? 0);
            if ($initial > 0) {
                $this->move($id, 'in', $initial, 'Existencias iniciales', $operatorId);
            }
            return $id;
        });
    }

    /** Edita datos del producto (las existencias solo cambian por movimientos). */
    public function update(int $id, array $d): void
    {
        $s = $this->db->prepare(
            'UPDATE products SET sku = :sku, name = :name, description = :description, category = :category,
             price = :price, min_stock = :min, active = :active WHERE id = :id'
        );
        $s->execute($this->bind($d) + ['id' => $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $s = $this->db->prepare('UPDATE products SET active = :a WHERE id = :id');
        $s->bindValue('a', $active, PDO::PARAM_BOOL);
        $s->bindValue('id', $id, PDO::PARAM_INT);
        $s->execute();
    }

    /**
     * Registra un movimiento y actualiza las existencias de forma atómica.
     * in/out: $quantity > 0. adjust: $quantity es el delta con signo (≠ 0) y exige motivo.
     *
     * @throws DomainException
     */
    public function move(int $productId, string $type, int $quantity, ?string $reason, ?int $operatorId): int
    {
        if (!isset(self::TYPES[$type])) {
            throw new DomainException('Tipo de movimiento no válido.');
        }
        if ($quantity === 0 || ($type !== 'adjust' && $quantity < 0) || abs($quantity) > 1000000) {
            throw new DomainException('La cantidad debe ser un entero positivo (el ajuste admite negativos distintos de 0).');
        }
        $reason = $reason === null || trim($reason) === '' ? null : trim($reason);
        if ($type === 'adjust' && $reason === null) {
            throw new DomainException('Un ajuste requiere indicar el motivo.');
        }
        if ($reason !== null && mb_strlen($reason) > 200) {
            throw new DomainException('El motivo admite hasta 200 caracteres.');
        }
        return $this->transaction(function () use ($productId, $type, $quantity, $reason, $operatorId): int {
            $s = $this->db->prepare('SELECT stock, active FROM products WHERE id = :id FOR UPDATE');
            $s->execute(['id' => $productId]);
            $row = $s->fetch();
            if (!$row) {
                throw new DomainException('El producto no existe.');
            }
            $before = (int) $row['stock'];
            $delta = $type === 'out' ? -$quantity : $quantity;
            $after = $before + $delta;
            if ($after < 0) {
                throw new DomainException("Existencias insuficientes: hay {$before} y se piden " . abs($delta) . '.');
            }
            $ins = $this->db->prepare(
                'INSERT INTO inventory_movements (product_id, type, delta, stock_before, stock_after, reason, operator_id)
                 VALUES (:p, :t, :d, :b, :a, :r, :o) RETURNING id'
            );
            $ins->execute([
                'p' => $productId, 't' => $type, 'd' => $delta, 'b' => $before, 'a' => $after,
                'r' => $reason, 'o' => $operatorId,
            ]);
            $this->db->prepare('UPDATE products SET stock = :s WHERE id = :id')->execute(['s' => $after, 'id' => $productId]);
            return (int) $ins->fetchColumn();
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function movements(?int $productId = null, int $limit = 300): array
    {
        $s = $this->db->prepare(
            'SELECT mv.*, p.name AS product_name, p.sku, u.username AS operator FROM inventory_movements mv
             JOIN products p ON p.id = mv.product_id LEFT JOIN users u ON u.id = mv.operator_id'
            . ($productId ? ' WHERE mv.product_id = :p' : '') . ' ORDER BY mv.created_at DESC, mv.id DESC LIMIT ' . (int) $limit
        );
        $s->execute($productId ? ['p' => $productId] : []);
        return $s->fetchAll();
    }

    public function lowStockCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM products WHERE active = TRUE AND stock <= min_stock')->fetchColumn();
    }

    /** @param array<string, mixed> $d */
    private function bind(array $d): array
    {
        return [
            'sku' => strtoupper($d['sku']),
            'name' => $d['name'],
            'description' => ($d['description'] ?? '') === '' ? null : $d['description'],
            'category' => $d['category'],
            'price' => $d['price'],
            'min' => (int) $d['min_stock'],
            'active' => !empty($d['active']) ? 'true' : 'false',
        ];
    }
}
