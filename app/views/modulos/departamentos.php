<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Departamentos</h2>

<?php if (!empty($_SESSION['mensaje'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
<?php endif; ?>

<a href="<?php echo BASE_URL; ?>?page=departamentos&action=crear" class="btn btn-primary" style="margin-bottom: 1rem;">+ Nuevo Departamento</a>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Responsable</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($departamentos as $departamento): ?>
                <tr>
                    <td><?php echo htmlspecialchars($departamento['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($departamento['responsable'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($departamento['estado']); ?></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>?page=departamentos&action=editar&id=<?php echo (int)$departamento['id']; ?>">Editar</a> |
                        <form method="POST" action="<?php echo BASE_URL; ?>?page=departamentos&action=eliminar" style="display:inline;" onsubmit="return confirm('¿Eliminar este departamento?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$departamento['id']; ?>">
                            <button type="submit" class="btn btn-link" style="padding:0;background:none;border:none;color:#0d6efd;cursor:pointer;">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
