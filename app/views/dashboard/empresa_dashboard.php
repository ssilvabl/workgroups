<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>
<?php $empresaSection = $empresaSection ?? 'inicio'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="color: white;">Empresa</h3>
        <a class="sidebar-item <?php echo ($empresaSection === 'inicio') ? 'active' : ''; ?>" data-empresa-section="inicio" href="<?php echo BASE_URL; ?>?page=dashboard&section=inicio"><span>Inicio</span></a>
        <a class="sidebar-item <?php echo ($empresaSection === 'empleados') ? 'active' : ''; ?>" data-empresa-section="empleados" href="<?php echo BASE_URL; ?>?page=dashboard&section=empleados"><span>Gestion de empleados</span></a>
        <a class="sidebar-item <?php echo ($empresaSection === 'reportes') ? 'active' : ''; ?>" data-empresa-section="reportes" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item <?php echo ($empresaSection === 'solicitudes') ? 'active' : ''; ?>" data-empresa-section="solicitudes" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item <?php echo ($empresaSection === 'configuracion') ? 'active' : ''; ?>" data-empresa-section="configuracion" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuracion</span></a>
    </aside>
    
    <div class="main-content" id="empresaContent">
        <?php require __DIR__ . '/empresa_sections.php'; ?>
    </div>
</div>

<script>
(function(){
    const sidebarLinks = document.querySelectorAll('[data-empresa-section]');
    const content = document.getElementById('empresaContent');
    if (!content || !sidebarLinks.length) return;

    let isLoadingSection = false;

    function setActive(section) {
        sidebarLinks.forEach(function(link){
            const isActive = link.getAttribute('data-empresa-section') === section;
            if (isActive) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
    }

    function bindEmpleadosEditor() {
        const form = content.querySelector('#empresaEmpleadoForm');
        if (!form) return;

        const idInput = form.querySelector('input[name="empleado_id"]');
        const nombreInput = form.querySelector('input[name="nombre"]');
        const departamentoInput = form.querySelector('input[name="departamento"]');
        const rolInput = form.querySelector('input[name="rol"]');
        const requiereCorreoInput = form.querySelector('select[name="requiere_correo"]');
        const correoGroup = form.querySelector('#empleadoCorreoGroup');
        const correoInput = form.querySelector('input[name="correo"]');
        const estadoInput = form.querySelector('select[name="estado"]');
        const title = content.querySelector('#empresaEmpleadoFormTitle');
        const submitBtn = form.querySelector('button[type="submit"]');
        const cancelBtn = content.querySelector('#empresaEmpleadoCancelEdit');

        const updateCorreoVisibility = function() {
            const requiereCorreo = requiereCorreoInput && requiereCorreoInput.value === 'si';
            if (correoGroup) {
                correoGroup.style.display = requiereCorreo ? 'block' : 'none';
            }
            if (correoInput) {
                correoInput.required = requiereCorreo;
                if (!requiereCorreo) {
                    correoInput.value = '';
                }
            }
        };

        const setCreateMode = function() {
            idInput.value = '';
            nombreInput.value = '';
            departamentoInput.value = '';
            rolInput.value = '';
            if (requiereCorreoInput) {
                requiereCorreoInput.value = 'no';
            }
            if (correoInput) {
                correoInput.value = '';
            }
            estadoInput.value = 'Activo';
            if (title) title.textContent = 'Crear empleado';
            if (submitBtn) submitBtn.textContent = 'Guardar empleado';
            if (cancelBtn) cancelBtn.style.display = 'none';
            updateCorreoVisibility();
        };

        content.querySelectorAll('[data-action="edit-empleado"]').forEach(function(btn){
            btn.addEventListener('click', function(){
                const raw = btn.getAttribute('data-empleado');
                if (!raw) return;
                let empleado = null;
                try { empleado = JSON.parse(raw); } catch (e) { return; }
                idInput.value = empleado.id || '';
                nombreInput.value = empleado.nombre || '';
                departamentoInput.value = empleado.departamento || '';
                rolInput.value = empleado.rol || '';
                if (correoInput) {
                    correoInput.value = empleado.correo || '';
                }
                if (requiereCorreoInput) {
                    requiereCorreoInput.value = (empleado.correo && empleado.correo.trim() !== '') ? 'si' : 'no';
                }
                estadoInput.value = empleado.estado || 'Activo';
                if (title) title.textContent = 'Editar empleado';
                if (submitBtn) submitBtn.textContent = 'Actualizar empleado';
                if (cancelBtn) cancelBtn.style.display = 'inline-block';
                updateCorreoVisibility();
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (cancelBtn) {
            cancelBtn.addEventListener('click', function(e){
                e.preventDefault();
                setCreateMode();
            });
        }

        if (requiereCorreoInput) {
            requiereCorreoInput.addEventListener('change', updateCorreoVisibility);
        }

        setCreateMode();
    }

    function loadSection(section, pushUrl) {
        if (isLoadingSection) return;
        isLoadingSection = true;
        content.innerHTML = '<div class="card" style="text-align:center;color:#666;">Cargando sección...</div>';

        fetch('<?php echo BASE_URL; ?>?page=dashboard&ajax=section&section=' + encodeURIComponent(section), {
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(resp){
            if (!resp.ok) throw new Error('No se pudo cargar la sección');
            return resp.text();
        }).then(function(html){
            content.innerHTML = html;
            setActive(section);
            bindEmpleadosEditor();
            if (pushUrl) {
                history.pushState({ section: section }, '', '<?php echo BASE_URL; ?>?page=dashboard&section=' + encodeURIComponent(section));
            }
        }).catch(function(){
            content.innerHTML = '<div class="card" style="color:#c33;">Error al cargar la sección.</div>';
        }).finally(function(){
            isLoadingSection = false;
        });
    }

    sidebarLinks.forEach(function(link){
        link.addEventListener('click', function(e){
            e.preventDefault();
            const section = link.getAttribute('data-empresa-section') || 'inicio';
            loadSection(section, true);
        });
    });

    window.addEventListener('popstate', function(ev){
        const section = (ev.state && ev.state.section) ? ev.state.section : 'inicio';
        loadSection(section, false);
    });

    bindEmpleadosEditor();
})();
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
