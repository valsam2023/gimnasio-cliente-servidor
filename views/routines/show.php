<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2><?php echo e($routine['name']); ?></h2>
<p class="hint"><?php echo e(Exercise::LEVELS[$routine['level']]); ?> · Instructor: <?php echo e($routine['instructor_name'] ?? 'sin asignar'); ?> ·
    <span class="badge badge-<?php echo $routine['status'] === 'active' ? 'success' : 'muted'; ?>"><?php echo $routine['status'] === 'active' ? 'Activa' : 'Archivada'; ?></span></p>
<?php if ($routine['description']) : ?><p><?php echo e($routine['description']); ?></p><?php endif; ?>
<div class="actions"><a class="btn btn-secondary" href="/index.php?controller=routine&amp;action=edit&amp;id=<?php echo (int) $routine['id']; ?>">Editar rutina</a>
    <a class="btn btn-secondary" href="/index.php?controller=routine&amp;action=index">Volver</a></div>

<section class="week" aria-label="Plan semanal">
<?php foreach (Routine::DAYS as $n => $dayName) : ?>
    <div class="day">
        <h3><?php echo e($dayName); ?></h3>
        <?php if (empty($plan[$n])) : ?><p class="hint">Descanso</p><?php endif; ?>
        <?php foreach ($plan[$n] as $row) : ?>
            <div class="ex">
                <strong><?php echo e($row['name']); ?></strong>
                <span class="hint"><?php echo (int) $row['sets']; ?>×<?php echo (int) $row['reps']; ?><?php echo $row['duration_seconds'] ? ' · ' . (int) $row['duration_seconds'] . ' s' : ''; ?> · desc. <?php echo (int) $row['rest_seconds']; ?> s</span>
                <form method="POST" action="/index.php?controller=routine&amp;action=removeExercise" class="inline-form" onsubmit="return confirm('¿Quitar este ejercicio del plan?')">
                    <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $routine['id']; ?>"><input type="hidden" name="row_id" value="<?php echo (int) $row['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Quitar</button></form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</section>

<div class="grid-2" style="margin-top:1.5rem">
<?php if ($routine['status'] === 'active') : ?>
    <section class="panel"><h3>Añadir ejercicio al plan</h3>
        <?php if ($exError) : ?><div class="alert alert-error" role="alert"><?php echo e($exError); ?></div><?php endif; ?>
        <form method="POST" action="/index.php?controller=routine&amp;action=addExercise">
            <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $routine['id']; ?>">
            <div class="form-group"><label for="day_of_week">Día</label><select id="day_of_week" name="day_of_week" required>
                <?php foreach (Routine::DAYS as $n => $d) : ?><option value="<?php echo (int) $n; ?>"><?php echo e($d); ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="exercise_id">Ejercicio</label><select id="exercise_id" name="exercise_id" required><option value="">Selecciona…</option>
                <?php foreach ($exercises as $x) : ?><option value="<?php echo (int) $x['id']; ?>"><?php echo e($x['muscle_group'] . ' — ' . $x['name']); ?></option><?php endforeach; ?></select></div>
            <div class="filters"><div class="form-group"><label for="sets">Series</label><input id="sets" name="sets" type="number" min="1" max="50" value="3" required></div>
                <div class="form-group"><label for="reps">Repeticiones</label><input id="reps" name="reps" type="number" min="1" max="200" value="10" required></div></div>
            <div class="filters"><div class="form-group"><label for="rest_seconds">Descanso (s)</label><input id="rest_seconds" name="rest_seconds" type="number" min="0" max="1800" value="60" required></div>
                <div class="form-group"><label for="duration_seconds">Duración (s, opcional)</label><input id="duration_seconds" name="duration_seconds" type="number" min="1" max="7200"></div></div>
            <button type="submit" class="btn btn-primary">Añadir</button>
        </form></section>
<?php endif; ?>
    <section class="panel"><h3>Miembros con esta rutina</h3>
        <?php if ($assignError) : ?><div class="alert alert-error" role="alert"><?php echo e($assignError); ?></div><?php endif; ?>
        <?php if ($routine['status'] === 'active') : ?>
        <form method="POST" action="/index.php?controller=routine&amp;action=assign" class="filters">
            <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $routine['id']; ?>">
            <div class="form-group grow"><label for="member_id">Miembro</label><select id="member_id" name="member_id" required><option value="">Selecciona…</option>
                <?php foreach ($members as $m) : ?><option value="<?php echo (int) $m['id']; ?>"><?php echo e($m['name']); ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="start_date">Inicio</label><input type="date" id="start_date" name="start_date" value="<?php echo e(date('Y-m-d')); ?>"></div>
            <button type="submit" class="btn btn-primary">Asignar</button>
        </form>
        <?php endif; ?>
        <?php if (empty($assignments)) : ?><p class="empty">Nadie tiene asignada esta rutina.</p><?php endif; ?>
        <table class="table"><tbody>
        <?php foreach ($assignments as $a) : ?>
            <tr><td><?php echo e($a['member_name']); ?></td><td><?php echo e($a['start_date']); ?></td>
                <td><?php if ($a['status'] === 'active') : ?>
                    <form method="POST" action="/index.php?controller=routine&amp;action=finish" class="inline-form"><?php echo Csrf::field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $routine['id']; ?>"><input type="hidden" name="assignment_id" value="<?php echo (int) $a['id']; ?>">
                        <button class="btn btn-sm btn-secondary" type="submit">Finalizar</button></form>
                    <?php else : ?><span class="badge badge-muted">Finalizada <?php echo e($a['end_date']); ?></span><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </section>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
