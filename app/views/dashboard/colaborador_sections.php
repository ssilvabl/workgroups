<?php $colaboradorSection = $colaboradorSection ?? 'perfil'; ?>
<?php if ($colaboradorSection === 'perfil'): ?>
    <h2>Mi perfil</h2>
    <?php $flash = get_flash('dashboard_colaborador'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:700px;">
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=perfil">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label>Nombre de empresa</label>
                <input type="text" name="nombre_empresa" value="<?php echo htmlspecialchars($config['nombre_empresa'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Nombre completo</label>
                <input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($config['nombre_completo'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Correo</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($config['correo'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Nueva contrasena (opcional)</label>
                <input type="password" name="new_password">
            </div>
            <div class="form-group">
                <label>Tema</label>
                <select name="tema">
                    <option value="claro" <?php echo (($config['tema'] ?? 'claro') === 'claro') ? 'selected' : ''; ?>>Claro</option>
                    <option value="oscuro" <?php echo (($config['tema'] ?? 'claro') === 'oscuro') ? 'selected' : ''; ?>>Oscuro</option>
                </select>
            </div>
            <button class="btn btn-primary">Guardar cambios</button>
        </form>
    </div>
<?php elseif ($colaboradorSection === 'soporte'): ?>
    <h2>Soporte</h2>
    <?php $flash = get_flash('dashboard_colaborador'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1rem;">
        <h3>Crear solicitud</h3>
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=soporte">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="crear">
            <div class="form-group">
                <label>Asunto</label>
                <input type="text" name="asunto" required>
            </div>
            <div class="form-group">
                <label>Descripcion</label>
                <textarea name="descripcion" required></textarea>
            </div>
            <button class="btn btn-primary">Enviar solicitud</button>
        </form>
    </div>

    <div class="card">
        <h3>Mis solicitudes</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Asunto</th>
                    <th>Descripcion</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($solicitudes)): foreach ($solicitudes as $solicitud): ?>
                    <?php
                    $estado = $solicitud['estado'] ?? 'Pendiente';
                    $color = '#6c757d';
                    if ($estado === 'Completada') $color = '#198754';
                    if ($estado === 'En revision') $color = '#fd7e14';
                    if ($estado === 'En revisión') $color = '#fd7e14';
                    if ($estado === 'Pendiente') $color = '#6f42c1';
                    if ($estado === 'Cancelada') $color = '#dc3545';
                    $canCancel = ($estado !== 'Completada' && $estado !== 'Cancelada');
                    ?>
                    <tr>
                        <td><?php echo (int)$solicitud['id']; ?></td>
                        <td><?php echo htmlspecialchars($solicitud['asunto']); ?></td>
                        <td><?php echo htmlspecialchars($solicitud['descripcion']); ?></td>
                        <td><span style="background:<?php echo $color; ?>;color:#fff;padding:0.25rem 0.55rem;border-radius:999px;font-size:0.8rem;"><?php echo htmlspecialchars($estado); ?></span></td>
                        <td><?php echo htmlspecialchars($solicitud['fecha_creacion']); ?></td>
                        <td>
                            <?php if ($canCancel): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=soporte" onsubmit="return confirm('¿Cancelar esta solicitud?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="cancelar">
                                    <input type="hidden" name="solicitud_id" value="<?php echo (int)$solicitud['id']; ?>">
                                    <button class="btn" style="background:#dc3545;color:#fff;padding:0.25rem 0.6rem;font-size:0.8rem;">Cancelar</button>
                                </form>
                            <?php else: ?>
                                <small style="color:#666;">Sin acciones</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6">No hay solicitudes registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
