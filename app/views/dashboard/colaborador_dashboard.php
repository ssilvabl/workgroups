<?php include '../app/views/layouts/header.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Colaborador</h3>
        <div class="sidebar-item active"><a href="<?php echo BASE_URL; ?>?page=dashboard">Mi Perfil</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=dashboard#noticias">Noticias</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=dashboard#mensajes">Mensajes</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=eventos">Eventos</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=documentos">Documentos</a></div>
        <div class="sidebar-item"><a href="<?php echo BASE_URL; ?>?page=dashboard#configuracion">Configuración</a></div>
    </aside>
    
    <div class="main-content">
        <section class="card dashboard-hero">
            <div>
                <span class="pill">Tu espacio de trabajo</span>
                <h2>Bienvenido de nuevo</h2>
                <p>Gestiona tus tareas, revisa novedades y mantente conectado con tu equipo.</p>
            </div>
            <div class="hero-actions">
                <a href="<?php echo BASE_URL; ?>?page=eventos" class="btn btn-primary">Ver eventos</a>
                <a href="<?php echo BASE_URL; ?>?page=mensajes" class="btn btn-secondary">Abrir mensajes</a>
            </div>
        </section>

        <div class="grid">
            <div class="card stat-card">
                <div class="card-title">Mensajes nuevos</div>
                <h3>3</h3>
                <p>1 en grupos y 2 privados</p>
            </div>
            <div class="card stat-card">
                <div class="card-title">Eventos próximos</div>
                <h3>2</h3>
                <p>Reunión de equipo y taller interno</p>
            </div>
            <div class="card stat-card">
                <div class="card-title">Documentos compartidos</div>
                <h3>5</h3>
                <p>Listos para revisión</p>
            </div>
        </div>

        <div class="section-grid">
            <section class="card" id="noticias">
                <h3>Noticias internas</h3>
                <div class="section-list">
                    <div class="section-item">
                        <strong>Actualización de políticas</strong>
                        <span>Se implementa un nuevo proceso de seguridad para 2026.</span>
                    </div>
                    <div class="section-item">
                        <strong>Evento corporativo</strong>
                        <span>La reunión mensual se realizará el jueves a las 10:00.</span>
                    </div>
                </div>
            </section>

            <section class="card" id="mensajes">
                <h3>Actividad reciente</h3>
                <div class="section-list">
                    <div class="section-item">
                        <strong>Laura Gómez</strong>
                        <span>Compartió un nuevo anuncio en Marketing.</span>
                    </div>
                    <div class="section-item">
                        <strong>Equipo de tecnología</strong>
                        <span>Publicaron un recordatorio de mantenimiento.</span>
                    </div>
                </div>
            </section>

            <section class="card" id="configuracion">
                <h3>Configuración rápida</h3>
                <div class="section-list">
                    <div class="section-item">
                        <strong>Preferencias</strong>
                        <span>Activa notificaciones y ajusta tu experiencia.</span>
                    </div>
                    <div class="section-item">
                        <strong>Perfil</strong>
                        <span>Revisa tus datos y mantén tu información actualizada.</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
