<?php
$user = Auth::user();
$pageTitle = $pageTitle ?? 'ROBLE';
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> · ROBLE</title>
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <script src="/assets/js/theme.js"></script>
    <link rel="stylesheet" href="/assets/css/roble.css">
</head>
<body class="<?php echo $user ? 'app' : 'public'; ?> <?php echo e($bodyClass ?? ''); ?>">
<a class="skip-link" href="#main">Saltar al contenido</a>
<header class="topbar">
    <?php if ($user) : ?>
        <button type="button" class="icon-btn menu-btn" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
        </button>
    <?php endif; ?>
    <a class="brand" href="/index.php"><?php require __DIR__ . '/logo.php'; ?><span class="brand-word">ROBLE</span></a>
    <span class="spacer"></span>
    <button type="button" class="icon-btn theme-btn" aria-label="Cambiar tema" title="Cambiar tema (claro / oscuro / sistema)">
        <svg class="i-sun" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <svg class="i-moon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
        <svg class="i-auto" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 20h8M12 16v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <?php if (!$user) : ?>
        <a class="btn btn-secondary btn-sm" href="/index.php?controller=auth&amp;action=login">Ingresar</a>
    <?php endif; ?>
    <?php if ($user) : ?>
        <form method="POST" action="/index.php?controller=auth&amp;action=logout" class="inline-form">
            <?php echo Csrf::field(); ?>
            <button type="submit" class="btn btn-secondary btn-sm">Salir (<?php echo e($user['username']); ?>)</button>
        </form>
    <?php endif; ?>
</header>
<div class="shell">
    <?php if ($user) : ?>
        <nav class="sidebar" id="sidebar" aria-label="Principal">
            <?php foreach (nav_items() as $group => $items) : ?>
                <p class="nav-group"><?php echo e($group); ?></p>
                <?php foreach ($items as $item) : ?>
                    <a class="nav-link<?php echo (($_GET['controller'] ?? 'dashboard') === $item[0]) ? ' active' : ''; ?>"
                       href="/index.php?controller=<?php echo e($item[0]); ?>&amp;action=index"><?php echo e($item[1]); ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <main class="main" id="main">
        <?php if (!empty($_SESSION['flash'])) : ?>
            <div class="alert alert-<?php echo $_SESSION['flash']['type'] === 'success' ? 'success' : 'error'; ?>" role="alert">
                <?php echo e($_SESSION['flash']['message']); ?>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>
        <?php if (isset($_GET['success'])) : ?>
            <div class="alert alert-success" role="status">
                <?php
                $okMessages = [
                    'created' => 'Registro creado correctamente.',
                    'updated' => 'Registro actualizado correctamente.',
                    'deleted' => 'Registro eliminado correctamente.',
                ];
                echo e($okMessages[(string) $_GET['success']] ?? 'Operación exitosa.');
                ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])) : ?>
            <div class="alert alert-error" role="alert">
                <?php
                $errMessages = [
                    'not_found' => 'Registro no encontrado.',
                    'delete_failed' => 'No se pudo eliminar el registro.',
                ];
                echo e($errMessages[(string) $_GET['error']] ?? 'Ha ocurrido un error.');
                ?>
            </div>
        <?php endif; ?>
