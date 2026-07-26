<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Administrador</h3>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>

    <div class="main-content">
        <h2>Reportes</h2>
        <div class="card">
            <h3>Resumen del sistema</h3>
            <div class="grid">
                <div class="stat-card">
                    <h4>Usuarios totales</h4>
                    <h3><?php echo intval($usuarios_total ?? 0); ?></h3>
                </div>
                <div class="stat-card">
                    <h4>Activos</h4>
                    <h3><?php echo intval($usuarios_activos ?? 0); ?></h3>
                </div>
                <div class="stat-card">
                    <h4>Inactivos</h4>
                    <h3><?php echo intval($usuarios_inactivos ?? 0); ?></h3>
                </div>
                <div class="stat-card">
                    <h4>Creados este mes</h4>
                    <h3><?php echo intval($usuarios_mes ?? 0); ?></h3>
                </div>
                <div class="stat-card">
                    <h4>Total eventos</h4>
                    <h3><?php echo intval($eventos_total ?? 0); ?></h3>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>Distribución por rol</h3>
            <table>
                <thead>
                    <tr><th>Rol</th><th>Total</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($tipos)): foreach ($tipos as $t): ?>
                        <tr><td><?php echo htmlspecialchars($t['rol']); ?></td><td><?php echo intval($t['total']); ?></td></tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="2">No hay datos.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
