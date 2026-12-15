<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Historial de accesos</h2>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="access"><input type="hidden" name="action" value="history">
    <div class="form-group"><label for="from">Desde</label><input type="date" id="from" name="from" value="<?php echo e($f['from']); ?>"></div>
    <div class="form-group"><label for="to">Hasta</label><input type="date" id="to" name="to" value="<?php echo e($f['to']); ?>"></div>
    <div class="form-group grow"><label for="q">Miembro</label><input type="search" id="q" name="q" value="<?php echo e($f['q']); ?>"></div>
    <div class="form-group"><label for="result">Resultado</label><select id="result" name="result"><option value="">Todos</option>
        <option value="allowed"<?php echo $f['result'] === 'allowed' ? ' selected' : ''; ?>>Permitidos</option>
        <option value="denied"<?php echo $f['result'] === 'denied' ? ' selected' : ''; ?>>Denegados</option></select></div>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
    <a class="btn btn-secondary" href="/index.php?controller=access&amp;action=index">Recepción</a>
</form>
<div class="table-wrap"><table class="table">
    <thead><tr><th>Miembro</th><th>Ingreso</th><th>Salida</th><th>Resultado</th><th>Motivo</th><th>Operador</th></tr></thead>
    <tbody>
    <?php if (empty($rows)) : ?><tr><td colspan="6" class="empty">Sin registros con estos filtros.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r) : ?>
        <tr><td><?php echo e($r['member_name']); ?></td><td><?php echo e(substr((string) $r['entry_at'], 0, 16)); ?></td>
            <td><?php echo $r['exit_at'] ? e(substr((string) $r['exit_at'], 0, 16)) : ($r['result'] === 'allowed' ? '<span class="badge badge-warning">Dentro</span>' : '—'); ?></td>
            <td><span class="badge badge-<?php echo $r['result'] === 'allowed' ? 'success' : 'danger'; ?>"><?php echo $r['result'] === 'allowed' ? 'Permitido' : 'Denegado'; ?></span></td>
            <td><?php echo e($r['denial_reason'] ?? '—'); ?></td><td><?php echo e($r['operator'] ?? '—'); ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
