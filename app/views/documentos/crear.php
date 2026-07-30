<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Agregar Documento</h2>
<div class="card form-card" style="max-width: 600px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
        <?php echo csrf_field(); ?>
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
        <div class="form-group">
            <label>Contenido del documento</label>
            <textarea id="contenido_html" name="contenido_html" rows="10" required></textarea>
        </div>
        <div class="form-group">
            <label>Visibilidad</label>
            <select name="visibilidad">
                <option value="workgroup">Documentos de WorkGroup (todos)</option>
                <option value="empresa">Documento de Empresa</option>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Guardar documento</button>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
