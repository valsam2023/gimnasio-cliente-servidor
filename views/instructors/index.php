<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<h2>Gestión de Instructores</h2>
<div class="actions"><a href="/index.php?controller=instructor&amp;action=create" class="btn btn-primary">Nuevo Instructor</a></div>
<table class="table">
    <thead><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Especialización</th><th>Contratación</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php if (empty($instructors)) : ?>
        <tr><td colspan="7" class="text-center">No hay instructores registrados</td></tr>
    <?php else : ?>
        <?php foreach ($instructors as $instructor) : ?>
            <tr>
                <td><?php echo e($instructor['id']); ?></td>
                <td><?php echo e($instructor['name']); ?></td>
                <td><?php echo e($instructor['email']); ?></td>
                <td><?php echo e($instructor['specialization'] ?? '-'); ?></td>
                <td><?php echo e($instructor['hire_date']); ?></td>
                <td><span class="badge badge-<?php echo $instructor['status'] === 'active' ? 'success' : 'warning'; ?>"><?php echo e($instructor['status']); ?></span></td>
                <td class="actions-cell">
                    <a href="/index.php?controller=instructor&amp;action=edit&amp;id=<?php echo (int) $instructor['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                    <form method="POST" action="/index.php?controller=instructor&amp;action=delete" class="inline-form" onsubmit="return confirm('¿Está seguro de eliminar este instructor?')">
                        <?php echo Csrf::field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $instructor['id']; ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
