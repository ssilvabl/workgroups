<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<div class="home-fluid-shell">
<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="color: white;">Administrador</h3>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item active" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=empresas"><span>Gestión de Empresas</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos"><span>Dependencias</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>

    <div class="main-content">
        <?php if (isset($usuario) && $usuario): ?>
            <h2>Editar Usuario</h2>
            <form method="POST" action="<?php echo BASE_URL; ?>?page=usuarios&action=editar&id=<?php echo (int)$usuario['id']; ?>">
                <div class="form-group">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($usuario['nombre_completo']); ?>">
                </div>
                <div class="form-group">
                    <label>Correo</label>
                    <input type="email" name="correo" value="<?php echo htmlspecialchars($usuario['correo']); ?>">
                </div>
                <div class="form-group">
                    <label>Rol</label>
                    <select name="rol" id="usuarioRolSelect">
                        <option value="administrador" <?php echo ($usuario['rol']==='administrador')? 'selected' : ''; ?>>Administrador</option>
                        <option value="empresa" <?php echo ($usuario['rol']==='empresa')? 'selected' : ''; ?>>Empresa</option>
                        <option value="colaborador" <?php echo ($usuario['rol']==='colaborador')? 'selected' : ''; ?>>Colaborador</option>
                    </select>
                </div>
                <div class="form-group" id="empresaAsignacionField" style="display: <?php echo ($usuario['rol'] === 'empresa') ? 'block' : 'none'; ?>;">
                    <label>Empresa asignada</label>
                    <select name="empresa_id">
                        <option value="">Selecciona una empresa</option>
                        <?php foreach ($empresas as $empresa): ?>
                            <option value="<?php echo (int)$empresa['id']; ?>" <?php echo ((int)($usuario['empresa_id'] ?? 0) === (int)$empresa['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($empresa['nombre_empresa']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="activo" <?php echo ($usuario['estado']==='activo')? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?php echo ($usuario['estado']!== 'activo')? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Guardar cambios</button>
            </form>
        <?php else: ?>
            <h2>Crear Usuario</h2>
            <form method="POST" action="<?php echo BASE_URL; ?>?page=usuarios&action=crear">
                <div class="form-group">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre_completo">
                </div>
                <div class="form-group">
                    <label>Correo</label>
                    <input type="email" name="correo">
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password">
                </div>
                <div class="form-group">
                    <label>Rol</label>
                    <select name="rol" id="usuarioRolSelect">
                        <option value="empresa">Empresa</option>
                        <option value="colaborador" selected>Colaborador</option>
                    </select>
                </div>
                <div class="form-group" id="empresaAsignacionField" style="display:none;">
                    <label>Empresa asignada</label>
                    <select name="empresa_id">
                        <option value="">Selecciona una empresa</option>
                        <?php foreach ($empresas as $empresa): ?>
                            <option value="<?php echo (int)$empresa['id']; ?>"><?php echo htmlspecialchars($empresa['nombre_empresa']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Crear usuario</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</div>

<script>
    (function(){
        var rolSelect = document.getElementById('usuarioRolSelect');
        var empresaField = document.getElementById('empresaAsignacionField');
        if (!rolSelect || !empresaField) return;

        function toggleEmpresaAsignacion() {
            var isEmpresa = rolSelect.value === 'empresa';
            empresaField.style.display = isEmpresa ? 'block' : 'none';
            var select = empresaField.querySelector('select');
            if (select) {
                select.disabled = !isEmpresa;
                if (!isEmpresa) {
                    select.value = '';
                }
            }
        }

        rolSelect.addEventListener('change', toggleEmpresaAsignacion);
        toggleEmpresaAsignacion();
    })();
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
