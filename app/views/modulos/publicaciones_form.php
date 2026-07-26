<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2><?php echo isset($publicacion['id']) ? 'Editar Publicación' : 'Crear Publicación'; ?></h2>

<div class="card" style="max-width: 700px;">
    <form method="POST">
        <div class="form-group">
            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($publicacion['titulo'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label for="categoria">Categoría</label>
            <input type="text" id="categoria" name="categoria" value="<?php echo htmlspecialchars($publicacion['categoria'] ?? 'General'); ?>">
        </div>
        <div class="form-group">
            <label for="contenido">Contenido</label>
            <textarea id="contenido" name="contenido" rows="6" required><?php echo htmlspecialchars($publicacion['contenido'] ?? ''); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="<?php echo BASE_URL; ?>?page=publicaciones" class="btn btn-secondary">Cancelar</a>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
