<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Gestión Documental</h2>

<a href="<?php echo BASE_URL; ?>?page=documentos&action=crear" class="btn btn-primary" style="margin-bottom: 1.5rem;">+ Agregar Documento</a>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Documento</th>
                <th>Área</th>
                <th>Fecha</th>
                <th>Creado por</th>
                <th>Visibilidad</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($documentos as $documento): ?>
                <tr>
                    <td><?php echo htmlspecialchars($documento['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($documento['area']); ?></td>
                    <td><?php echo htmlspecialchars($documento['fecha']); ?></td>
                    <td><?php echo htmlspecialchars($documento['creado_por_nombre'] ?: 'Desconocido'); ?></td>
                    <td><?php echo htmlspecialchars(ucfirst($documento['visibilidad'] ?? 'workgroup')); ?></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>?page=documentos&action=editar&id=<?php echo (int)$documento['id']; ?>">Editar</a> |
                        <a href="<?php echo BASE_URL; ?>?page=documentos&action=eliminar&id=<?php echo (int)$documento['id']; ?>" onclick="return confirm('¿Eliminar este documento?');">Eliminar</a> |
                        <a href="<?php echo BASE_URL; ?>?page=documentos&action=descargar&id=<?php echo (int)$documento['id']; ?>" target="_blank">Descargar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
