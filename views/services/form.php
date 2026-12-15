<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2><?php echo e($pageTitle); ?></h2>
<form method="POST" action="/index.php?controller=service&amp;action=<?php echo $id ? 'update' : 'store'; ?>" class="form" novalidate>
    <?php echo Csrf::field(); ?>
    <?php if ($id) : ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php endif; ?>
    <div class="form-group"><label for="name">Nombre *</label>
        <input type="text" id="name" name="name" maxlength="100" required value="<?php echo e($old['name'] ?? ''); ?>" class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])) : ?><span class="error-message"><?php echo e($errors['name']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="category">Categoría *</label>
        <select id="category" name="category" required class="<?php echo isset($errors['category']) ? 'error' : ''; ?>">
            <option value="">Selecciona…</option>
            <?php foreach (Service::CATEGORIES as $c) : ?>
                <option value="<?php echo e($c); ?>"<?php echo ($old['category'] ?? '') === $c ? ' selected' : ''; ?>><?php echo e($c); ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category'])) : ?><span class="error-message"><?php echo e($errors['category']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="description">Descripción</label>
        <textarea id="description" name="description" rows="3"><?php echo e($old['description'] ?? ''); ?></textarea></div>
    <div class="form-group"><label for="price">Precio (USD) *</label>
        <input type="text" inputmode="decimal" id="price" name="price" required value="<?php echo e($old['price'] ?? ''); ?>" class="<?php echo isset($errors['price']) ? 'error' : ''; ?>">
        <?php if (isset($errors['price'])) : ?><span class="error-message"><?php echo e($errors['price']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="duration_minutes">Duración (minutos)</label>
        <input type="text" inputmode="numeric" id="duration_minutes" name="duration_minutes" value="<?php echo e($old['duration_minutes'] ?? ''); ?>" class="<?php echo isset($errors['duration_minutes']) ? 'error' : ''; ?>">
        <?php if (isset($errors['duration_minutes'])) : ?><span class="error-message"><?php echo e($errors['duration_minutes']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="modality">Modalidad *</label>
        <select id="modality" name="modality">
            <?php foreach (Service::MODALITIES as $v => $l) : ?>
                <option value="<?php echo e($v); ?>"<?php echo ($old['modality'] ?? '') === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="form-group"><label><input type="checkbox" name="active" value="1"<?php echo !empty($old['active']) ? ' checked' : ''; ?>> Disponible para los miembros</label></div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=service&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
