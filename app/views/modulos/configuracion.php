<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Administrador</h3>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>

    <div class="main-content">
        <h2>Configuración de la cuenta</h2>

        <?php if (!empty($_SESSION['mensaje'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
        <?php endif; ?>

        <div class="card" style="max-width: 600px;">
            <form method="POST">
                <div class="form-group">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($config['nombre_completo'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Correo</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($config['correo'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Nueva contraseña (dejar en blanco para mantener)</label>
                    <input type="password" name="new_password">
                </div>
                <div class="form-group">
                    <label for="tema">Tema</label>
                    <select id="tema" name="tema">
                        <option value="claro" <?php echo (($config['tema'] ?? 'claro') === 'claro') ? 'selected' : ''; ?>>Claro</option>
                        <option value="oscuro" <?php echo (($config['tema'] ?? 'claro') === 'oscuro') ? 'selected' : ''; ?>>Oscuro</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
