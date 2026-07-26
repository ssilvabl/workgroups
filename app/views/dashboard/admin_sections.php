<?php $adminSection = $adminSection ?? 'panel'; ?>
<?php if ($adminSection === 'panel'): ?>
    <h2>Estadisticas Generales</h2>
    <div class="grid">
        <div class="card">
            <div class="card-title">Usuarios activos</div>
            <h3 style="color: var(--primary-color); font-size: 2rem;"><?php echo intval($usuarios_activos ?? 0); ?></h3>
        </div>
        <div class="card">
            <div class="card-title">Publicaciones del mes</div>
            <h3 style="color: var(--primary-color); font-size: 2rem;"><?php echo intval($publicaciones_mes ?? 0); ?></h3>
        </div>
        <div class="card">
            <div class="card-title">Eventos programados</div>
            <h3 style="color: var(--primary-color); font-size: 2rem;"><?php echo intval($eventos_programados ?? 0); ?></h3>
        </div>
    </div>

    <h2 style="margin-top: 2rem;">Actividad Reciente</h2>
    <div class="card">
        <?php if (!empty($actividades)): ?>
            <ul style="list-style:none;padding-left:0;">
                <?php foreach ($actividades as $a): ?>
                    <li style="padding:0.6rem 0;border-bottom:1px solid var(--border-color);">
                        <strong><?php echo sanitize_text($a['usuario_nombre']); ?></strong>
                        <div style="font-size:0.95rem;color:var(--text-color);"><?php echo sanitize_text($a['accion']); ?> - <?php echo sanitize_text($a['detalle']); ?></div>
                        <div style="font-size:0.8rem;color:#666;margin-top:0.25rem;"><?php echo htmlspecialchars($a['fecha']); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No hay actividad reciente.</p>
        <?php endif; ?>
    </div>
<?php elseif ($adminSection === 'reportes'): ?>
    <h2>Reportes</h2>
    <div class="card">
        <h3>Resumen del sistema</h3>
        <div class="grid">
            <div class="stat-card">
                <h4>Usuarios totales</h4>
                <h3><?php echo intval($usuarios_total ?? 0); ?></h3>
            </div>
            <div class="stat-card">
                <h4>Activos</h4>
                <h3><?php echo intval($usuarios_activos ?? 0); ?></h3>
            </div>
            <div class="stat-card">
                <h4>Inactivos</h4>
                <h3><?php echo intval($usuarios_inactivos ?? 0); ?></h3>
            </div>
            <div class="stat-card">
                <h4>Creados este mes</h4>
                <h3><?php echo intval($usuarios_mes ?? 0); ?></h3>
            </div>
            <div class="stat-card">
                <h4>Total eventos</h4>
                <h3><?php echo intval($eventos_total ?? 0); ?></h3>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>Distribucion por rol</h3>
        <table>
            <thead>
                <tr><th>Rol</th><th>Total</th></tr>
            </thead>
            <tbody>
                <?php if (!empty($tipos)): foreach ($tipos as $t): ?>
                    <tr><td><?php echo htmlspecialchars($t['rol']); ?></td><td><?php echo intval($t['total']); ?></td></tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="2">No hay datos.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($adminSection === 'solicitudes'): ?>
    <h2>Solicitudes</h2>
    <?php if (!empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Origen</th>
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
                    ?>
                    <tr>
                        <td><?php echo intval($solicitud['id']); ?></td>
                        <td><?php echo htmlspecialchars($solicitud['origen_nombre']); ?> (<?php echo htmlspecialchars($solicitud['origen_rol']); ?>)</td>
                        <td><?php echo htmlspecialchars($solicitud['asunto']); ?></td>
                        <td><?php echo htmlspecialchars($solicitud['descripcion']); ?></td>
                        <td><span style="background:<?php echo $color; ?>;color:#fff;padding:0.25rem 0.55rem;border-radius:999px;font-size:0.8rem;"><?php echo htmlspecialchars($estado); ?></span></td>
                        <td><?php echo htmlspecialchars($solicitud['fecha_creacion']); ?></td>
                        <td>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes" style="display:flex;gap:0.4rem;align-items:center;">
                                <input type="hidden" name="action" value="update_estado">
                                <input type="hidden" name="solicitud_id" value="<?php echo (int)$solicitud['id']; ?>">
                                <select name="estado" style="padding:0.25rem;">
                                    <option value="Pendiente" <?php echo ($estado === 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="En revisión" <?php echo ($estado === 'En revisión') ? 'selected' : ''; ?>>En revision</option>
                                    <option value="Completada" <?php echo ($estado === 'Completada') ? 'selected' : ''; ?>>Completada</option>
                                </select>
                                <button class="btn btn-primary" style="padding:0.25rem 0.6rem;font-size:0.8rem;">Guardar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7">No hay solicitudes registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($adminSection === 'configuracion'): ?>
    <h2>Configuracion de la cuenta</h2>

    <?php if (!empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card" style="max-width: 600px;">
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion">
            <div class="form-group">
                <label>Nombre completo</label>
                <input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($config['nombre_completo'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Correo</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($config['correo'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Nueva contrasena (dejar en blanco para mantener)</label>
                <input type="password" name="new_password">
            </div>
            <div class="form-group">
                <label for="tema">Tema</label>
                <select id="tema" name="tema">
                    <option value="claro" <?php echo (($config['tema'] ?? 'claro') === 'claro') ? 'selected' : ''; ?>>Claro</option>
                    <option value="oscuro" <?php echo (($config['tema'] ?? 'claro') === 'oscuro') ? 'selected' : ''; ?>>Oscuro</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Guardar</button>
        </form>
    </div>
<?php endif; ?>
