<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Accesos — recepción</h2>
<div class="cards">
    <div class="card"><div class="label">Dentro ahora</div><div class="value"><?php echo count($inside); ?></div></div>
    <div class="card"><div class="label">Ingresos permitidos hoy</div><div class="value"><?php echo (int) $today['allowed']; ?></div></div>
    <div class="card"><div class="label">Denegados hoy</div><div class="value"><?php echo (int) $today['denied']; ?></div></div>
</div>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="access"><input type="hidden" name="action" value="index">
    <div class="form-group grow"><label for="q">Buscar miembro (nombre, correo o número)</label>
        <input type="search" id="q" name="q" value="<?php echo e($q); ?>" autofocus autocomplete="off"></div>
    <button type="submit" class="btn btn-primary">Buscar</button>
    <a class="btn btn-secondary" href="/index.php?controller=access&amp;action=history">Historial</a>
</form>
<?php if ($q !== '') : ?>
<div class="table-wrap"><table class="table table-stack">
    <thead><tr><th>Miembro</th><th>Estado</th><th>Membresía</th><th>Acción</th></tr></thead>
    <tbody>
    <?php if (empty($results)) : ?><tr><td colspan="4" class="empty">Sin coincidencias para «<?php echo e($q); ?>».</td></tr><?php endif; ?>
    <?php foreach ($results as $m) :
        $valid = $m['status'] === 'active' && $m['expires_on'] && $m['expires_on'] >= date('Y-m-d'); ?>
        <tr><td data-label="Miembro"><strong><?php echo e($m['name']); ?></strong><br><span class="hint">#<?php echo (int) $m['id']; ?> · <?php echo e($m['email']); ?></span></td>
            <td data-label="Estado"><?php echo e(['active' => 'Activo', 'inactive' => 'Inactivo', 'suspended' => 'Suspendido'][$m['status']] ?? $m['status']); ?></td>
            <td data-label="Membresía"><span class="badge badge-<?php echo $valid ? 'success' : 'danger'; ?>">
                <?php echo $m['expires_on'] ? ($valid ? 'Vigente hasta ' : 'Vencida el ') . e($m['expires_on']) : 'Sin pagos'; ?></span></td>
            <td class="actions-cell" data-label="Acción">
                <form method="POST" action="/index.php?controller=access&amp;action=<?php echo $m['inside'] ? 'checkOut' : 'checkIn'; ?>" class="inline-form">
                    <?php echo Csrf::field(); ?><input type="hidden" name="member_id" value="<?php echo (int) $m['id']; ?>">
                    <button type="submit" class="btn btn-sm <?php echo $m['inside'] ? 'btn-secondary' : 'btn-primary'; ?>"><?php echo $m['inside'] ? 'Registrar salida' : 'Registrar ingreso'; ?></button>
                </form></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>
<section class="panel" style="margin-top:1.5rem"><h3>Personas dentro ahora</h3>
    <?php if (empty($inside)) : ?><p class="empty">Nadie ha registrado ingreso sin salida.</p><?php endif; ?>
    <table class="table"><tbody>
    <?php foreach ($inside as $r) : ?>
        <tr><td><?php echo e($r['name']); ?></td><td>desde <?php echo e(substr((string) $r['entry_at'], 11, 5)); ?></td>
            <td><form method="POST" action="/index.php?controller=access&amp;action=checkOut" class="inline-form"><?php echo Csrf::field(); ?>
                <input type="hidden" name="member_id" value="<?php echo (int) $r['member_id']; ?>"><button class="btn btn-sm btn-secondary" type="submit">Salida</button></form></td></tr>
    <?php endforeach; ?>
    </tbody></table>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
