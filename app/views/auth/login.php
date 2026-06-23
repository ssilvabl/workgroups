<?php include '../app/views/layouts/header.php'; ?>

<div style="max-width: 600px; margin: 2rem auto;">
    <div class="card">
        <h2 style="text-align: center; margin-bottom: 2rem;">Iniciar Sesión</h2>
        
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="email">Correo corporativo</label>
                <input type="email" id="email" name="email" placeholder="correo@empresa.com" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem;">Ingresar</button>
        </form>
        
        <p style="text-align: center; margin-top: 1.5rem;">
            ¿No tienes cuenta? <a href="<?php echo BASE_URL; ?>?page=register" style="color: #0055CC; text-decoration: none;">Registrarse</a>
        </p>
    </div>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
