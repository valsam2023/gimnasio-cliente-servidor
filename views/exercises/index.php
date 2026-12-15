<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Catálogo de ejercicios</h2>
<div class="actions">
    <a href="/index.php?controller=exercise&amp;action=create" class="btn btn-primary">Nuevo ejercicio</a>
    <a href="/index.php?controller=routine&amp;action=index" class="btn btn-secondary">Ver rutinas</a>
</div>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="exercise"><input type="hidden" name="action" value="index">
    <div class="form-group grow"><label for="q">Buscar</label><input type="search" id="q" name="q" value="<?php echo e($filters['q']); ?>"></div>
    <div class="form-group"><label for="group">Grupo muscular</label><select id="group" name="group"><option value="">Todos</option>
        <?php foreach (Exercise::GROUPS as $g) : ?><option<?php echo $filters['group'] === $g ? ' selected' : ''; ?>><?php echo e($g); ?></option><?php endforeach; ?>
    </select></div>
    <div class="form-group"><label for="status">Estado</label><select id="status" name="status">
        <?php foreach (['active' => 'Activos', 'inactive' => 'Inactivos', 'all' => 'Todos'] as $v => $l) : ?>
            <option value="<?php echo e($v); ?>"<?php echo $filters['status'] === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?>
    </select></div>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
</form>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Ejercicio</th><th>Grupo</th><th>Nivel</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php if (empty($exercises)) : ?><tr><td colspan="5" class="empty">No hay ejercicios con estos filtros.</td></tr><?php endif; ?>
    <?php foreach ($exercises as $x) : ?>
        <tr><td><strong><?php echo e($x['name']); ?></strong><?php if ($x['description']) : ?><br><span class="hint"><?php echo e($x['description']); ?></span><?php endif; ?></td>
            <td><?php echo e($x['muscle_group']); ?></td><td><?php echo e(Exercise::LEVELS[$x['level']]); ?></td>
            <td><span class="badge badge-<?php echo $x['active'] ? 'success' : 'muted'; ?>"><?php echo $x['active'] ? 'Activo' : 'Inactivo'; ?></span></td>
            <td class="actions-cell"><a class="btn btn-sm btn-secondary" href="/index.php?controller=exercise&amp;action=edit&amp;id=<?php echo (int) $x['id']; ?>">Editar</a>
                <form method="POST" action="/index.php?controller=exercise&amp;action=toggle" class="inline-form"><?php echo Csrf::field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $x['id']; ?>">
                    <button class="btn btn-sm btn-secondary" type="submit"><?php echo $x['active'] ? 'Desactivar' : 'Reactivar'; ?></button></form></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
