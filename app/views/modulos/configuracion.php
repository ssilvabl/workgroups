<?php include '../app/views/layouts/header.php'; ?>

<h2>Configuración</h2>

<?php if (!empty($_SESSION['mensaje'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
<?php endif; ?>

<div class="card" style="max-width: 600px;">
    <form method="POST">
        <div class="form-group">
            <label for="tema">Tema</label>
            <select id="tema" name="tema">
                <option value="claro" <?php echo (($config['tema'] ?? 'claro') === 'claro') ? 'selected' : ''; ?>>Claro</option>
                <option value="oscuro" <?php echo (($config['tema'] ?? 'claro') === 'oscuro') ? 'selected' : ''; ?>>Oscuro</option>
            </select>
        </div>
        <div class="form-group">
            <label>
                <input type="checkbox" name="notificaciones" value="1" <?php echo (!empty($config['notificaciones'])) ? 'checked' : ''; ?>>
                Recibir notificaciones
            </label>
        </div>
        <button type="submit" class="btn btn-primary">Guardar</button>
    </form>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
