<?php
$pageTitle = 'Iniciar sesión';
$bodyClass = 'login';
require __DIR__ . '/../layouts/header.php';
?>
<div class="auth">
    <aside class="auth-side" aria-hidden="true">
        <p class="eyebrow">ROBLE</p>
        <p class="auth-quote">Disciplina diaria, resultados que perduran.</p>
    </aside>
    <section class="auth-card">
        <h2>Iniciar sesión</h2>
        <p class="hint">Acceso para el personal del gimnasio.</p>
        <?php if (!empty($error)) : ?>
            <div class="alert alert-error" role="alert"><?php echo e($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="/index.php?controller=auth&amp;action=authenticate" class="auth-form">
            <?php echo Csrf::field(); ?>
            <div class="form-group">
                <label for="username">Usuario</label>
                <input type="text" id="username" name="username" required autocomplete="username" autofocus>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <div class="pw">
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <button type="button" class="pw-toggle" data-toggle-password="password" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Entrar</button>
        </form>
        <p class="hint"><a href="/index.php">← Volver al inicio</a></p>
    </section>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
