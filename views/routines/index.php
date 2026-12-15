<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Rutinas</h2>
<div class="actions">
    <a href="/index.php?controller=routine&amp;action=create" class="btn btn-primary">Nueva rutina</a>
    <a href="/index.php?controller=exercise&amp;action=index" class="btn btn-secondary">Catálogo de ejercicios</a>
</div>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="routine"><input type="hidden" name="action" value="index">
    <div class="form-group grow"><label for="q">Buscar</label><input type="search" id="q" name="q" value="<?php echo e($filters['q']); ?>"></div>
    <div class="form-group"><label for="level">Nivel</label><select id="level" name="level"><option value="">Todos</option>
        <?php foreach (Exercise::LEVELS as $v => $l) : ?><option value="<?php echo e($v); ?>"<?php echo $filters['level'] === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="status">Estado</label><select id="status" name="status">
        <?php foreach (['active' => 'Activas', 'archived' => 'Archivadas', 'all' => 'Todas'] as $v => $l) : ?>
            <option value="<?php echo e($v); ?>"<?php echo $filters['status'] === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
</form>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Rutina</th><th>Nivel</th><th>Instructor</th><th>Ejercicios</th><th>Miembros</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($routines)) : ?><tr><td colspan="7" class="empty">No hay rutinas con estos filtros.</td></tr><?php endif; ?>
    <?php foreach ($routines as $r) : ?>
        <tr><td><strong><?php echo e($r['name']); ?></strong></td><td><?php echo e(Exercise::LEVELS[$r['level']]); ?></td>
            <td><?php echo e($r['instructor_name'] ?? '—'); ?></td><td><?php echo (int) $r['exercise_count']; ?></td><td><?php echo (int) $r['member_count']; ?></td>
            <td><span class="badge badge-<?php echo $r['status'] === 'active' ? 'success' : 'muted'; ?>"><?php echo $r['status'] === 'active' ? 'Activa' : 'Archivada'; ?></span></td>
            <td class="actions-cell"><a class="btn btn-sm btn-primary" href="/index.php?controller=routine&amp;action=show&amp;id=<?php echo (int) $r['id']; ?>">Abrir plan</a></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
