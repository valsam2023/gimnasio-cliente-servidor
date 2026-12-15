<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2><?php echo e($plan['name']); ?></h2>
<p class="hint"><span class="badge badge-<?php echo $plan['status'] === 'active' ? 'success' : 'muted'; ?>"><?php echo $plan['status'] === 'active' ? 'Activo' : 'Archivado'; ?></span>
    · Material de apoyo; no sustituye la evaluación de un profesional de la nutrición.</p>
<?php if ($plan['description']) : ?><p><?php echo e($plan['description']); ?></p><?php endif; ?>
<?php if ($plan['notes']) : ?><p class="hint">Observaciones: <?php echo e($plan['notes']); ?></p><?php endif; ?>
<div class="actions"><a class="btn btn-secondary" href="/index.php?controller=nutrition&amp;action=edit&amp;id=<?php echo (int) $plan['id']; ?>">Editar plan</a>
    <a class="btn btn-secondary" href="/index.php?controller=nutrition&amp;action=index">Volver</a></div>

<section class="week" aria-label="Semana">
<?php foreach (Routine::DAYS as $n => $dayName) : ?>
    <div class="day"><h3><?php echo e($dayName); ?></h3>
        <?php if (empty($week[$n])) : ?><p class="hint">Sin comidas</p><?php endif; ?>
        <?php foreach ($week[$n] as $m) : ?>
            <div class="ex">
                <strong><?php echo e($m['meal_name']); ?><?php echo $m['meal_time'] ? ' · ' . e(substr((string) $m['meal_time'], 0, 5)) : ''; ?></strong>
                <span><?php echo e($m['foods']); ?></span>
                <?php if ($m['portions']) : ?><span class="hint">Porción: <?php echo e($m['portions']); ?></span><?php endif; ?>
                <?php if ($m['notes']) : ?><span class="hint"><?php echo e($m['notes']); ?></span><?php endif; ?>
                <form method="POST" action="/index.php?controller=nutrition&amp;action=removeMeal" class="inline-form" onsubmit="return confirm('¿Quitar esta comida?')">
                    <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $plan['id']; ?>"><input type="hidden" name="item_id" value="<?php echo (int) $m['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Quitar</button></form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</section>

<div class="grid-2" style="margin-top:1.5rem">
<?php if ($plan['status'] === 'active') : ?>
    <section class="panel"><h3>Añadir comida</h3>
        <?php if ($mealError) : ?><div class="alert alert-error" role="alert"><?php echo e($mealError); ?></div><?php endif; ?>
        <form method="POST" action="/index.php?controller=nutrition&amp;action=addMeal">
            <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $plan['id']; ?>">
            <div class="filters"><div class="form-group"><label for="day_of_week">Día</label><select id="day_of_week" name="day_of_week" required>
                <?php foreach (Routine::DAYS as $n => $d) : ?><option value="<?php echo (int) $n; ?>"><?php echo e($d); ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="meal_time">Horario</label><input type="time" id="meal_time" name="meal_time"></div></div>
            <div class="form-group"><label for="meal_name">Comida *</label><input id="meal_name" name="meal_name" maxlength="100" placeholder="Desayuno, almuerzo…" required></div>
            <div class="form-group"><label for="foods">Alimentos *</label><textarea id="foods" name="foods" rows="2" required></textarea></div>
            <div class="form-group"><label for="portions">Porciones</label><input id="portions" name="portions" maxlength="100"></div>
            <div class="form-group"><label for="notes">Observaciones</label><input id="notes" name="notes"></div>
            <button type="submit" class="btn btn-primary">Añadir</button>
        </form></section>
<?php endif; ?>
    <section class="panel"><h3>Vigencia por miembro</h3>
        <?php if ($assignError) : ?><div class="alert alert-error" role="alert"><?php echo e($assignError); ?></div><?php endif; ?>
        <?php if ($plan['status'] === 'active') : ?>
        <form method="POST" action="/index.php?controller=nutrition&amp;action=assign" class="filters">
            <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $plan['id']; ?>">
            <div class="form-group grow"><label for="member_id">Miembro</label><select id="member_id" name="member_id" required><option value="">Selecciona…</option>
                <?php foreach ($members as $m) : ?><option value="<?php echo (int) $m['id']; ?>"><?php echo e($m['name']); ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="start_date">Inicio</label><input type="date" id="start_date" name="start_date" value="<?php echo e(date('Y-m-d')); ?>"></div>
            <button type="submit" class="btn btn-primary">Asignar</button>
        </form>
        <p class="hint">Al asignar, el plan vigente anterior del miembro se cierra y queda en su historial.</p>
        <?php endif; ?>
        <?php if (empty($assignments)) : ?><p class="empty">Nadie tiene asignado este plan.</p><?php endif; ?>
        <table class="table"><tbody>
        <?php foreach ($assignments as $a) : ?>
            <tr><td><?php echo e($a['member_name']); ?></td><td><?php echo e($a['start_date']); ?><?php echo $a['end_date'] ? ' → ' . e($a['end_date']) : ''; ?></td>
                <td><?php if ($a['status'] === 'active') : ?>
                    <form method="POST" action="/index.php?controller=nutrition&amp;action=finish" class="inline-form"><?php echo Csrf::field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $plan['id']; ?>"><input type="hidden" name="assignment_id" value="<?php echo (int) $a['id']; ?>">
                        <button class="btn btn-sm btn-secondary" type="submit">Finalizar</button></form>
                    <?php else : ?><span class="badge badge-muted">Finalizado</span><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </section>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
