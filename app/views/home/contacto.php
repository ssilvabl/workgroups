<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Contacto</h2>

<?php if (!empty($contactStatus)): ?>
    <div class="alert alert-<?php echo $contactStatus['type'] === 'success' ? 'success' : 'danger'; ?>">
        <?php echo htmlspecialchars($contactStatus['message']); ?>
    </div>
<?php endif; ?>

<div style="max-width: 600px; margin: 0 auto;">
    <div class="card">
        <h3 style="margin-bottom: 1.5rem;">Envíanos un mensaje</h3>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required>
            </div>
            <div class="form-group">
                <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" required>
            </div>
            <div class="form-group">
                <label for="mensaje">Mensaje</label>
                <textarea id="mensaje" name="mensaje" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Enviar</button>
        </form>
    </div>
    
    <div class="card" style="margin-top: 2rem; text-align: center;">
        <h3>Información de Contacto</h3>
        <p><strong>Email:</strong> contacto@workgroups.com</p>
        <p><strong>Teléfono:</strong> +57 XXXXXXXXXX</p>
        <p><strong>Horario:</strong> Lunes - Viernes, 9:00 - 18:00</p>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
