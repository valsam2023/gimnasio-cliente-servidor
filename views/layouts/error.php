<?php require_once __DIR__ . '/header.php'; ?>
<h2>No se pudo completar la solicitud</h2>
<div class="alert alert-error"><?php echo e($message ?? 'Error'); ?></div>
<p><a href="/index.php" class="btn btn-secondary">Volver al inicio</a></p>
<?php require_once __DIR__ . '/footer.php'; ?>
