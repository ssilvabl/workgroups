<?php $empresaSection = $empresaSection ?? 'inicio'; ?>
<?php if ($empresaSection === 'inicio'): ?>
    <h2>Resumen empresarial</h2>
    <div class="grid">
        <div class="card">
            <div class="card-title">Empleados registrados</div>
            <h3 style="color: var(--primary-color); font-size: 2rem;"><?php echo (int)($empleados_total ?? 0); ?></h3>
        </div>
        <div class="card">
            <div class="card-title">Eventos proximos</div>
            <h3 style="color: var(--primary-color); font-size: 2rem;"><?php echo (int)($eventos_proximos ?? 0); ?></h3>
        </div>
        <div class="card">
            <div class="card-title">Documentos</div>
            <h3 style="color: var(--primary-color); font-size: 2rem;"><?php echo (int)($documentos_total ?? 0); ?></h3>
        </div>
        <div class="card">
            <div class="card-title">Solicitudes pendientes</div>
            <h3 style="color: var(--primary-color); font-size: 2rem;"><?php echo (int)($solicitudes_pendientes ?? 0); ?></h3>
        </div>
    </div>

    <h3 style="margin-top:1.25rem;">Proximos eventos</h3>
    <div class="card">
        <?php if (!empty($eventos_lista)): ?>
            <table>
                <thead>
                    <tr><th>Nombre</th><th>Fecha</th><th>Ubicacion</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($eventos_lista as $evento): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($evento['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($evento['fecha']); ?></td>
                            <td><?php echo htmlspecialchars($evento['ubicacion'] ?? ''); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No hay eventos registrados.</p>
        <?php endif; ?>
    </div>

    <h3 style="margin-top:1.25rem;">Publicaciones recientes</h3>
    <div class="card">
        <?php if (!empty($publicaciones_lista)): ?>
            <ul style="list-style:none;padding-left:0;margin:0;">
                <?php foreach ($publicaciones_lista as $pub): ?>
                    <li style="padding:0.65rem 0;border-bottom:1px solid var(--border-color);">
                        <strong><?php echo htmlspecialchars($pub['titulo']); ?></strong>
                        <div style="font-size:0.9rem;color:#666;">Por <?php echo htmlspecialchars($pub['creado_por_nombre'] ?? ''); ?> - <?php echo htmlspecialchars($pub['fecha_creacion']); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No hay publicaciones en tu empresa.</p>
        <?php endif; ?>
    </div>

<?php elseif ($empresaSection === 'empleados'): ?>
    <h2>Gestion de empleados</h2>
    <?php $flash = get_flash('dashboard_empresa'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>
    <?php if (!empty($empleado_creado_resumen) && is_array($empleado_creado_resumen)): ?>
        <div class="card" style="margin-bottom:1rem;border:1px solid #c9e7ff;background:#f5fbff;">
            <h3 style="margin-top:0;">Resumen del empleado creado</h3>
            <div><strong>Nombre:</strong> <?php echo htmlspecialchars($empleado_creado_resumen['nombre'] ?? ''); ?></div>
            <div><strong>Departamento:</strong> <?php echo htmlspecialchars($empleado_creado_resumen['departamento'] ?? ''); ?></div>
            <div><strong>Rol:</strong> <?php echo htmlspecialchars($empleado_creado_resumen['rol'] ?? ''); ?></div>
            <div><strong>Estado:</strong> <?php echo htmlspecialchars($empleado_creado_resumen['estado'] ?? ''); ?></div>
            <?php if (!empty($empleado_creado_resumen['usuario_creado'])): ?>
                <div><strong>Correo de acceso:</strong> <?php echo htmlspecialchars($empleado_creado_resumen['correo'] ?? ''); ?></div>
                <div><strong>Contrasena temporal:</strong> <?php echo htmlspecialchars($empleado_creado_resumen['password_temporal'] ?? ''); ?></div>
            <?php else: ?>
                <div><strong>Acceso a plataforma:</strong> No asignado</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($empleado_password_resumen) && is_array($empleado_password_resumen)): ?>
        <div class="card" style="margin-bottom:1rem;border:1px solid #ffe8b3;background:#fffaf0;">
            <h3 style="margin-top:0;">Credenciales actualizadas</h3>
            <div><strong>Empleado:</strong> <?php echo htmlspecialchars($empleado_password_resumen['nombre'] ?? ''); ?></div>
            <div><strong>Correo de acceso:</strong> <?php echo htmlspecialchars($empleado_password_resumen['correo'] ?? ''); ?></div>
            <div><strong>Nueva contrasena temporal:</strong> <?php echo htmlspecialchars($empleado_password_resumen['password_temporal'] ?? ''); ?></div>
        </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1rem;">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Departamento</th>
                    <th>Rol</th>
                    <th>Correo acceso</th>
                    <th>Estado</th>
                    <th>Fecha registro</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($empleados)): foreach ($empleados as $empleado): ?>
                    <?php
                        $payload = htmlspecialchars(json_encode([
                            'id' => (int)$empleado['id'],
                            'nombre' => (string)$empleado['nombre'],
                            'departamento' => (string)$empleado['departamento'],
                            'rol' => (string)$empleado['rol'],
                            'estado' => (string)$empleado['estado'],
                            'correo' => (string)($empleado['correo'] ?? ''),
                            'usuario_id' => (int)($empleado['usuario_id'] ?? 0)
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($empleado['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($empleado['departamento']); ?></td>
                        <td><?php echo htmlspecialchars($empleado['rol']); ?></td>
                        <td><?php echo htmlspecialchars($empleado['correo'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($empleado['estado']); ?></td>
                        <td><?php echo htmlspecialchars($empleado['fecha_creacion']); ?></td>
                        <td>
                            <div class="table-actions">
                            <button type="button" class="btn btn-secondary btn-sm" data-action="edit-empleado" data-empleado="<?php echo $payload; ?>">Editar</button>
                            <?php if (!empty($empleado['usuario_id'])): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empleados" style="display:inline;" onsubmit="return confirm('¿Regenerar contraseña de acceso para este empleado?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="reset_password_empleado">
                                    <input type="hidden" name="empleado_id" value="<?php echo (int)$empleado['id']; ?>">
                                    <button class="btn btn-warning btn-sm">Regenerar clave</button>
                                </form>
                            <?php else: ?>
                                <span style="color:#888;font-size:0.8rem;margin:0 0.35rem;">Sin acceso</span>
                            <?php endif; ?>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empleados" style="display:inline;" onsubmit="return confirm('¿Eliminar este empleado?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_empleado">
                                <input type="hidden" name="empleado_id" value="<?php echo (int)$empleado['id']; ?>">
                                <button class="btn btn-danger btn-sm">Eliminar</button>
                            </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7">No hay empleados registrados en tu empresa.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3 id="empresaEmpleadoFormTitle">Crear empleado</h3>
        <form id="empresaEmpleadoForm" method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empleados">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_empleado">
            <input type="hidden" name="empleado_id" value="">
            <div class="form-group">
                <label>Nombre</label>
                <input type="text" name="nombre" required>
            </div>
            <div class="form-group">
                <label>Departamento</label>
                <input type="text" name="departamento" required>
            </div>
            <div class="form-group">
                <label>Rol</label>
                <?php $rolesEmpresa = $empresa_roles ?? []; ?>
                <?php if (!empty($rolesEmpresa)): ?>
                    <select name="rol" required>
                        <option value="">Selecciona un rol</option>
                        <?php foreach ($rolesEmpresa as $role): ?>
                            <option value="<?php echo htmlspecialchars($role['nombre']); ?>"><?php echo htmlspecialchars($role['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <div style="padding:0.65rem;border:1px solid #f0d99a;background:#fff9e8;border-radius:6px;">
                        No hay roles configurados para tu empresa.
                        <a class="btn btn-secondary" href="<?php echo BASE_URL; ?>?page=dashboard&section=roles" style="margin-left:0.6rem;">Crear rol</a>
                    </div>
                    <input type="hidden" name="rol" value="">
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>Requiere correo para ingresar</label>
                <select name="requiere_correo" id="empleadoRequiereCorreo">
                    <option value="no" selected>No</option>
                    <option value="si">Si</option>
                </select>
            </div>
            <div class="form-group" id="empleadoCorreoGroup" style="display:none;">
                <label>Correo de acceso</label>
                <input type="email" name="correo" id="empleadoCorreoInput" placeholder="usuario@empresa.com">
            </div>
            <div class="form-group">
                <label>Estado</label>
                <select name="estado">
                    <option value="Activo">Activo</option>
                    <option value="Inactivo">Inactivo</option>
                </select>
            </div>
            <div style="display:flex;gap:0.6rem;">
                <button type="submit" class="btn btn-primary">Guardar empleado</button>
                <button id="empresaEmpleadoCancelEdit" class="btn btn-secondary" style="display:none;">Cancelar edicion</button>
            </div>
        </form>
    </div>

<?php elseif ($empresaSection === 'reportes'): ?>
    <h2>Reportes</h2>
    <div class="grid">
        <div class="card"><div class="card-title">Empleados totales</div><h3><?php echo (int)($empleados_total ?? 0); ?></h3></div>
        <div class="card"><div class="card-title">Empleados activos</div><h3><?php echo (int)($empleados_activos ?? 0); ?></h3></div>
        <div class="card"><div class="card-title">Empleados inactivos</div><h3><?php echo (int)($empleados_inactivos ?? 0); ?></h3></div>
        <div class="card"><div class="card-title">Eventos totales</div><h3><?php echo (int)($eventos_total ?? 0); ?></h3></div>
        <div class="card"><div class="card-title">Eventos proximos</div><h3><?php echo (int)($eventos_proximos ?? 0); ?></h3></div>
        <div class="card"><div class="card-title">Documentos</div><h3><?php echo (int)($documentos_total ?? 0); ?></h3></div>
        <div class="card"><div class="card-title">Solicitudes</div><h3><?php echo (int)($solicitudes_total ?? 0); ?></h3></div>
        <div class="card"><div class="card-title">Solicitudes completadas</div><h3><?php echo (int)($solicitudes_completadas ?? 0); ?></h3></div>
    </div>

    <div class="card" style="margin-top:1rem;">
        <h3>Distribucion por departamento</h3>
        <?php $departmentTotal = array_sum(array_map(function ($item) { return max(0, (int) $item['total']); }, $departamentos_stats ?? [])); $departmentDenominator = max(1, $departmentTotal); $departmentOffset = 0.0; $departmentStops = []; foreach (($departamentos_stats ?? []) as $departmentIndex => $departmentItem) { $departmentValue = ((int) $departmentItem['total'] / $departmentDenominator) * 360; $departmentStops[] = 'var(--report-color-' . (($departmentIndex % 4) + 1) . ') ' . $departmentOffset . 'deg ' . ($departmentOffset + $departmentValue) . 'deg'; $departmentOffset += $departmentValue; } ?>
        <div class="report-chart-row">
            <div class="report-donut" style="background:conic-gradient(<?php echo implode(', ', $departmentStops ?: ['#D5D9DE 0deg 360deg']); ?>);"><span><?php echo array_sum(array_map(function ($item) { return (int) $item['total']; }, $departamentos_stats ?? [])); ?></span></div>
            <div class="report-legend"><?php foreach (($departamentos_stats ?? []) as $index => $item): ?><div tabindex="0" data-report-index="<?php echo (int) $index; ?>" title="Resaltar <?php echo htmlspecialchars($item['departamento']); ?>"><i style="background:var(--report-color-<?php echo ($index % 4) + 1; ?>);"></i><?php echo htmlspecialchars($item['departamento']); ?><strong><?php echo (int) $item['total']; ?></strong></div><?php endforeach; ?></div>
        </div>
        <table>
            <thead><tr><th>Departamento</th><th>Total</th></tr></thead>
            <tbody>
                <?php if (!empty($departamentos_stats)): foreach ($departamentos_stats as $d): ?>
                    <tr><td><?php echo htmlspecialchars($d['departamento']); ?></td><td><?php echo (int)$d['total']; ?></td></tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="2">No hay datos.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($empresaSection === 'solicitudes'): ?>
    <h2>Solicitudes</h2>
    <?php $flash = get_flash('dashboard_empresa'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <?php $scope = $solicitudes_scope ?? 'propias'; ?>
    <div style="display:flex;gap:0.6rem;margin-bottom:1rem;">
        <a class="btn <?php echo ($scope === 'propias') ? 'btn-primary' : 'btn-secondary'; ?>" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes&scope=propias">Mis solicitudes</a>
        <a class="btn <?php echo ($scope === 'empleados') ? 'btn-primary' : 'btn-secondary'; ?>" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes&scope=empleados">Solicitudes de empleados</a>
    </div>

    <?php if ($scope === 'propias'): ?>
        <div class="card" style="margin-bottom:1rem;">
            <h3>Crear solicitud</h3>
            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes&scope=propias">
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
    <?php endif; ?>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <?php if ($scope === 'empleados'): ?><th>Empleado</th><?php endif; ?>
                    <th>Asunto</th>
                    <th>Descripcion</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $rows = ($scope === 'empleados') ? ($solicitudes_empleados ?? []) : ($solicitudes_propias ?? []); ?>
                <?php if (!empty($rows)): foreach ($rows as $solicitud): ?>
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
                        <?php if ($scope === 'empleados'): ?><td><?php echo htmlspecialchars($solicitud['origen_nombre'] ?? ''); ?></td><?php endif; ?>
                        <td><?php echo htmlspecialchars($solicitud['asunto']); ?></td>
                        <td><?php echo htmlspecialchars($solicitud['descripcion']); ?></td>
                        <td><span style="background:<?php echo $color; ?>;color:#fff;padding:0.25rem 0.55rem;border-radius:999px;font-size:0.8rem;"><?php echo htmlspecialchars($estado); ?></span></td>
                        <td><?php echo htmlspecialchars($solicitud['fecha_creacion']); ?></td>
                        <td>
                            <?php if ($scope === 'empleados'): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes&scope=empleados" style="display:flex;gap:0.35rem;align-items:flex-start;flex-wrap:wrap;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="update_estado_empleado">
                                    <input type="hidden" name="solicitud_id" value="<?php echo (int)$solicitud['id']; ?>">
                                    <div style="display:flex;flex-direction:column;gap:0.25rem;min-width:180px;">
                                        <select name="estado" style="padding:0.25rem;">
                                            <option value="Pendiente" <?php echo ($estado === 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                            <option value="En revisión" <?php echo ($estado === 'En revisión') ? 'selected' : ''; ?>>En revisión</option>
                                            <option value="Completada" <?php echo ($estado === 'Completada') ? 'selected' : ''; ?>>Completada</option>
                                        </select>
                                        <textarea name="observaciones" rows="2" placeholder="Observación requerida" required style="width:100%;min-width:180px;"><?php echo htmlspecialchars($solicitud['observaciones'] ?? ''); ?></textarea>
                                    </div>
                                    <button class="btn btn-primary" style="padding:0.25rem 0.6rem;font-size:0.8rem;">Guardar</button>
                                </form>
                            <?php else: ?>
                                <?php if ($canCancel): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes&scope=propias" style="display:flex;flex-direction:column;gap:0.35rem;align-items:flex-start;">
                                        <?php echo csrf_field(); ?>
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
                    <?php if ($scope === 'empleados'): ?>
                        <tr><td colspan="7">No hay solicitudes de empleados registradas.</td></tr>
                    <?php else: ?>
                        <tr><td colspan="6">No hay solicitudes registradas.</td></tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($empresaSection === 'departamentos'): ?>
    <h2>Dependencias</h2>
    <?php $flash = get_flash('dashboard_empresa'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1rem;">
        <h3 id="departamentoFormTitle" style="margin-top:0;">Crear departamento</h3>
        <form id="departamentoForm" method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_departamento">
            <input type="hidden" name="departamento_id" value="0">
            <input type="hidden" name="empresa_id" value="<?php echo (int)($_SESSION['empresa_id'] ?? 0); ?>">
            <div class="grid">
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
                    <div style="max-height:260px;overflow:auto;border:1px solid #ccc;border-radius:6px;padding:0.65rem;">
                        <?php if (!empty($departamento_usuarios)): foreach ($departamento_usuarios as $usuario): ?>
                            <label style="display:flex;align-items:center;gap:0.45rem;padding:0.2rem 0;">
                                <input type="checkbox" name="usuarios[]" value="<?php echo (int)$usuario['id']; ?>">
                                <span><?php echo htmlspecialchars($usuario['nombre_completo'] . (!empty($usuario['correo']) ? ' - ' . $usuario['correo'] : '')); ?></span>
                            </label>
                        <?php endforeach; else: ?>
                            <small style="color:#666;">No hay colaboradores disponibles</small>
                        <?php endif; ?>
                    </div>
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
                <label for="empresaDepartamentosSearch">Buscar</label>
                <input type="text" id="empresaDepartamentosSearch" placeholder="Nombre, responsable o estado">
            </div>
            <div class="form-group" style="margin:0;min-width:220px;flex:1;">
                <label for="empresaDepartamentosEstado">Estado</label>
                <select id="empresaDepartamentosEstado">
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
                    <th>Responsable</th>
                    <th>Estado</th>
                    <th>Colaboradores</th>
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
                        'empresa_id' => (int)($departamento['empresa_id'] ?? ($_SESSION['empresa_id'] ?? 0)),
                        'empresa_nombre' => (string)($departamento['empresa_nombre'] ?? ''),
                        'usuarios_nombres' => (string)($departamento['usuarios_nombres'] ?? ''),
                        'usuarios_ids' => !empty($departamento['usuarios_ids']) ? array_map('intval', explode(',', $departamento['usuarios_ids'])) : []
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                    <tr class="empresa-dept-row" data-dept-name="<?php echo htmlspecialchars(strtolower($departamento['nombre'])); ?>" data-dept-responsable="<?php echo htmlspecialchars(strtolower($departamento['responsable'] ?? '')); ?>" data-dept-estado="<?php echo htmlspecialchars(strtolower($departamento['estado'] ?? 'activo')); ?>">
                        <td><?php echo htmlspecialchars($departamento['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($departamento['responsable'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($departamento['estado'] ?? 'Activo'); ?></td>
                        <td><?php echo (int)($departamento['usuarios_count'] ?? 0); ?></td>
                        <td style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                            <button type="button" class="btn btn-secondary btn-sm empresa-dept-detail-btn" data-target="empresa-dept-detail-<?php echo (int)$departamento['id']; ?>">Detalle</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-action="edit-departamento" data-departamento="<?php echo $payload; ?>">Editar</button>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos" onsubmit="return confirm('¿Eliminar este departamento?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_departamento">
                                <input type="hidden" name="departamento_id" value="<?php echo (int)$departamento['id']; ?>">
                                <button class="btn btn-danger btn-sm">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                    <tr id="empresa-dept-detail-<?php echo (int)$departamento['id']; ?>" class="empresa-dept-detail-row" style="display:none;background:#fafafa;">
                        <td colspan="5">
                            <div class="grid" style="margin:0;">
                                <div class="card" style="margin:0;">
                                    <div class="card-title">Colaboradores</div>
                                    <p style="margin-bottom:0;word-break:break-word;"><?php echo htmlspecialchars($departamento['usuarios_nombres'] ?: 'Sin colaboradores asignados'); ?></p>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5">No hay departamentos registrados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($empresaSection === 'roles'): ?>
    <h2>Gestion de roles</h2>
    <?php $flash = get_flash('dashboard_empresa'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1rem;">
        <h3 style="margin-top:0;">Crear rol</h3>
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=roles">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="save_role">
            <input type="hidden" name="role_id" value="0">
            <div class="form-group">
                <label>Nombre del rol</label>
                <input type="text" name="nombre" required>
            </div>
            <div class="form-group">
                <label>Descripcion</label>
                <input type="text" name="descripcion" placeholder="Describe las responsabilidades del rol">
            </div>
            <div class="form-group">
                <label>Estado</label>
                <select name="estado">
                    <option value="Activo">Activo</option>
                    <option value="Inactivo">Inactivo</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Guardar rol</button>
        </form>
    </div>

    <div class="card" style="margin-bottom:1rem;">
        <h3 style="margin-top:0;">Roles creados</h3>
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripcion</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($roles)): foreach ($roles as $role): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($role['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($role['descripcion'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($role['estado'] ?? 'Activo'); ?></td>
                        <td><?php echo htmlspecialchars($role['fecha_creacion']); ?></td>
                        <td style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                            <a class="btn btn-secondary btn-sm" href="<?php echo BASE_URL; ?>?page=dashboard&section=roles&role=<?php echo urlencode($role['nombre']); ?>">Ver colaboradores</a>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=roles" onsubmit="return confirm('¿Eliminar este rol?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_role">
                                <input type="hidden" name="role_id" value="<?php echo (int)$role['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5">Aun no has creado roles.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($selected_role)): ?>
        <div class="card">
            <h3 style="margin-top:0;">Colaboradores en rol: <?php echo htmlspecialchars($selected_role); ?></h3>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Departamento</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($usuarios_por_rol)): foreach ($usuarios_por_rol as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($item['correo'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($item['departamento'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($item['estado'] ?? 'Activo'); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4">No hay colaboradores asignados a este rol.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

<?php elseif ($empresaSection === 'configuracion'): ?>
    <h2>Configuracion</h2>
    <?php $flash = get_flash('dashboard_empresa'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:700px;">
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion">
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
<?php endif; ?>
