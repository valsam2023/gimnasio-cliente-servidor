<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Historial de asignaciones<?php echo $locker ? ' · ' . e($locker['code']) : ''; ?></h2>
<div class="actions"><a href="/index.php?controller=locker&amp;action=index" class="btn btn-secondary">Volver</a></div>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Casillero</th><th>Zona</th><th>Miembro</th><th>Asignado</th><th>Liberado</th></tr></thead>
    <tbody>
    <?php if (empty($rows)) : ?><tr><td colspan="5" class="empty">Sin asignaciones registradas.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r) : ?>
        <tr><td><?php echo e($r['code']); ?></td><td><?php echo e($r['zone']); ?></td><td><?php echo e($r['member_name']); ?></td>
            <td><?php echo e(substr((string) $r['assigned_at'], 0, 16)); ?></td>
            <td><?php echo $r['released_at'] ? e(substr((string) $r['released_at'], 0, 16)) : '<span class="badge badge-success">Activa</span>'; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
