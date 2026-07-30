<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Gestión de Empleados</h2>

<?php if (!empty($_SESSION['mensaje'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
<?php endif; ?>

<a href="<?php echo BASE_URL; ?>?page=empleados&action=crear" class="btn btn-primary" style="margin-bottom: 1.5rem;">+ Agregar Empleado</a>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Departamento</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($empleados ?? []) as $empleado): ?>
                <tr>
                    <td><?php echo htmlspecialchars($empleado['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($empleado['departamento']); ?></td>
                    <td><?php echo htmlspecialchars($empleado['rol']); ?></td>
                    <td><span style="color: #28A745;"><?php echo htmlspecialchars($empleado['estado']); ?></span></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>?page=empleados&action=editar&id=<?php echo (int)$empleado['id']; ?>">Editar</a> |
                        <form method="POST" action="<?php echo BASE_URL; ?>?page=empleados&action=eliminar&id=<?php echo (int)$empleado['id']; ?>" style="display:inline;" onsubmit="return confirm('¿Eliminar este empleado?');">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="link-button" style="border:0;background:transparent;color:#0d6efd;padding:0;">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
