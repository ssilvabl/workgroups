<?php include '../app/views/layouts/header.php'; ?>

<h2>Publicaciones</h2>

<a href="<?php echo BASE_URL; ?>?page=publicaciones&action=crear" class="btn btn-primary" style="margin-bottom: 1rem;">+ Nueva Publicación</a>

<div class="grid">
    <?php foreach ($publicaciones as $publicacion): ?>
        <div class="card">
            <div class="card-title"><?php echo htmlspecialchars($publicacion['titulo']); ?></div>
            <p><?php echo htmlspecialchars($publicacion['contenido']); ?></p>
            <small>Categoría: <?php echo htmlspecialchars($publicacion['categoria']); ?></small>
            <p style="margin-top: 1rem;">
                <a href="<?php echo BASE_URL; ?>?page=publicaciones&action=editar&id=<?php echo (int)$publicacion['id']; ?>">Editar</a> |
                <a href="<?php echo BASE_URL; ?>?page=publicaciones&action=eliminar&id=<?php echo (int)$publicacion['id']; ?>" onclick="return confirm('¿Eliminar esta publicación?');">Eliminar</a>
            </p>
        </div>
    <?php endforeach; ?>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
