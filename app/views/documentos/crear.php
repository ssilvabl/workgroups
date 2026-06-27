<?php include '../app/views/layouts/header.php'; ?>

<h2>Agregar Documento</h2>
<div class="card form-card" style="max-width: 600px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Nombre del documento</label>
            <input type="text" name="nombre" required>
        </div>
        <div class="form-group">
            <label>Área</label>
            <input type="text" name="area" required>
        </div>
        <div class="form-group">
            <label>Fecha</label>
            <input type="text" name="fecha" required>
        </div>
        <button class="btn btn-primary" type="submit">Guardar documento</button>
    </form>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
