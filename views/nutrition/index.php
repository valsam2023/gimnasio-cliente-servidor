<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Alimentación — planes semanales</h2>
<p class="hint">Los planes son material de apoyo del gimnasio y no sustituyen la evaluación de un profesional de la nutrición.</p>
<div class="actions"><a href="/index.php?controller=nutrition&amp;action=create" class="btn btn-primary">Nuevo plan</a></div>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="nutrition"><input type="hidden" name="action" value="index">
    <div class="form-group grow"><label for="q">Buscar</label><input type="search" id="q" name="q" value="<?php echo e($filters['q']); ?>"></div>
    <div class="form-group"><label for="status">Estado</label><select id="status" name="status">
        <?php foreach (['active' => 'Activos', 'archived' => 'Archivados', 'all' => 'Todos'] as $v => $l) : ?>
            <option value="<?php echo e($v); ?>"<?php echo $filters['status'] === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
</form>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Plan</th><th>Comidas</th><th>Miembros vigentes</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($plans)) : ?><tr><td colspan="5" class="empty">No hay planes con estos filtros.</td></tr><?php endif; ?>
    <?php foreach ($plans as $p) : ?>
        <tr><td><strong><?php echo e($p['name']); ?></strong><?php if ($p['description']) : ?><br><span class="hint"><?php echo e($p['description']); ?></span><?php endif; ?></td>
            <td><?php echo (int) $p['item_count']; ?></td><td><?php echo (int) $p['member_count']; ?></td>
            <td><span class="badge badge-<?php echo $p['status'] === 'active' ? 'success' : 'muted'; ?>"><?php echo $p['status'] === 'active' ? 'Activo' : 'Archivado'; ?></span></td>
            <td class="actions-cell"><a class="btn btn-sm btn-primary" href="/index.php?controller=nutrition&amp;action=show&amp;id=<?php echo (int) $p['id']; ?>">Abrir semana</a></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
