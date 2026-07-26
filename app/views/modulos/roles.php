<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Administrador</h3>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>

    <div class="main-content">
        <h2>Roles y Permisos</h2>
        <div class="card">
            <h3>Roles disponibles</h3>
            <p>Define quién puede acceder a cada módulo y qué acciones puede realizar.</p>
        </div>
        <div class="card">
            <h3>Permisos por rol</h3>
            <ul style="padding-left: 1.2rem;">
                <li>Administrador: acceso completo.</li>
                <li>Empresa: gestión de empleados, eventos y documentos.</li>
                <li>Colaborador: ver información y participar en mensajes.</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
