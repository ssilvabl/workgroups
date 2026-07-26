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
                            <button type="button" class="btn btn-secondary" data-action="edit-empleado" data-empleado="<?php echo $payload; ?>" style="padding:0.3rem 0.65rem;font-size:0.85rem;">Editar</button>
                            <?php if (!empty($empleado['usuario_id'])): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empleados" style="display:inline;" onsubmit="return confirm('¿Regenerar contraseña de acceso para este empleado?');">
                                    <input type="hidden" name="action" value="reset_password_empleado">
                                    <input type="hidden" name="empleado_id" value="<?php echo (int)$empleado['id']; ?>">
                                    <button class="btn" style="background:#f0ad4e;color:#1f1f1f;padding:0.3rem 0.65rem;font-size:0.85rem;">Regenerar clave</button>
                                </form>
                            <?php else: ?>
                                <span style="color:#888;font-size:0.8rem;margin:0 0.35rem;">Sin acceso</span>
                            <?php endif; ?>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empleados" style="display:inline;" onsubmit="return confirm('¿Eliminar este empleado?');">
                                <input type="hidden" name="action" value="delete_empleado">
                                <input type="hidden" name="empleado_id" value="<?php echo (int)$empleado['id']; ?>">
                                <button class="btn" style="background:#dc3545;color:#fff;padding:0.3rem 0.65rem;font-size:0.85rem;">Eliminar</button>
                            </form>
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
                <input type="text" name="rol" required>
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
                                <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes&scope=empleados" style="display:flex;gap:0.35rem;align-items:center;">
                                    <input type="hidden" name="action" value="update_estado_empleado">
                                    <input type="hidden" name="solicitud_id" value="<?php echo (int)$solicitud['id']; ?>">
                                    <select name="estado" style="padding:0.25rem;">
                                        <option value="Pendiente" <?php echo ($estado === 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                        <option value="En revisión" <?php echo ($estado === 'En revisión') ? 'selected' : ''; ?>>En revisión</option>
                                        <option value="Completada" <?php echo ($estado === 'Completada') ? 'selected' : ''; ?>>Completada</option>
                                    </select>
                                    <button class="btn btn-primary" style="padding:0.25rem 0.6rem;font-size:0.8rem;">Guardar</button>
                                </form>
                            <?php else: ?>
                                <?php if ($canCancel): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes&scope=propias" onsubmit="return confirm('¿Cancelar esta solicitud?');">
                                        <input type="hidden" name="action" value="cancelar">
                                        <input type="hidden" name="solicitud_id" value="<?php echo (int)$solicitud['id']; ?>">
                                        <button class="btn" style="background:#dc3545;color:#fff;padding:0.25rem 0.6rem;font-size:0.8rem;">Cancelar</button>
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

<?php elseif ($empresaSection === 'configuracion'): ?>
    <h2>Configuracion</h2>
    <?php $flash = get_flash('dashboard_empresa'); if (!empty($flash)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:700px;">
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion">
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
