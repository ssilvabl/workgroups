<?php include '../app/views/layouts/header.php'; ?>

<div class="dashboard-layout">
    <div class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Colaborador</h3>
        <div class="sidebar-item active"><a href="<?php echo BASE_URL; ?>?page=dashboard">Mi Perfil</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=noticias">Noticias</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=mensajes">Mensajes</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=eventos">Eventos</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=documentos">Documentos</a></div>
    </div>
    
    <div class="main-content">
        <h2>Bienvenido de nuevo</h2>
        <div class="card">
            <p>Tienes 3 mensajes nuevos y 2 eventos próximos.</p>
        </div>
        
        <h2 style="margin-top: 2rem;">Inicio - Feed Social</h2>
        <div class="card">
            <h3>@laura.gomez</h3>
            <p>Contenido compartido por Laura Gómez</p>
            <p style="margin-top: 1rem; color: #666;">
                <span style="color: #DC3545; cursor: pointer;">❤ Me gusta</span> | 
                <span style="cursor: pointer;">💬 Comentar</span>
            </p>
        </div>
    </div>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
