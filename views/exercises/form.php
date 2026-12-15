<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2><?php echo e($pageTitle); ?></h2>
<form method="POST" action="/index.php?controller=exercise&amp;action=<?php echo $id ? 'update' : 'store'; ?>" class="form" novalidate>
    <?php echo Csrf::field(); ?><?php if ($id) : ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php endif; ?>
    <div class="form-group"><label for="name">Nombre *</label>
        <input type="text" id="name" name="name" maxlength="100" required value="<?php echo e($old['name'] ?? ''); ?>" class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])) : ?><span class="error-message"><?php echo e($errors['name']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="muscle_group">Grupo muscular *</label>
        <select id="muscle_group" name="muscle_group" class="<?php echo isset($errors['muscle_group']) ? 'error' : ''; ?>"><option value="">Selecciona…</option>
            <?php foreach (Exercise::GROUPS as $g) : ?><option<?php echo ($old['muscle_group'] ?? '') === $g ? ' selected' : ''; ?>><?php echo e($g); ?></option><?php endforeach; ?></select>
        <?php if (isset($errors['muscle_group'])) : ?><span class="error-message"><?php echo e($errors['muscle_group']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="level">Nivel *</label><select id="level" name="level">
        <?php foreach (Exercise::LEVELS as $v => $l) : ?><option value="<?php echo e($v); ?>"<?php echo ($old['level'] ?? '') === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="description">Descripción</label><textarea id="description" name="description" rows="3"><?php echo e($old['description'] ?? ''); ?></textarea></div>
    <div class="form-group"><label><input type="checkbox" name="active" value="1"<?php echo !empty($old['active']) ? ' checked' : ''; ?>> Activo</label></div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button>
        <a class="btn btn-secondary" href="/index.php?controller=exercise&amp;action=index">Cancelar</a></div>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
