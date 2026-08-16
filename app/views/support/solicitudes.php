<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding:1rem 1.5rem; color:white;">Solicitudes</h3>
        <?php if (($_SESSION['usuario_rol'] ?? '') === 'administrador'): ?>
            <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
            <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
            <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
            <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
            <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
        <?php else: ?>
            <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=soporte"><span>Soporte</span></a>
            <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=solicitudes"><span>Solicitudes</span></a>
            <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard"><span>Dashboard</span></a>
        <?php endif; ?>
    </aside>

    <div class="main-content">
        <h2>Solicitudes</h2>
        <?php $flash = get_flash('solicitudes'); if (!empty($flash)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
        <?php endif; ?>
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Origen</th>
                        <th>Asunto</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($solicitudes)): foreach ($solicitudes as $solicitud): ?>
                        <tr>
                            <td><?php echo intval($solicitud['id']); ?></td>
                            <td><?php echo htmlspecialchars($solicitud['origen_nombre']); ?> (<?php echo htmlspecialchars($solicitud['origen_rol']); ?>)</td>
                            <td><?php echo htmlspecialchars($solicitud['asunto']); ?></td>
                            <td><?php echo htmlspecialchars($solicitud['descripcion']); ?></td>
                            <td>
                                <?php
                                $estado = $solicitud['estado'] ?? 'Pendiente';
                                $color = '#6c757d';
                                if ($estado === 'Completada') $color = '#198754';
                                if ($estado === 'En revisión') $color = '#fd7e14';
                                if ($estado === 'Pendiente') $color = '#6f42c1';
                                if ($estado === 'Cancelada') $color = '#dc3545';
                                ?>
                                <span style="background:<?php echo $color; ?>;color:#fff;padding:0.25rem 0.55rem;border-radius:999px;font-size:0.8rem;"><?php echo htmlspecialchars($estado); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($solicitud['fecha_creacion']); ?></td>
                            <td>
                                <?php if (($_SESSION['usuario_rol'] ?? '') === 'administrador'): ?>
                                    <form method="POST" style="display:flex;gap:0.4rem;align-items:flex-start;flex-wrap:wrap;">
                                        <input type="hidden" name="action" value="update_estado">
                                        <input type="hidden" name="solicitud_id" value="<?php echo (int)$solicitud['id']; ?>">
                                        <div style="display:flex;flex-direction:column;gap:0.25rem;min-width:180px;">
                                            <select name="estado" style="padding:0.25rem;">
                                                <option value="Pendiente" <?php echo ($estado === 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                                <option value="En revisión" <?php echo ($estado === 'En revisión') ? 'selected' : ''; ?>>En revisión</option>
                                                <option value="Completada" <?php echo ($estado === 'Completada') ? 'selected' : ''; ?>>Completada</option>
                                            </select>
                                            <textarea name="observaciones" rows="2" placeholder="Observación requerida" required style="width:100%;min-width:180px;"><?php echo htmlspecialchars($solicitud['observaciones'] ?? ''); ?></textarea>
                                        </div>
                                        <button class="btn btn-primary btn-sm">Guardar</button>
                                    </form>
                                <?php else: ?>
                                    <?php
                                    $canCancel = ((int)($solicitud['origen_id'] ?? 0) === (int)($_SESSION['usuario_id'] ?? 0))
                                        && ($estado !== 'Completada')
                                        && ($estado !== 'Cancelada');
                                    ?>
                                    <?php if ($canCancel): ?>
                                        <form method="POST" style="display:flex;flex-direction:column;gap:0.35rem;align-items:flex-start;">
                                            <input type="hidden" name="action" value="cancelar">
                                            <input type="hidden" name="solicitud_id" value="<?php echo (int)$solicitud['id']; ?>">
                                            <textarea name="observaciones" rows="2" placeholder="Observación requerida" required style="min-width:180px;"><?php echo htmlspecialchars($solicitud['observaciones'] ?? ''); ?></textarea>
                                            <button class="btn btn-danger btn-sm">Cancelar</button>
                                        </form>
                                    <?php else: ?>
                                        <small style="color:#666;">Sin acciones</small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="7">No hay solicitudes registradas.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
