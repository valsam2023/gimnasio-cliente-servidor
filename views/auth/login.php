<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<h2>Iniciar sesión</h2>
<?php if (!empty($error)) : ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
<?php endif; ?>
<form method="POST" action="/index.php?controller=auth&amp;action=authenticate" class="form">
    <?php echo Csrf::field(); ?>
    <div class="form-group">
        <label for="username">Usuario</label>
        <input type="text" id="username" name="username" required autocomplete="username" autofocus>
    </div>
    <div class="form-group">
        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Entrar</button></div>
</form>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
