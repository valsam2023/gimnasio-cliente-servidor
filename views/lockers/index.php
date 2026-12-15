<?php
require __DIR__ . '/../layouts/header.php';
$occupied = $occupancy['occupied'];
$pct = $occupancy['total'] > 0 ? round($occupied / $occupancy['total'] * 100) : 0;
?>
<h2>Casilleros</h2>
<?php if ($flash === 'assigned') : ?><div class="alert alert-success" role="status">Casillero asignado.</div><?php endif; ?>
<?php if ($flash === 'released') : ?><div class="alert alert-success" role="status">Casillero liberado. El historial se conserva.</div><?php endif; ?>
<div class="cards">
    <div class="card"><div class="label">Ocupación</div><div class="value"><?php echo (int) $pct; ?>%</div>
        <div class="sub"><?php echo (int) $occupied; ?> de <?php echo (int) $occupancy['total']; ?> casilleros</div></div>
    <div class="card"><div class="label">Disponibles</div><div class="value"><?php echo (int) $occupancy['available']; ?></div></div>
    <div class="card"><div class="label">Mantenimiento / fuera de servicio</div>
        <div class="value"><?php echo (int) ($occupancy['maintenance'] + $occupancy['out_of_service']); ?></div></div>
</div>
<div class="actions">
    <a href="/index.php?controller=locker&amp;action=create" class="btn btn-primary">Nuevo casillero</a>
    <a href="/index.php?controller=locker&amp;action=history" class="btn btn-secondary">Historial completo</a>
</div>
<form method="GET" action="/index.php" class="filters" role="search">
    <input type="hidden" name="controller" value="locker"><input type="hidden" name="action" value="index">
    <div class="form-group grow"><label for="q">Buscar código o miembro</label>
        <input type="search" id="q" name="q" value="<?php echo e($filters['q']); ?>"></div>
    <div class="form-group"><label for="zone">Zona</label><select id="zone" name="zone"><option value="">Todas</option>
        <?php foreach ($zones as $z) : ?><option value="<?php echo e($z); ?>"<?php echo $filters['zone'] === $z ? ' selected' : ''; ?>><?php echo e($z); ?></option><?php endforeach; ?>
    </select></div>
    <div class="form-group"><label for="status">Estado</label><select id="status" name="status"><option value="">Todos</option>
        <?php foreach (Locker::STATUSES as $v => $l) : ?><option value="<?php echo e($v); ?>"<?php echo $filters['status'] === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?>
    </select></div>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
</form>
<ul class="legend" aria-label="Leyenda de estados">
    <?php foreach (Locker::STATUSES as $v => $l) : ?><li><span class="dot st-<?php echo e($v); ?>"></span><?php echo e($l); ?></li><?php endforeach; ?>
</ul>
<?php if (empty($lockers)) : ?>
    <p class="empty">No hay casilleros con estos filtros.</p>
<?php else : ?>
<div class="locker-grid">
    <?php foreach ($lockers as $l) : ?>
        <div class="locker st-<?php echo e($l['status']); ?>">
            <strong><?php echo e($l['code']); ?></strong>
            <span class="locker-state"><?php echo e(Locker::STATUSES[$l['status']]); ?></span>
            <span class="locker-zone"><?php echo e($l['zone']); ?></span>
            <?php if ($l['member_name']) : ?><span class="locker-member"><?php echo e($l['member_name']); ?></span><?php endif; ?>
            <span class="locker-actions">
            <?php if ($l['status'] === 'available') : ?>
                <a class="btn btn-sm btn-primary" href="/index.php?controller=locker&amp;action=assignForm&amp;id=<?php echo (int) $l['id']; ?>">Asignar</a>
            <?php elseif ($l['status'] === 'occupied') : ?>
                <form method="POST" action="/index.php?controller=locker&amp;action=release" class="inline-form"
                      onsubmit="return confirm('¿Liberar el casillero <?php echo e($l['code']); ?>?')">
                    <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-secondary">Liberar</button>
                </form>
            <?php endif; ?>
                <a class="btn btn-sm btn-secondary" href="/index.php?controller=locker&amp;action=edit&amp;id=<?php echo (int) $l['id']; ?>">Editar</a>
            </span>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
