<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Editar Evento</h2>
<div class="card form-card" style="max-width: 600px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label>Título</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($evento['nombre'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Descripción</label>
            <textarea name="descripcion"><?php echo htmlspecialchars($evento['descripcion'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label>Fecha</label>
            <input type="date" name="fecha" value="<?php echo htmlspecialchars($evento['fecha'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Ubicación</label>
            <input type="text" name="ubicacion" value="<?php echo htmlspecialchars($evento['ubicacion'] ?? ''); ?>" required>
        </div>
        <button class="btn btn-primary" type="submit">Guardar cambios</button>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
