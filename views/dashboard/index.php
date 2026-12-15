<?php
require __DIR__ . '/../layouts/header.php';
$max = 0.0;
foreach ($stats['revenue_series'] as $r) {
    $max = max($max, (float) $r['total']);
}
?>
<h2>Panel</h2>
<div class="cards">
    <div class="card"><div class="label">Miembros activos</div><div class="value"><?php echo (int) $stats['members_active']; ?></div>
        <div class="sub">de <?php echo (int) $stats['members_total']; ?> registrados</div></div>
    <div class="card"><div class="label">Ingresos del mes</div><div class="value">$<?php echo e(number_format($stats['revenue_month'], 2)); ?></div>
        <div class="sub">Suma de pagos del mes en curso</div></div>
    <div class="card"><div class="label">Servicios activos</div><div class="value"><?php echo (int) $stats['services_active']; ?></div>
        <div class="sub">Disponibles para los miembros</div></div>
    <div class="card"><div class="label">Casilleros ocupados</div><div class="value"><?php echo (int) $stats['lockers_occupied']; ?></div>
        <div class="sub">de <?php echo (int) $stats['lockers_total']; ?> casilleros</div></div>
    <div class="card"><div class="label">Accesos de hoy</div><div class="value"><?php echo (int) $stats['access_today']; ?></div>
        <div class="sub"><?php echo (int) $stats['inside_now']; ?> dentro ahora</div></div>
    <div class="card"><div class="label">Stock bajo</div><div class="value"><?php echo (int) $stats['low_stock']; ?></div>
        <div class="sub"><a href="/index.php?controller=product&amp;action=index&amp;low=1">Productos por reponer</a></div></div>
    <div class="card"><div class="label">Clases</div><div class="value"><?php echo (int) $stats['classes']; ?></div>
        <div class="sub">En la programación</div></div>
</div>
<div class="grid-2">
    <section class="panel"><h3>Ingresos de los últimos 6 meses</h3>
        <div class="bars" role="img" aria-label="Ingresos mensuales">
            <?php foreach ($stats['revenue_series'] as $r) : ?>
                <div class="bar" style="height: <?php echo $max > 0 ? round(((float) $r['total'] / $max) * 100) : 0; ?>%"
                     title="<?php echo e($r['label']); ?>: $<?php echo e(number_format((float) $r['total'], 2)); ?>"></div>
            <?php endforeach; ?>
        </div>
        <div class="bar-labels"><?php foreach ($stats['revenue_series'] as $r) : ?><span><?php echo e($r['label']); ?></span><?php endforeach; ?></div>
    </section>
    <section class="panel"><h3>Pagos recientes</h3>
        <?php if (empty($stats['recent_payments'])) : ?>
            <p class="empty">Aún no hay pagos registrados.</p>
        <?php else : ?>
            <table class="table"><tbody>
            <?php foreach ($stats['recent_payments'] as $p) : ?>
                <tr><td><?php echo e($p['name']); ?></td><td><?php echo e($p['payment_date']); ?></td>
                    <td>$<?php echo e(number_format((float) $p['amount'], 2)); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        <?php endif; ?>
    </section>
</div>
<div class="actions" style="margin-top:1rem">
    <a class="btn btn-primary" href="/index.php?controller=member&amp;action=create">Nuevo miembro</a>
    <a class="btn btn-secondary" href="/index.php?controller=payment&amp;action=create">Registrar pago</a>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
