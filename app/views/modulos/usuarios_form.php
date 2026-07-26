<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="color: white;">Administrador</h3>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>

    <div class="main-content">
        <?php if (isset($usuario) && $usuario): ?>
            <h2>Editar Usuario</h2>
            <form method="POST" action="<?php echo BASE_URL; ?>?page=usuarios&action=editar&id=<?php echo (int)$usuario['id']; ?>">
                <div class="form-group">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($usuario['nombre_completo']); ?>">
                </div>
                <div class="form-group">
                    <label>Correo</label>
                    <input type="email" name="correo" value="<?php echo htmlspecialchars($usuario['correo']); ?>">
                </div>
                <div class="form-group">
                    <label>Rol</label>
                    <select name="rol">
                        <option value="administrador" <?php echo ($usuario['rol']==='administrador')? 'selected' : ''; ?>>Administrador</option>
                        <option value="empresa" <?php echo ($usuario['rol']==='empresa')? 'selected' : ''; ?>>Empresa</option>
                        <option value="colaborador" <?php echo ($usuario['rol']==='colaborador')? 'selected' : ''; ?>>Colaborador</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="activo" <?php echo ($usuario['estado']==='activo')? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?php echo ($usuario['estado']!== 'activo')? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Guardar cambios</button>
            </form>
        <?php else: ?>
            <h2>Crear Usuario</h2>
            <form method="POST" action="<?php echo BASE_URL; ?>?page=usuarios&action=crear">
                <div class="form-group">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre_completo">
                </div>
                <div class="form-group">
                    <label>Correo</label>
                    <input type="email" name="correo">
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password">
                </div>
                <div class="form-group">
                    <label>Rol</label>
                    <select name="rol">
                        <option value="empresa">Empresa</option>
                        <option value="colaborador" selected>Colaborador</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Crear usuario</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
