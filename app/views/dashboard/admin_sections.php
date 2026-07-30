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
                                <?php echo csrf_field(); ?>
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
<?php elseif ($adminSection === 'departamentos'): ?>
    <h2>Gestión de Departamentos</h2>

    <?php if (!empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1rem;">
        <h3 style="margin-top:0;" id="departamentoFormTitle">Crear departamento</h3>
        <form id="departamentoForm" method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos">
            <input type="hidden" name="action" value="save_departamento">
            <input type="hidden" name="departamento_id" value="0">
            <div class="grid">
                <div class="form-group">
                    <label>Empresa</label>
                    <select name="empresa_id" <?php echo !empty($departamento_empresas) ? '' : 'data-locked="1"'; ?> style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;">
                        <?php if (!empty($departamento_empresas)): foreach ($departamento_empresas as $empresa): ?>
                            <option value="<?php echo (int)$empresa['id']; ?>" <?php echo ((int)($departamento_form['empresa_id'] ?? 0) === (int)$empresa['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($empresa['nombre_empresa'] ?: $empresa['nombre_completo']); ?></option>
                        <?php endforeach; else: ?>
                            <option value="<?php echo (int)($departamento_form['empresa_id'] ?? 0); ?>" selected><?php echo htmlspecialchars($_SESSION['nombre_empresa'] ?? 'Empresa'); ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="Activo">Activo</option>
                        <option value="Inactivo">Inactivo</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Nombre</label>
                <input type="text" name="nombre" required>
            </div>
            <div class="form-group">
                <label>Responsable</label>
                <input type="text" name="responsable">
            </div>
            <div class="grid">
                <div class="form-group">
                    <label>Colaboradores</label>
                    <select name="usuarios[]" multiple size="8" style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;min-height:220px;">
                        <?php if (!empty($departamento_usuarios)): foreach ($departamento_usuarios as $usuario): ?>
                            <option value="<?php echo (int)$usuario['id']; ?>"><?php echo htmlspecialchars($usuario['nombre_completo'] . (!empty($usuario['correo']) ? ' - ' . $usuario['correo'] : '')); ?></option>
                        <?php endforeach; else: ?>
                            <option value="" disabled>No hay colaboradores disponibles</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Empleados</label>
                    <select name="empleados[]" multiple size="8" style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;min-height:220px;">
                        <?php if (!empty($departamento_empleados)): foreach ($departamento_empleados as $empleado): ?>
                            <option value="<?php echo (int)$empleado['id']; ?>"><?php echo htmlspecialchars($empleado['nombre'] . (!empty($empleado['correo']) ? ' - ' . $empleado['correo'] : '')); ?></option>
                        <?php endforeach; else: ?>
                            <option value="" disabled>No hay empleados disponibles</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Guardar departamento</button>
                <button id="departamentoCancelEdit" class="btn btn-secondary" style="display:none;">Cancelar edición</button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-bottom:1rem;">
        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;">
            <div class="form-group" style="margin:0;min-width:220px;flex:1;">
                <label for="adminDepartamentosSearch">Buscar</label>
                <input type="text" id="adminDepartamentosSearch" placeholder="Nombre, responsable o empresa">
            </div>
            <div class="form-group" style="margin:0;min-width:220px;flex:1;">
                <label for="adminDepartamentosEstado">Estado</label>
                <select id="adminDepartamentosEstado">
                    <option value="all">Todos</option>
                    <option value="activo">Activos</option>
                    <option value="inactivo">Inactivos</option>
                </select>
            </div>
        </div>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Empresa</th>
                    <th>Responsable</th>
                    <th>Estado</th>
                    <th>Colaboradores</th>
                    <th>Empleados</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($departamentos)): foreach ($departamentos as $departamento):
                    $payload = htmlspecialchars(json_encode([
                        'id' => (int)$departamento['id'],
                        'nombre' => (string)$departamento['nombre'],
                        'responsable' => (string)($departamento['responsable'] ?? ''),
                        'estado' => (string)($departamento['estado'] ?? 'Activo'),
                        'empresa_id' => (int)($departamento['empresa_id'] ?? 0),
                        'empresa_nombre' => (string)($departamento['empresa_nombre'] ?? ''),
                        'usuarios_nombres' => (string)($departamento['usuarios_nombres'] ?? ''),
                        'empleados_nombres' => (string)($departamento['empleados_nombres'] ?? ''),
                        'usuarios_ids' => !empty($departamento['usuarios_ids']) ? array_map('intval', explode(',', $departamento['usuarios_ids'])) : [],
                        'empleados_ids' => !empty($departamento['empleados_ids']) ? array_map('intval', explode(',', $departamento['empleados_ids'])) : []
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                    <tr class="admin-dept-row" data-dept-name="<?php echo htmlspecialchars(strtolower($departamento['nombre'])); ?>" data-dept-responsable="<?php echo htmlspecialchars(strtolower($departamento['responsable'] ?? '')); ?>" data-dept-empresa="<?php echo htmlspecialchars(strtolower($departamento['empresa_nombre'] ?? '')); ?>" data-dept-estado="<?php echo htmlspecialchars(strtolower($departamento['estado'] ?? 'activo')); ?>">
                        <td><?php echo htmlspecialchars($departamento['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($departamento['empresa_nombre'] ?? 'Empresa'); ?></td>
                        <td><?php echo htmlspecialchars($departamento['responsable'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($departamento['estado'] ?? 'Activo'); ?></td>
                        <td><?php echo (int)($departamento['usuarios_count'] ?? 0); ?></td>
                        <td><?php echo (int)($departamento['empleados_count'] ?? 0); ?></td>
                        <td style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                            <button type="button" class="btn btn-secondary admin-dept-detail-btn" data-target="admin-dept-detail-<?php echo (int)$departamento['id']; ?>" style="padding:0.3rem 0.65rem;font-size:0.85rem;">Detalle</button>
                            <button type="button" class="btn btn-secondary" data-action="edit-departamento" data-departamento="<?php echo $payload; ?>" style="padding:0.3rem 0.65rem;font-size:0.85rem;">Editar</button>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos" onsubmit="return confirm('¿Eliminar este departamento?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_departamento">
                                <input type="hidden" name="departamento_id" value="<?php echo (int)$departamento['id']; ?>">
                                <button class="btn" style="background:#dc3545;color:#fff;padding:0.3rem 0.65rem;font-size:0.85rem;">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                    <tr id="admin-dept-detail-<?php echo (int)$departamento['id']; ?>" class="admin-dept-detail-row" style="display:none;background:#fafafa;">
                        <td colspan="7">
                            <div class="grid" style="margin:0;">
                                <div class="card" style="margin:0;">
                                    <div class="card-title">Colaboradores</div>
                                    <p style="margin-bottom:0;word-break:break-word;"><?php echo htmlspecialchars($departamento['usuarios_nombres'] ?: 'Sin colaboradores asignados'); ?></p>
                                </div>
                                <div class="card" style="margin:0;">
                                    <div class="card-title">Empleados</div>
                                    <p style="margin-bottom:0;word-break:break-word;"><?php echo htmlspecialchars($departamento['empleados_nombres'] ?: 'Sin empleados asignados'); ?></p>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7">No hay departamentos registrados.</td></tr>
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
            <?php echo csrf_field(); ?>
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
