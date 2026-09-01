<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="home-fluid-shell">
<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Administrador</h3>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=empresas"><span>Gestión de Empresas</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=preguntas"><span>Preguntas/Respuestas</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos"><span>Dependencias</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>

    <div class="main-content">
        <h2>Gestión de Usuarios</h2>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h3 style="margin:0">Usuarios del sistema</h3>
            <a class="btn btn-primary" href="<?php echo BASE_URL; ?>?page=usuarios&action=crear">Crear usuario</a>
        </div>

        <?php if (!empty($_SESSION['mensaje'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
        <?php endif; ?>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Registrado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($usuarios) && is_array($usuarios)): foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?php echo intval($u['id']); ?></td>
                            <td><?php echo htmlspecialchars($u['nombre_completo']); ?></td>
                            <td><?php echo htmlspecialchars($u['correo']); ?></td>
                            <td><?php echo htmlspecialchars($u['rol']); ?></td>
                            <td><?php echo htmlspecialchars($u['estado']); ?></td>
                            <td><?php echo htmlspecialchars($u['fecha_registro']); ?></td>
                            <td>
                                <div class="table-actions">
                                <a class="btn btn-secondary btn-sm" href="<?php echo BASE_URL; ?>?page=usuarios&action=editar&id=<?php echo $u['id']; ?>">Editar</a>
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=usuarios&action=toggle&id=<?php echo $u['id']; ?>" style="display:inline;">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn-warning btn-sm"><?php echo ($u['estado'] === 'activo') ? 'Desactivar' : 'Activar'; ?></button>
                                </form>
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=usuarios&action=reset&id=<?php echo $u['id']; ?>" style="display:inline;">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn-secondary btn-sm">Reset</button>
                                </form>
                                <?php if ((int) $u['id'] !== (int) ($_SESSION['usuario_id'] ?? 0)): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=usuarios&action=eliminar&id=<?php echo $u['id']; ?>" style="display:inline;" onsubmit="return confirm('¿Eliminar usuario?');">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                                </form>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="7">No hay usuarios registrados.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
