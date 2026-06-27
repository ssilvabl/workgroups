<?php include '../app/views/layouts/header.php'; ?>

<div class="dashboard-layout">
    <div class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Empresa</h3>
        <div class="sidebar-item active"><a href="<?php echo BASE_URL; ?>?page=dashboard">Inicio</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=empleados">Empleados</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=eventos">Eventos</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=documentos">Documentos</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=departamentos">Departamentos</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=publicaciones">Publicaciones</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=analiticas">Analíticas</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=configuracion">Configuración</a></div>
    </div>
    
    <div class="main-content">
        <h2>Resumen Empresarial</h2>
        <div class="grid">
            <div class="card">
                <div class="card-title">Colaboradores registrados</div>
                <h3 style="color: #0055CC; font-size: 2rem;">120</h3>
            </div>
            <div class="card">
                <div class="card-title">Departamentos activos</div>
                <h3 style="color: #0055CC; font-size: 2rem;">8</h3>
            </div>
            <div class="card">
                <div class="card-title">Documentos almacenados</div>
                <h3 style="color: #0055CC; font-size: 2rem;">542</h3>
            </div>
        </div>
        
        <h2 style="margin-top: 2rem;">Noticias Internas</h2>
        <div class="card">
            <h3>Gerencia General</h3>
            <p>Se anuncia nueva estrategia de innovación para 2026.</p>
        </div>
        
        <h2 style="margin-top: 2rem;">Feed Social Corporativo</h2>
        <div class="card">
            <h3>@marketing_team</h3>
            <p>Nueva campaña corporativa lanzada exitosamente.</p>
            <p style="margin-top: 1rem; color: #666;">
                <span style="color: #DC3545; cursor: pointer;">❤ Me gusta</span> | 
                <span style="cursor: pointer;">💬 Comentar</span> | 
                <span style="cursor: pointer;">🔗 Compartir</span>
            </p>
        </div>
    </div>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
