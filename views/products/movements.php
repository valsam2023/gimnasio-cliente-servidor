<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Movimientos de inventario<?php echo $product ? ' · ' . e($product['name']) : ''; ?></h2>
<div class="actions"><a class="btn btn-secondary" href="/index.php?controller=product&amp;action=index">Volver a productos</a></div>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th>Cambio</th><th>Antes → Después</th><th>Motivo</th><th>Operador</th></tr></thead>
    <tbody>
    <?php if (empty($rows)) : ?><tr><td colspan="7" class="empty">Sin movimientos registrados.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r) : ?>
        <tr><td><?php echo e(substr((string) $r['created_at'], 0, 16)); ?></td><td><?php echo e($r['product_name']); ?> <span class="hint"><?php echo e($r['sku']); ?></span></td>
            <td><?php echo e(Product::TYPES[$r['type']]); ?></td>
            <td><strong><?php echo ((int) $r['delta'] > 0 ? '+' : '') . (int) $r['delta']; ?></strong></td>
            <td><?php echo (int) $r['stock_before']; ?> → <?php echo (int) $r['stock_after']; ?></td>
            <td><?php echo e($r['reason'] ?? '—'); ?></td><td><?php echo e($r['operator'] ?? '—'); ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
