<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Productos e inventario</h2>
<?php if ($lowCount > 0) : ?>
    <div class="alert alert-error" role="status"><?php echo (int) $lowCount; ?> producto(s) activo(s) con stock bajo o agotado.
        <a href="/index.php?controller=product&amp;action=index&amp;low=1">Ver cuáles</a></div>
<?php endif; ?>
<div class="actions">
    <a href="/index.php?controller=product&amp;action=create" class="btn btn-primary">Nuevo producto</a>
    <a href="/index.php?controller=product&amp;action=movements" class="btn btn-secondary">Historial de movimientos</a>
</div>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="product"><input type="hidden" name="action" value="index">
    <div class="form-group grow"><label for="q">Buscar (nombre, SKU)</label><input type="search" id="q" name="q" value="<?php echo e($filters['q']); ?>"></div>
    <div class="form-group"><label for="category">Categoría</label><select id="category" name="category"><option value="">Todas</option>
        <?php foreach (Product::CATEGORIES as $c) : ?><option<?php echo $filters['category'] === $c ? ' selected' : ''; ?>><?php echo e($c); ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="status">Estado</label><select id="status" name="status">
        <?php foreach (['active' => 'Activos', 'inactive' => 'Inactivos', 'all' => 'Todos'] as $v => $l) : ?>
            <option value="<?php echo e($v); ?>"<?php echo $filters['status'] === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label><input type="checkbox" name="low" value="1"<?php echo $filters['low'] === '1' ? ' checked' : ''; ?>> Solo stock bajo</label></div>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
</form>
<div class="table-wrap"><table class="table">
    <thead><tr><th>SKU</th><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php if (empty($products)) : ?><tr><td colspan="7" class="empty">No hay productos con estos filtros.</td></tr><?php endif; ?>
    <?php foreach ($products as $p) :
        $low = (int) $p['stock'] <= (int) $p['min_stock']; ?>
        <tr><td><code><?php echo e($p['sku']); ?></code></td><td><strong><?php echo e($p['name']); ?></strong></td><td><?php echo e($p['category']); ?></td>
            <td>$<?php echo e(number_format((float) $p['price'], 2)); ?></td>
            <td><?php echo (int) $p['stock']; ?> <?php if ($low) : ?><span class="badge badge-danger"><?php echo (int) $p['stock'] === 0 ? 'Agotado' : 'Stock bajo'; ?></span><?php endif; ?>
                <br><span class="hint">mín. <?php echo (int) $p['min_stock']; ?></span></td>
            <td><span class="badge badge-<?php echo $p['active'] ? 'success' : 'muted'; ?>"><?php echo $p['active'] ? 'Activo' : 'Inactivo'; ?></span></td>
            <td class="actions-cell">
                <a class="btn btn-sm btn-primary" href="/index.php?controller=product&amp;action=moveForm&amp;id=<?php echo (int) $p['id']; ?>">Movimiento</a>
                <a class="btn btn-sm btn-secondary" href="/index.php?controller=product&amp;action=edit&amp;id=<?php echo (int) $p['id']; ?>">Editar</a>
                <form method="POST" action="/index.php?controller=product&amp;action=toggle" class="inline-form"><?php echo Csrf::field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                    <button class="btn btn-sm btn-secondary" type="submit"><?php echo $p['active'] ? 'Desactivar' : 'Reactivar'; ?></button></form></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
