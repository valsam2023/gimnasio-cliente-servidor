<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2><?php echo e($pageTitle); ?></h2>
<form method="POST" action="/index.php?controller=routine&amp;action=<?php echo $id ? 'update' : 'store'; ?>" class="form" novalidate>
    <?php echo Csrf::field(); ?><?php if ($id) : ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php endif; ?>
    <div class="form-group"><label for="name">Nombre *</label>
        <input type="text" id="name" name="name" maxlength="100" required value="<?php echo e($old['name'] ?? ''); ?>" class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])) : ?><span class="error-message"><?php echo e($errors['name']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="level">Nivel *</label><select id="level" name="level">
        <?php foreach (Exercise::LEVELS as $v => $l) : ?><option value="<?php echo e($v); ?>"<?php echo ($old['level'] ?? '') === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="instructor_id">Instructor responsable</label>
        <select id="instructor_id" name="instructor_id" class="<?php echo isset($errors['instructor_id']) ? 'error' : ''; ?>"><option value="">Sin asignar</option>
            <?php foreach ($instructors as $i) : ?><option value="<?php echo (int) $i['id']; ?>"<?php echo (string) ($old['instructor_id'] ?? '') === (string) $i['id'] ? ' selected' : ''; ?>><?php echo e($i['name']); ?></option><?php endforeach; ?></select>
        <?php if (isset($errors['instructor_id'])) : ?><span class="error-message"><?php echo e($errors['instructor_id']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="status">Estado</label><select id="status" name="status">
        <?php foreach (['active' => 'Activa', 'archived' => 'Archivada'] as $v => $l) : ?><option value="<?php echo e($v); ?>"<?php echo ($old['status'] ?? '') === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="description">Descripción / objetivo</label><textarea id="description" name="description" rows="3"><?php echo e($old['description'] ?? ''); ?></textarea></div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button>
        <a class="btn btn-secondary" href="/index.php?controller=routine&amp;action=index">Cancelar</a></div>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
