<?php include '../app/views/layouts/header.php'; ?>

<h2>Gestión de Empleados</h2>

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
            <tr>
                <td>Ana López</td>
                <td>Marketing</td>
                <td>Administrador</td>
                <td><span style="color: #28A745;">Activo</span></td>
                <td>
                    <a href="#" style="color: #0055CC; text-decoration: none;">Editar</a> | 
                    <a href="#" style="color: #DC3545; text-decoration: none;">Eliminar</a>
                </td>
            </tr>
            <tr>
                <td>Carlos Ramírez</td>
                <td>TI</td>
                <td>Empleado</td>
                <td><span style="color: #28A745;">Activo</span></td>
                <td>
                    <a href="#" style="color: #0055CC; text-decoration: none;">Editar</a> | 
                    <a href="#" style="color: #DC3545; text-decoration: none;">Eliminar</a>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
