<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<?php
$isAdmin = isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'administrador';
$planes = $planes ?? [];
?>

<h2>Planes Disponibles</h2>

<?php if ($isAdmin): ?>
<div class="card" style="margin-bottom:1rem;">
    <h3 style="margin-top:0;">Crear Nuevo Plan</h3>
    <form method="POST">
        <input type="hidden" name="crud_action" value="create">
        <div class="form-group"><label>Nombre</label><input type="text" name="nombre" required></div>
        <div class="form-group"><label>Precio</label><input type="text" name="precio" required></div>
        <div class="form-group"><label>Rango de colaboradores</label><input type="text" name="colaboradores" required></div>
        <div class="form-group"><label>Características (una por línea)</label><textarea name="caracteristicas" rows="5" required></textarea></div>
        <div class="form-group"><label>Texto del botón</label><input type="text" name="cta_texto" value="Contactar Ventas" required></div>
        <div class="form-group"><label>URL del botón</label><input type="url" name="cta_url" required></div>
        <div class="form-group"><label>Orden</label><input type="number" name="orden" value="0" required></div>
        <div class="form-group" style="display:flex;gap:1rem;align-items:center;">
            <label><input type="checkbox" name="destacado"> Destacado</label>
            <label><input type="checkbox" name="activo" checked> Activo</label>
        </div>
        <button type="submit" class="btn btn-primary">Crear Plan</button>
    </form>
</div>
<?php endif; ?>

<div class="grid">
<?php foreach ($planes as $plan): ?>
    <div class="card">
        <?php if ($isAdmin): ?>
            <form method="POST" style="margin-bottom:1rem;">
                <input type="hidden" name="crud_action" value="update">
                <input type="hidden" name="id" value="<?php echo (int)$plan['id']; ?>">
                <div class="form-group"><label>Nombre</label><input type="text" name="nombre" value="<?php echo htmlspecialchars($plan['nombre']); ?>" required></div>
                <div class="form-group"><label>Precio</label><input type="text" name="precio" value="<?php echo htmlspecialchars($plan['precio']); ?>" required></div>
                <div class="form-group"><label>Rango de colaboradores</label><input type="text" name="colaboradores" value="<?php echo htmlspecialchars($plan['colaboradores']); ?>" required></div>
                <div class="form-group"><label>Características (una por línea)</label><textarea name="caracteristicas" rows="5" required><?php echo htmlspecialchars($plan['caracteristicas']); ?></textarea></div>
                <div class="form-group"><label>Texto del botón</label><input type="text" name="cta_texto" value="<?php echo htmlspecialchars($plan['cta_texto']); ?>" required></div>
                <div class="form-group"><label>URL del botón</label><input type="url" name="cta_url" value="<?php echo htmlspecialchars($plan['cta_url']); ?>" required></div>
                <div class="form-group"><label>Orden</label><input type="number" name="orden" value="<?php echo (int)$plan['orden']; ?>" required></div>
                <div class="form-group" style="display:flex;gap:1rem;align-items:center;">
                    <label><input type="checkbox" name="destacado" <?php echo ((int)$plan['destacado'] === 1) ? 'checked' : ''; ?>> Destacado</label>
                    <label><input type="checkbox" name="activo" <?php echo ((int)$plan['activo'] === 1) ? 'checked' : ''; ?>> Activo</label>
                </div>
                <div style="display:flex;gap:0.5rem;">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
            <form method="POST" onsubmit="return confirm('¿Eliminar este plan?');">
                <input type="hidden" name="crud_action" value="delete">
                <input type="hidden" name="id" value="<?php echo (int)$plan['id']; ?>">
                <button type="submit" class="btn" style="background:#dc3545;color:#fff;">Eliminar</button>
            </form>
        <?php else: ?>
            <div class="card-title"><?php echo htmlspecialchars($plan['nombre']); ?></div>
            <h3 style="color: #0055CC; font-size: 2rem; margin: 1rem 0;"><?php echo htmlspecialchars($plan['precio']); ?></h3>
            <p><strong><?php echo htmlspecialchars($plan['colaboradores']); ?></strong></p>
            <ul style="margin: 1rem 0;">
                <?php foreach (preg_split('/\r\n|\r|\n/', (string)$plan['caracteristicas']) as $item): ?>
                    <?php if (trim($item) !== ''): ?>
                        <li><?php echo htmlspecialchars($item); ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <a class="btn <?php echo ((int)$plan['destacado'] === 1) ? 'btn-secondary' : 'btn-primary'; ?>" style="width: 100%; display:inline-block; text-align:center;" href="<?php echo htmlspecialchars($plan['cta_url']); ?>" target="_blank"><?php echo htmlspecialchars($plan['cta_texto']); ?></a>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
