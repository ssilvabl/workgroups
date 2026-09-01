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
        <?php $roleTotal = array_sum(array_map(function ($item) { return max(0, (int) $item['total']); }, $tipos ?? [])); $roleDenominator = max(1, $roleTotal); $roleOffset = 0.0; $roleStops = []; foreach (($tipos ?? []) as $roleIndex => $roleItem) { $roleValue = ((int) $roleItem['total'] / $roleDenominator) * 360; $roleStops[] = 'var(--report-color-' . (($roleIndex % 4) + 1) . ') ' . $roleOffset . 'deg ' . ($roleOffset + $roleValue) . 'deg'; $roleOffset += $roleValue; } ?>
        <div class="report-chart-row">
            <div class="report-donut" style="background:conic-gradient(<?php echo implode(', ', $roleStops ?: ['#D5D9DE 0deg 360deg']); ?>);"><span><?php echo array_sum(array_map(function ($item) { return (int) $item['total']; }, $tipos ?? [])); ?></span></div>
            <div class="report-legend"><?php foreach (($tipos ?? []) as $index => $item): ?><div tabindex="0" data-report-index="<?php echo (int) $index; ?>" title="Resaltar <?php echo htmlspecialchars($item['rol']); ?>"><i style="background:var(--report-color-<?php echo ($index % 4) + 1; ?>);"></i><?php echo htmlspecialchars($item['rol']); ?><strong><?php echo (int) $item['total']; ?></strong></div><?php endforeach; ?></div>
        </div>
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
<?php elseif ($adminSection === 'preguntas'): ?>
    <h2>Preguntas/Respuestas</h2>
    <?php if (!empty($_SESSION['mensaje'])): ?><div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div><?php endif; ?>
    <div class="questions-list">
        <?php if (!empty($contactos)): foreach ($contactos as $contacto): ?>
            <?php $contactStatus = $contacto['estado'] ?? 'Pendiente'; $contactStatusClass = strtolower($contactStatus); ?>
            <details class="question-item">
                <summary class="question-summary">
                    <span class="question-summary__main"><strong><?php echo htmlspecialchars($contacto['nombre']); ?></strong><span><?php echo htmlspecialchars($contacto['correo']); ?></span></span>
                    <span class="question-summary__meta"><time><?php echo htmlspecialchars($contacto['fecha_creacion']); ?></time><span class="question-status question-status--<?php echo htmlspecialchars($contactStatusClass); ?>"><?php echo htmlspecialchars($contactStatus); ?></span></span>
                </summary>
                <div class="question-detail">
                    <p class="question-message"><?php echo nl2br(htmlspecialchars($contacto['mensaje'])); ?></p>
                    <?php if (!empty($contacto['observaciones'])): ?><p class="question-observation"><strong>Última observación:</strong> <?php echo nl2br(htmlspecialchars($contacto['observaciones'])); ?></p><?php endif; ?>
                <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=preguntas" class="question-form">
                    <?php echo csrf_field(); ?><input type="hidden" name="contacto_id" value="<?php echo (int) $contacto['id']; ?>">
                    <label>Estado<select name="estado" required><option value="Pendiente" <?php echo $contactStatus === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option><option value="Resuelto" <?php echo $contactStatus === 'Resuelto' ? 'selected' : ''; ?>>Resuelto</option><option value="Cancelado" <?php echo $contactStatus === 'Cancelado' ? 'selected' : ''; ?>>Cancelado</option></select></label>
                    <label>Observación<textarea name="observaciones" rows="2" required placeholder="Escribe una observación para guardar el cambio"><?php echo htmlspecialchars($contacto['observaciones'] ?? ''); ?></textarea></label>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </form>
                </div>
            </details>
        <?php endforeach; else: ?><p>No hay preguntas recibidas.</p><?php endif; ?>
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
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes" style="display:flex;gap:0.4rem;align-items:center;flex-wrap:wrap;">
                                <?php echo csrf_field(); ?>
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
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7">No hay solicitudes registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($adminSection === 'departamentos'): ?>
    <h2>Dependencias</h2>

    <?php if (!empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:1rem;">
        <h3 style="margin-top:0;" id="departamentoFormTitle">Crear departamento</h3>
        <form id="departamentoForm" method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos">
            <?php echo csrf_field(); ?>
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
                        'usuarios_ids' => !empty($departamento['usuarios_ids']) ? array_map('intval', explode(',', $departamento['usuarios_ids'])) : []
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                    <tr class="admin-dept-row" data-dept-name="<?php echo htmlspecialchars(strtolower($departamento['nombre'])); ?>" data-dept-responsable="<?php echo htmlspecialchars(strtolower($departamento['responsable'] ?? '')); ?>" data-dept-empresa="<?php echo htmlspecialchars(strtolower($departamento['empresa_nombre'] ?? '')); ?>" data-dept-estado="<?php echo htmlspecialchars(strtolower($departamento['estado'] ?? 'activo')); ?>">
                        <td><?php echo htmlspecialchars($departamento['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($departamento['empresa_nombre'] ?? 'Empresa'); ?></td>
                        <td><?php echo htmlspecialchars($departamento['responsable'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($departamento['estado'] ?? 'Activo'); ?></td>
                        <td><?php echo (int)($departamento['usuarios_count'] ?? 0); ?></td>
                        <td style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                            <button type="button" class="btn btn-secondary btn-sm admin-dept-detail-btn" data-target="admin-dept-detail-<?php echo (int)$departamento['id']; ?>">Detalle</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-action="edit-departamento" data-departamento="<?php echo $payload; ?>">Editar</button>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos" onsubmit="return confirm('¿Eliminar este departamento?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_departamento">
                                <input type="hidden" name="departamento_id" value="<?php echo (int)$departamento['id']; ?>">
                                <button class="btn btn-danger btn-sm">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                    <tr id="admin-dept-detail-<?php echo (int)$departamento['id']; ?>" class="admin-dept-detail-row" style="display:none;background:#fafafa;">
                        <td colspan="6">
                            <div class="grid" style="margin:0;">
                                <div class="card" style="margin:0;">
                                    <div class="card-title">Colaboradores</div>
                                    <p style="margin-bottom:0;word-break:break-word;"><?php echo htmlspecialchars($departamento['usuarios_nombres'] ?: 'Sin colaboradores asignados'); ?></p>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6">No hay departamentos registrados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($adminSection === 'empresas'): ?>
    <h2>Gestión de Empresas</h2>

    <?php if (!empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom: 1.5rem;">
        <h3 style="margin-top:0;">Crear empresa</h3>
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empresas">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="create_empresa">
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                <div class="form-group">
                    <label>Nombre de la empresa</label>
                    <input type="text" name="nombre_empresa" placeholder="Ej. Cueros Pereira" required>
                </div>
                <div class="form-group">
                    <label>Nombre del responsable</label>
                    <input type="text" name="nombre_completo" placeholder="Ej. Ana Pereira" required>
                </div>
                <div class="form-group">
                    <label>Correo del responsable</label>
                    <input type="email" name="correo" placeholder="admin@empresa.com" required>
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" placeholder="empresa123" value="empresa123">
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Crear empresa</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Empresas registradas</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Empresa</th>
                    <th>Responsable</th>
                    <th>Correo</th>
                    <th>Estado</th>
                    <th>Usuarios asociados</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($empresas)): foreach ($empresas as $empresa): ?>
                    <tr>
                        <td><?php echo (int)($empresa['id'] ?? 0); ?></td>
                        <td><?php echo htmlspecialchars($empresa['nombre_empresa'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($empresa['nombre_completo'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($empresa['correo'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($empresa['estado'] ?? 'activo'); ?></td>
                        <td>
                            <?php if (!empty($empresa['usuarios_relacionados'])): ?>
                                <ul style="margin:0; padding-left:1.1rem;">
                                    <?php foreach ($empresa['usuarios_relacionados'] as $usuarioEmpresa): ?>
                                        <li><?php echo htmlspecialchars($usuarioEmpresa['nombre_completo'] ?? ''); ?> (<?php echo htmlspecialchars($usuarioEmpresa['correo'] ?? ''); ?>)</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span>No hay usuarios asociados</span>
                            <?php endif; ?>
                        </td>
                        <td style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                            <button type="button" class="btn btn-secondary btn-sm" data-empresa-edit="<?php echo (int)($empresa['id'] ?? 0); ?>" data-empresa-nombre="<?php echo htmlspecialchars($empresa['nombre_empresa'] ?? '', ENT_QUOTES); ?>" data-empresa-responsable="<?php echo htmlspecialchars($empresa['nombre_completo'] ?? '', ENT_QUOTES); ?>" data-empresa-correo="<?php echo htmlspecialchars($empresa['correo'] ?? '', ENT_QUOTES); ?>" data-empresa-estado="<?php echo htmlspecialchars($empresa['estado'] ?? 'activo', ENT_QUOTES); ?>">Editar</button>
                            <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empresas" onsubmit="return confirm('¿Eliminar esta empresa y sus usuarios asociados?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_empresa">
                                <input type="hidden" name="empresa_id" value="<?php echo (int)($empresa['id'] ?? 0); ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7">No hay empresas registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card" id="empresaEditCard" style="margin-top:1.5rem; display:none;">
        <h3 style="margin-top:0;">Editar empresa</h3>
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=empresas">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="edit_empresa">
            <input type="hidden" name="empresa_id" id="empresaEditId">
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                <div class="form-group">
                    <label>Nombre de la empresa</label>
                    <input type="text" name="nombre_empresa" id="empresaEditNombre" required>
                </div>
                <div class="form-group">
                    <label>Nombre del responsable</label>
                    <input type="text" name="nombre_completo" id="empresaEditResponsable" required>
                </div>
                <div class="form-group">
                    <label>Correo del responsable</label>
                    <input type="email" name="correo" id="empresaEditCorreo" required>
                </div>
                <div class="form-group">
                    <label>Nueva contraseña</label>
                    <input type="password" name="password" placeholder="Dejar vacío para mantener">
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado" id="empresaEditEstado">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
            </div>
            <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
                <button type="button" class="btn btn-secondary" id="cancelEmpresaEdit">Cancelar</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var editButtons = document.querySelectorAll('[data-empresa-edit]');
            var editCard = document.getElementById('empresaEditCard');
            var editId = document.getElementById('empresaEditId');
            var editNombre = document.getElementById('empresaEditNombre');
            var editResponsable = document.getElementById('empresaEditResponsable');
            var editCorreo = document.getElementById('empresaEditCorreo');
            var editEstado = document.getElementById('empresaEditEstado');
            var cancelButton = document.getElementById('cancelEmpresaEdit');

            editButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    if (!editCard || !editId || !editNombre || !editResponsable || !editCorreo || !editEstado) return;
                    editId.value = button.getAttribute('data-empresa-edit');
                    editNombre.value = button.getAttribute('data-empresa-nombre') || '';
                    editResponsable.value = button.getAttribute('data-empresa-responsable') || '';
                    editCorreo.value = button.getAttribute('data-empresa-correo') || '';
                    editEstado.value = button.getAttribute('data-empresa-estado') || 'activo';
                    editCard.style.display = 'block';
                    editCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });

            if (cancelButton) {
                cancelButton.addEventListener('click', function() {
                    if (editCard) {
                        editCard.style.display = 'none';
                    }
                });
            }
        });
    </script>
<?php elseif ($adminSection === 'configuracion'): ?>
    <h2>Configuracion de la cuenta</h2>

    <?php if (!empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
    <?php endif; ?>

    <div class="card" style="max-width: 600px; margin-bottom: 1.5rem;">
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

    <div class="card" style="max-width: 820px;">
        <h3>Paleta de colores global</h3>
        <p style="margin-bottom:1rem;">Introduce valores hexadecimales para aplicar la paleta en toda la plataforma.</p>
        <form method="POST" action="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion">
            <?php echo csrf_field(); ?>
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                <div class="form-group">
                    <label>Primario</label>
                    <input type="text" name="palette_primary" value="<?php echo htmlspecialchars($active_palette['primary_color'] ?? '#313640'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#313640" required>
                </div>
                <div class="form-group">
                    <label>Secundario</label>
                    <input type="text" name="palette_secondary" value="<?php echo htmlspecialchars($active_palette['secondary_color'] ?? '#5B83A6'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#5B83A6" required>
                </div>
                <div class="form-group">
                    <label>Accent</label>
                    <input type="text" name="palette_accent" value="<?php echo htmlspecialchars($active_palette['accent_color'] ?? '#8697A6'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#8697A6" required>
                </div>
                <div class="form-group">
                    <label>Claro</label>
                    <input type="text" name="palette_light" value="<?php echo htmlspecialchars($active_palette['light_bg'] ?? '#BFBAB8'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#BFBAB8" required>
                </div>
                <div class="form-group">
                    <label>Superficie</label>
                    <input type="text" name="palette_surface" value="<?php echo htmlspecialchars($active_palette['surface_color'] ?? '#F3F2F1'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#F3F2F1" required>
                </div>
                <div class="form-group">
                    <label>Texto</label>
                    <input type="text" name="palette_text" value="<?php echo htmlspecialchars($active_palette['text_color'] ?? '#0D0D0D'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#0D0D0D" required>
                </div>
                <div class="form-group">
                    <label>Fondo</label>
                    <input type="text" name="palette_page_bg" value="<?php echo htmlspecialchars($active_palette['page_bg'] ?? '#FFFFFF'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#FFFFFF" required>
                </div>
                <div class="form-group">
                    <label>Borde</label>
                    <input type="text" name="palette_border" value="<?php echo htmlspecialchars($active_palette['border_color'] ?? '#8697A6'); ?>" pattern="^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$" placeholder="#8697A6" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Guardar paleta</button>
        </form>
    </div>
<?php endif; ?>
