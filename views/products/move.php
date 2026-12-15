<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Movimiento: <?php echo e($product['name']); ?></h2>
<p class="hint">SKU <?php echo e($product['sku']); ?> · Existencias actuales: <strong><?php echo (int) $product['stock']; ?></strong></p>
<?php if ($error) : ?><div class="alert alert-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<form method="POST" action="/index.php?controller=product&amp;action=move" class="form">
    <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>">
    <div class="form-group"><label for="type">Tipo *</label><select id="type" name="type">
        <?php foreach (Product::TYPES as $v => $l) : ?><option value="<?php echo e($v); ?>"<?php echo ($old['type'] ?? '') === $v ? ' selected' : ''; ?>><?php echo e($l); ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="quantity">Cantidad *</label><input type="number" id="quantity" name="quantity" required value="<?php echo e($old['quantity'] ?? ''); ?>">
        <span class="hint">Entrada y salida: entero positivo. Ajuste: puede ser negativo (corrige la existencia).</span></div>
    <div class="form-group"><label for="reason">Motivo <span class="hint">(obligatorio en ajustes)</span></label><input id="reason" name="reason" maxlength="200" value="<?php echo e($old['reason'] ?? ''); ?>"></div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Registrar</button>
        <a class="btn btn-secondary" href="/index.php?controller=product&amp;action=index">Cancelar</a></div>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
