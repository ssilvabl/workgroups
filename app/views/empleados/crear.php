<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Agregar Nuevo Empleado</h2>

<div style="max-width: 600px; margin: 0 auto;">
    <div class="card form-card">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required>
            </div>
            <div class="form-group">
                <label for="departamento">Departamento</label>
                <select id="departamento" name="departamento" required>
                    <option value="">Selecciona un departamento</option>
                    <option value="Marketing">Marketing</option>
                    <option value="TI">Tecnología e Información</option>
                    <option value="RRHH">Recursos Humanos</option>
                    <option value="Ventas">Ventas</option>
                </select>
            </div>
            <div class="form-group">
                <label for="rol">Rol</label>
                <select id="rol" name="rol" required>
                    <option value="">Selecciona un rol</option>
                    <option value="Administrador">Administrador</option>
                    <option value="Empleado">Empleado</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Crear Empleado</button>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
