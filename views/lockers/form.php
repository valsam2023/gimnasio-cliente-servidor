<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2><?php echo e($pageTitle); ?></h2>
<form method="POST" action="/index.php?controller=locker&amp;action=<?php echo $id ? 'update' : 'store'; ?>" class="form" novalidate>
    <?php echo Csrf::field(); ?>
    <?php if ($id) : ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php endif; ?>
    <div class="form-group"><label for="code">Código *</label>
        <input type="text" id="code" name="code" maxlength="20" required value="<?php echo e($old['code'] ?? ''); ?>" class="<?php echo isset($errors['code']) ? 'error' : ''; ?>">
        <?php if (isset($errors['code'])) : ?><span class="error-message"><?php echo e($errors['code']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="zone">Zona / vestuario *</label>
        <input type="text" id="zone" name="zone" maxlength="50" required value="<?php echo e($old['zone'] ?? ''); ?>" class="<?php echo isset($errors['zone']) ? 'error' : ''; ?>">
        <?php if (isset($errors['zone'])) : ?><span class="error-message"><?php echo e($errors['zone']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="status">Estado *</label>
        <select id="status" name="status" class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
            <?php foreach (Locker::STATUSES as $v => $l) : ?>
                <?php if ($v === 'occupied' && ($old['status'] ?? '') !== 'occupied') : continue; endif; ?>
                <option value="<?php echo e($v); ?>"<?php echo ($old['status'] ?? '') === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['status'])) : ?><span class="error-message"><?php echo e($errors['status']); ?></span><?php endif; ?>
        <span class="hint">Para ocupar o liberar usa los botones Asignar / Liberar.</span></div>
    <div class="form-group"><label for="notes">Notas</label><textarea id="notes" name="notes" rows="2"><?php echo e($old['notes'] ?? ''); ?></textarea></div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=locker&amp;action=index" class="btn btn-secondary">Cancelar</a></div>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
