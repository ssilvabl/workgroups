<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Editar Empleado</h2>
<div class="card form-card" style="max-width: 600px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label>Nombre</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($empleado['nombre'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Departamento</label>
            <input type="text" name="departamento" value="<?php echo htmlspecialchars($empleado['departamento'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Rol</label>
            <input type="text" name="rol" value="<?php echo htmlspecialchars($empleado['rol'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>Estado</label>
            <select name="estado">
                <option value="Activo" <?php echo (($empleado['estado'] ?? 'Activo') === 'Activo') ? 'selected' : ''; ?>>Activo</option>
                <option value="Inactivo" <?php echo (($empleado['estado'] ?? 'Activo') === 'Inactivo') ? 'selected' : ''; ?>>Inactivo</option>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Guardar cambios</button>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
