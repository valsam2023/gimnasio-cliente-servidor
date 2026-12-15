<?php require __DIR__ . '/../layouts/header.php'; ?>
<section class="hero">
    <picture>
        <source media="(max-width: 800px)" srcset="/assets/img/hero-800.webp">
        <img src="/assets/img/hero-1600.webp" alt="Dos personas entrenando con cuerdas de batalla en un gimnasio" class="hero-img" width="1600" height="1063" fetchpriority="high">
    </picture>
    <div class="hero-copy">
        <p class="eyebrow">Gimnasio · Gestión integral</p>
        <h1>Fuerza que echa raíces.</h1>
        <p class="lead">ROBLE reúne miembros, clases, rutinas, alimentación, casilleros, accesos y productos en un solo lugar, para que el equipo se dedique a lo importante: acompañar el progreso.</p>
        <p><a class="btn btn-copper" href="/index.php?controller=auth&amp;action=login">Ingresar al sistema</a></p>
    </div>
</section>

<section class="band">
    <h2>Todo el gimnasio, en orden</h2>
    <div class="cards three">
        <div class="card"><h3>Constancia</h3><p>Rutinas semanales y planes de alimentación asignados a cada miembro, con historial de vigencia.</p></div>
        <div class="card"><h3>Estabilidad</h3><p>Accesos validados por membresía, casilleros sin dobles asignaciones e inventario con movimientos auditables.</p></div>
        <div class="card"><h3>Crecimiento</h3><p>Un panel con ingresos, ocupación y actividad calculados con los datos reales del gimnasio.</p></div>
    </div>
</section>

<?php if (!empty($services)) : ?>
<section class="band alt">
    <h2>Servicios disponibles</h2>
    <div class="cards three">
        <?php foreach ($services as $s) : ?>
            <div class="card"><div class="label"><?php echo e($s['category']); ?></div><h3><?php echo e($s['name']); ?></h3>
                <p class="sub"><?php echo e(Service::MODALITIES[$s['modality']] ?? ''); ?><?php echo $s['duration_minutes'] ? ' · ' . (int) $s['duration_minutes'] . ' min' : ''; ?></p>
                <p class="value small">$<?php echo e(number_format((float) $s['price'], 2)); ?></p></div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="band cta">
    <h2>¿Eres parte del equipo?</h2>
    <p>Accede con tu usuario para gestionar la operación diaria.</p>
    <a class="btn btn-primary" href="/index.php?controller=auth&amp;action=login">Iniciar sesión</a>
</section>
<p class="credit">Fotografía: Pexels (ID 1552242), licencia Pexels. Imagen de stock ilustrativa; no corresponde a instalaciones ni miembros de ROBLE.</p>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
