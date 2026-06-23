<?php include '../app/views/layouts/header.php'; ?>

<div class="dashboard-layout">
    <div class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Administrador</h3>
        <div class="sidebar-item active"><a href="<?php echo BASE_URL; ?>?page=dashboard">Panel General</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=usuarios">Gestión de Usuarios</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=roles">Roles y Permisos</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=reportes">Reportes</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=config_global">Configuración Global</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=seguridad">Seguridad</a></div>
    </div>
    
    <div class="main-content">
        <h2>Estadísticas Generales</h2>
        <div class="grid">
            <div class="card">
                <div class="card-title">Usuarios activos</div>
                <h3 style="color: #0055CC; font-size: 2rem;">245</h3>
            </div>
            <div class="card">
                <div class="card-title">Publicaciones del mes</div>
                <h3 style="color: #0055CC; font-size: 2rem;">89</h3>
            </div>
            <div class="card">
                <div class="card-title">Eventos programados</div>
                <h3 style="color: #0055CC; font-size: 2rem;">12</h3>
            </div>
        </div>
        
        <h2 style="margin-top: 2rem;">Actividad Reciente</h2>
        <div class="card">
            <h3>Sistema</h3>
            <p>Nuevo colaborador agregado al área de marketing.</p>
        </div>
        <div class="card">
            <h3>Administrador</h3>
            <p>Se actualizó la política de seguridad empresarial.</p>
        </div>
    </div>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
