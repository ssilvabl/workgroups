<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div style="max-width: 600px; margin: 2rem auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 2rem;">Crear Cuenta</h2>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="nombre_empresa">Nombre de empresa</label>
                <input type="text" id="nombre_empresa" name="nombre_empresa" required>
            </div>
            <div class="form-group">
                <label for="nombre_completo">Nombre completo</label>
                <input type="text" id="nombre_completo" name="nombre_completo" required>
            </div>
            <div class="form-group">
                <label for="email">Correo</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="plan">Seleccionar plan</label>
                <select id="plan" name="plan" required>
                    <option value="">Selecciona un plan</option>
                    <option value="inicio">Inicio - $49.000</option>
                    <option value="intermedio">Intermedio - $149.000</option>
                    <option value="avanzado">Avanzado - $499.000</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">Crear Cuenta</button>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
