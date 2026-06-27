<?php include '../app/views/layouts/header.php'; ?>

<h2>Mensajería Interna</h2>

<?php if (!empty($_SESSION['mensaje'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
<?php endif; ?>

<div class="social-shell">
    <aside class="social-sidebar card">
        <h3>Grupos</h3>
        <ul class="social-list">
            <?php foreach ($grupos as $grupo): ?>
                <li>
                    <strong><?php echo htmlspecialchars($grupo['nombre']); ?></strong>
                    <span><?php echo (int)$grupo['miembros']; ?> miembros</span>
                </li>
            <?php endforeach; ?>
        </ul>

        <h3 style="margin-top: 1.5rem;">Chats privados</h3>
        <ul class="social-list">
            <?php foreach ($privados as $privado): ?>
                <li>
                    <strong><?php echo htmlspecialchars($privado['nombre']); ?></strong>
                    <span><?php echo htmlspecialchars($privado['estado']); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <section class="social-main card">
        <div class="social-header">
            <h3>Canal General</h3>
            <span>En tiempo real</span>
        </div>
        <div class="social-feed">
            <?php foreach ($mensajes as $mensaje): ?>
                <article class="social-post">
                    <strong><?php echo htmlspecialchars($mensaje['usuario']); ?></strong>
                    <p><?php echo htmlspecialchars($mensaje['contenido']); ?></p>
                    <small><?php echo htmlspecialchars($mensaje['canal'] ?? 'General'); ?></small>
                </article>
            <?php endforeach; ?>
        </div>
        <form method="POST" action="<?php echo BASE_URL; ?>?page=mensajes&action=enviar" class="social-form">
            <input type="text" name="contenido" placeholder="Escribe un mensaje..." required>
            <select name="canal">
                <option value="General">General</option>
                <option value="Marketing">Marketing</option>
                <option value="RRHH">RRHH</option>
                <option value="Tecnología">Tecnología</option>
            </select>
            <button type="submit" class="btn btn-primary">Enviar</button>
        </form>
    </section>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
