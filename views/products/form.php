<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2><?php echo e($pageTitle); ?></h2>
<form method="POST" action="/index.php?controller=product&amp;action=<?php echo $id ? 'update' : 'store'; ?>" class="form" novalidate>
    <?php echo Csrf::field(); ?><?php if ($id) : ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php endif; ?>
    <?php foreach ([['sku', 'SKU *', 40], ['name', 'Nombre *', 120]] as [$f, $label, $max]) : ?>
    <div class="form-group"><label for="<?php echo e($f); ?>"><?php echo e($label); ?></label>
        <input type="text" id="<?php echo e($f); ?>" name="<?php echo e($f); ?>" maxlength="<?php echo (int) $max; ?>" required value="<?php echo e($old[$f] ?? ''); ?>" class="<?php echo isset($errors[$f]) ? 'error' : ''; ?>">
        <?php if (isset($errors[$f])) : ?><span class="error-message"><?php echo e($errors[$f]); ?></span><?php endif; ?></div>
    <?php endforeach; ?>
    <div class="form-group"><label for="category">Categoría *</label>
        <select id="category" name="category" class="<?php echo isset($errors['category']) ? 'error' : ''; ?>"><option value="">Selecciona…</option>
            <?php foreach (Product::CATEGORIES as $c) : ?><option<?php echo ($old['category'] ?? '') === $c ? ' selected' : ''; ?>><?php echo e($c); ?></option><?php endforeach; ?></select>
        <?php if (isset($errors['category'])) : ?><span class="error-message"><?php echo e($errors['category']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="description">Descripción</label><textarea id="description" name="description" rows="2"><?php echo e($old['description'] ?? ''); ?></textarea></div>
    <div class="form-group"><label for="price">Precio de venta (USD) *</label>
        <input type="text" inputmode="decimal" id="price" name="price" required value="<?php echo e($old['price'] ?? ''); ?>" class="<?php echo isset($errors['price']) ? 'error' : ''; ?>">
        <?php if (isset($errors['price'])) : ?><span class="error-message"><?php echo e($errors['price']); ?></span><?php endif; ?></div>
    <div class="form-group"><label for="min_stock">Stock mínimo (alerta)</label>
        <input type="text" inputmode="numeric" id="min_stock" name="min_stock" value="<?php echo e($old['min_stock'] ?? '0'); ?>" class="<?php echo isset($errors['min_stock']) ? 'error' : ''; ?>">
        <?php if (isset($errors['min_stock'])) : ?><span class="error-message"><?php echo e($errors['min_stock']); ?></span><?php endif; ?></div>
    <?php if (!$id) : ?>
    <div class="form-group"><label for="stock">Existencias iniciales</label>
        <input type="text" inputmode="numeric" id="stock" name="stock" value="<?php echo e($old['stock'] ?? '0'); ?>" class="<?php echo isset($errors['stock']) ? 'error' : ''; ?>">
        <?php if (isset($errors['stock'])) : ?><span class="error-message"><?php echo e($errors['stock']); ?></span><?php endif; ?></div>
    <?php else : ?><p class="hint">Las existencias cambian solo con movimientos de inventario (entrada, salida o ajuste).</p><?php endif; ?>
    <div class="form-group"><label><input type="checkbox" name="active" value="1"<?php echo !empty($old['active']) ? ' checked' : ''; ?>> Producto activo</label></div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Guardar</button>
        <a class="btn btn-secondary" href="/index.php?controller=product&amp;action=index">Cancelar</a></div>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
