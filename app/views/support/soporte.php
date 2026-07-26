<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding:1rem 1.5rem; color:white;">Soporte</h3>
        <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=soporte"><span>Soporte</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard"><span>Dashboard</span></a>
    </aside>

    <div class="main-content">
        <h2>Soporte</h2>
        <?php $flash = get_flash('soporte'); if (!empty($flash)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
        <?php endif; ?>
        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label>Asunto</label>
                    <input type="text" name="asunto" required>
                </div>
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="descripcion" required></textarea>
                </div>
                <button class="btn btn-primary">Enviar solicitud</button>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
