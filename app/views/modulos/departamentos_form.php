<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2><?php echo isset($departamento['id']) ? 'Editar Departamento' : 'Crear Departamento'; ?></h2>

<div class="card" style="max-width: 600px;">
    <form method="POST">
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($departamento['nombre'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label for="responsable">Responsable</label>
            <input type="text" id="responsable" name="responsable" value="<?php echo htmlspecialchars($departamento['responsable'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="Activo" <?php echo (($departamento['estado'] ?? 'Activo') === 'Activo') ? 'selected' : ''; ?>>Activo</option>
                <option value="Inactivo" <?php echo (($departamento['estado'] ?? 'Activo') === 'Inactivo') ? 'selected' : ''; ?>>Inactivo</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="<?php echo BASE_URL; ?>?page=departamentos" class="btn btn-secondary">Cancelar</a>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
