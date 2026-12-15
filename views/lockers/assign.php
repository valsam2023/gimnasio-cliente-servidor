<?php require __DIR__ . '/../layouts/header.php'; ?>
<h2>Asignar casillero <?php echo e($locker['code']); ?></h2>
<?php if ($error) : ?><div class="alert alert-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
<form method="POST" action="/index.php?controller=locker&amp;action=assign" class="form">
    <?php echo Csrf::field(); ?><input type="hidden" name="id" value="<?php echo (int) $locker['id']; ?>">
    <p class="hint">Zona: <?php echo e($locker['zone']); ?> · Estado: <?php echo e(Locker::STATUSES[$locker['status']]); ?></p>
    <div class="form-group"><label for="member_id">Miembro activo *</label>
        <select id="member_id" name="member_id" required><option value="">Selecciona…</option>
            <?php foreach ($members as $m) : ?><option value="<?php echo (int) $m['id']; ?>"><?php echo e($m['name'] . ' — ' . $m['email']); ?></option><?php endforeach; ?>
        </select></div>
    <div class="form-group"><label for="notes">Notas</label><textarea id="notes" name="notes" rows="2"></textarea></div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Asignar</button>
        <a href="/index.php?controller=locker&amp;action=index" class="btn btn-secondary">Cancelar</a></div>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
