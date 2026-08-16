<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div style="max-width: 600px; margin: 2rem auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 2rem;">Iniciar Sesión</h2>
        
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="email">Correo corporativo</label>
                <input type="email" id="email" name="email" placeholder="correo@empresa.com" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group" style="display:flex; align-items:center; gap:0.6rem; margin-top:0.5rem;">
                <input type="checkbox" id="remember_me" name="remember_me" value="1">
                <label for="remember_me" style="margin:0;">Recordar inicio de sesión</label>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">Ingresar</button>
        </form>
        
        <p style="text-align: center; margin-top: 1.5rem;">
            Si aún no tienes acceso, pide a tu administrador que te cree un usuario.
        </p>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
