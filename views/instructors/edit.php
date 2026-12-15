<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<h2>Editar Instructor</h2>
<form method="POST" action="/index.php?controller=instructor&amp;action=update" class="form">
    <?php echo Csrf::field(); ?>
    <input type="hidden" name="id" value="<?php echo (int) $instructor['id']; ?>">
    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required value="<?php echo e($instructor['name'] ?? ''); ?>" class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])) : ?><span class="error-message"><?php echo e($errors['name']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required value="<?php echo e($instructor['email'] ?? ''); ?>" class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
        <?php if (isset($errors['email'])) : ?><span class="error-message"><?php echo e($errors['email']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="phone">Teléfono</label>
        <input type="tel" id="phone" name="phone" value="<?php echo e($instructor['phone'] ?? ''); ?>" class="<?php echo isset($errors['phone']) ? 'error' : ''; ?>">
        <?php if (isset($errors['phone'])) : ?><span class="error-message"><?php echo e($errors['phone']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="specialization">Especialización</label>
        <input type="text" id="specialization" name="specialization" value="<?php echo e($instructor['specialization'] ?? ''); ?>" class="<?php echo isset($errors['specialization']) ? 'error' : ''; ?>">
        <?php if (isset($errors['specialization'])) : ?><span class="error-message"><?php echo e($errors['specialization']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="hire_date">Fecha de contratación *</label>
        <input type="date" id="hire_date" name="hire_date" required value="<?php echo e($instructor['hire_date'] ?? date('Y-m-d')); ?>" class="<?php echo isset($errors['hire_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['hire_date'])) : ?><span class="error-message"><?php echo e($errors['hire_date']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="status">Estado</label>
        <select id="status" name="status">
            <?php foreach (['active' => 'Activo', 'inactive' => 'Inactivo'] as $v => $l) : ?>
                <option value="<?php echo e($v); ?>"<?php echo ($instructor['status'] ?? '') === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=instructor&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
