<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Servicios</h2>
<div class="actions">
    <a href="/index.php?controller=service&amp;action=create" class="btn btn-primary">Nuevo servicio</a>
</div>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="service">
    <input type="hidden" name="action" value="index">
    <div class="form-group grow"><label for="q">Buscar</label>
        <input type="search" id="q" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Nombre o descripción"></div>
    <div class="form-group"><label for="category">Categoría</label>
        <select id="category" name="category"><option value="">Todas</option>
            <?php foreach (Service::CATEGORIES as $c) : ?>
                <option value="<?php echo e($c); ?>"<?php echo $filters['category'] === $c ? ' selected' : ''; ?>><?php echo e($c); ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="form-group"><label for="status">Estado</label>
        <select id="status" name="status">
            <?php foreach (['active' => 'Activos', 'inactive' => 'Inactivos', 'all' => 'Todos'] as $v => $l) : ?>
                <option value="<?php echo e($v); ?>"<?php echo $filters['status'] === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option>
            <?php endforeach; ?>
        </select></div>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
</form>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Servicio</th><th>Categoría</th><th>Modalidad</th><th>Duración</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php if (empty($services)) : ?>
        <tr><td colspan="7" class="empty">No hay servicios con estos filtros. <a href="/index.php?controller=service&amp;action=create">Crea el primero</a>.</td></tr>
    <?php else : ?>
        <?php foreach ($services as $s) : ?>
            <tr>
                <td><strong><?php echo e($s['name']); ?></strong>
                    <?php if ($s['description']) : ?><br><span class="hint"><?php echo e($s['description']); ?></span><?php endif; ?></td>
                <td><?php echo e($s['category']); ?></td>
                <td><?php echo e(Service::MODALITIES[$s['modality']] ?? $s['modality']); ?></td>
                <td><?php echo $s['duration_minutes'] ? e($s['duration_minutes']) . ' min' : '—'; ?></td>
                <td>$<?php echo e(number_format((float) $s['price'], 2)); ?></td>
                <td><span class="badge badge-<?php echo $s['active'] ? 'success' : 'muted'; ?>"><?php echo $s['active'] ? 'Disponible' : 'Inactivo'; ?></span></td>
                <td class="actions-cell">
                    <a class="btn btn-sm btn-secondary" href="/index.php?controller=service&amp;action=edit&amp;id=<?php echo (int) $s['id']; ?>">Editar</a>
                    <form method="POST" action="/index.php?controller=service&amp;action=toggle" class="inline-form">
                        <?php echo Csrf::field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
                        <button type="submit" class="btn btn-sm btn-secondary"><?php echo $s['active'] ? 'Desactivar' : 'Reactivar'; ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
