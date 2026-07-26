<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Eventos Empresariales</h2>

<?php if (!empty($_SESSION['mensaje'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
<?php endif; ?>

<a href="<?php echo BASE_URL; ?>?page=eventos&action=crear" class="btn btn-primary" style="margin-bottom: 1.5rem;">+ Nuevo Evento</a>

<div class="grid">
    <?php foreach ($eventos as $evento): ?>
        <div class="card">
            <div class="card-title"><?php echo htmlspecialchars($evento['nombre']); ?></div>
            <p><strong>Fecha:</strong> <?php echo htmlspecialchars($evento['fecha']); ?></p>
            <p><strong>Ubicación:</strong> <?php echo htmlspecialchars($evento['ubicacion']); ?></p>
            <p><?php echo htmlspecialchars($evento['descripcion']); ?></p>
            <p><strong>Creado por:</strong> <?php echo htmlspecialchars($evento['creado_por_nombre'] ?: 'Desconocido'); ?></p>
            <p style="margin-top: 1rem;">
                <a href="<?php echo BASE_URL; ?>?page=eventos&action=editar&id=<?php echo (int)$evento['id']; ?>">Editar</a> |
                <a href="<?php echo BASE_URL; ?>?page=eventos&action=eliminar&id=<?php echo (int)$evento['id']; ?>" onclick="return confirm('¿Eliminar este evento?');">Eliminar</a>
            </p>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
