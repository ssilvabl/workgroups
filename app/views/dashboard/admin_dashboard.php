<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>
<?php $adminSection = $adminSection ?? 'panel'; ?>

<div class="home-fluid-shell">
<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Administrador</h3>
        <a class="sidebar-item <?php echo ($adminSection === 'panel') ? 'active' : ''; ?>" data-admin-section="panel" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'empresas') ? 'active' : ''; ?>" data-admin-section="empresas" href="<?php echo BASE_URL; ?>?page=dashboard&section=empresas"><span>Gestión de Empresas</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'reportes') ? 'active' : ''; ?>" data-admin-section="reportes" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'solicitudes') ? 'active' : ''; ?>" data-admin-section="solicitudes" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'preguntas') ? 'active' : ''; ?>" data-admin-section="preguntas" href="<?php echo BASE_URL; ?>?page=dashboard&section=preguntas"><span>Preguntas/Respuestas</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'departamentos') ? 'active' : ''; ?>" data-admin-section="departamentos" href="<?php echo BASE_URL; ?>?page=dashboard&section=departamentos"><span>Dependencias</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'configuracion') ? 'active' : ''; ?>" data-admin-section="configuracion" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>
    
    <div class="main-content" id="adminContent">
        <?php require __DIR__ . '/admin_sections.php'; ?>
    </div>
</div>
</div>

<script>
(function(){
    const sidebarLinks = document.querySelectorAll('[data-admin-section]');
    const content = document.getElementById('adminContent');
    if (!content || !sidebarLinks.length) return;

    let isLoadingSection = false;

    function setActive(section) {
        sidebarLinks.forEach(function(link){
            const isActive = link.getAttribute('data-admin-section') === section;
            if (isActive) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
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
            bindDepartamentosEditor();
                bindDepartamentoFilters();
            if (pushUrl) {
                history.pushState({ section: section }, '', '<?php echo BASE_URL; ?>?page=dashboard&section=' + encodeURIComponent(section));
            }
        }).catch(function(){
            content.innerHTML = '<div class="card" style="color:#c33;">Error al cargar la sección.</div>';
        }).finally(function(){
            isLoadingSection = false;
        });
    }

    function bindDepartamentosEditor() {
        const form = content.querySelector('#departamentoForm');
        if (!form) return;

        const idInput = form.querySelector('input[name="departamento_id"]');
        const nombreInput = form.querySelector('input[name="nombre"]');
        const responsableInput = form.querySelector('input[name="responsable"]');
        const estadoInput = form.querySelector('select[name="estado"]');
        const empresaSelect = form.querySelector('select[name="empresa_id"]');
        const usuariosChecks = form.querySelectorAll('input[name="usuarios[]"]');
        const title = content.querySelector('#departamentoFormTitle');
        const submitBtn = form.querySelector('button[type="submit"]');
        const cancelBtn = content.querySelector('#departamentoCancelEdit');

        const resetChecks = function(items, values) {
            if (!items || !items.length) return;
            const wanted = Array.isArray(values) ? values.map(String) : [];
            items.forEach(function(item){
                item.checked = wanted.indexOf(String(item.value)) !== -1;
            });
        };

        const setCreateMode = function() {
            idInput.value = '0';
            nombreInput.value = '';
            responsableInput.value = '';
            estadoInput.value = 'Activo';
            if (empresaSelect && empresaSelect.dataset.locked !== '1') {
                empresaSelect.selectedIndex = 0;
            }
            resetChecks(usuariosChecks, []);
            if (title) title.textContent = 'Crear departamento';
            if (submitBtn) submitBtn.textContent = 'Guardar departamento';
            if (cancelBtn) cancelBtn.style.display = 'none';
        };

        content.querySelectorAll('[data-action="edit-departamento"]').forEach(function(btn){
            btn.addEventListener('click', function(){
                const raw = btn.getAttribute('data-departamento');
                if (!raw) return;
                let departamento = null;
                try { departamento = JSON.parse(raw); } catch (e) { return; }
                idInput.value = departamento.id || '0';
                nombreInput.value = departamento.nombre || '';
                responsableInput.value = departamento.responsable || '';
                estadoInput.value = departamento.estado || 'Activo';
                if (empresaSelect) {
                    empresaSelect.value = String(departamento.empresa_id || empresaSelect.value || '');
                    empresaSelect.dataset.locked = '1';
                }
                resetChecks(usuariosChecks, departamento.usuarios_ids || []);
                if (title) title.textContent = 'Editar departamento';
                if (submitBtn) submitBtn.textContent = 'Actualizar departamento';
                if (cancelBtn) cancelBtn.style.display = 'inline-block';
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (cancelBtn) {
            cancelBtn.addEventListener('click', function(e){
                e.preventDefault();
                if (empresaSelect) {
                    delete empresaSelect.dataset.locked;
                }
                setCreateMode();
            });
        }

        setCreateMode();
    }

        function bindDepartamentoFilters() {
            const searchInput = content.querySelector('#adminDepartamentosSearch');
            const estadoSelect = content.querySelector('#adminDepartamentosEstado');

            const applyFilters = function() {
                const term = (searchInput ? searchInput.value.trim().toLowerCase() : '');
                const estado = estadoSelect ? estadoSelect.value : 'all';
                content.querySelectorAll('.admin-dept-row').forEach(function(row){
                    const name = row.getAttribute('data-dept-name') || '';
                    const responsable = row.getAttribute('data-dept-responsable') || '';
                    const empresa = row.getAttribute('data-dept-empresa') || '';
                    const rowState = row.getAttribute('data-dept-estado') || '';
                    const matchesText = !term || name.indexOf(term) !== -1 || responsable.indexOf(term) !== -1 || empresa.indexOf(term) !== -1;
                    const matchesState = estado === 'all' || rowState === estado;
                    row.style.display = (matchesText && matchesState) ? '' : 'none';
                    const detail = row.nextElementSibling;
                    if (detail && detail.classList.contains('admin-dept-detail-row') && row.style.display === 'none') {
                        detail.style.display = 'none';
                    }
                });
            };

            if (searchInput) searchInput.addEventListener('input', applyFilters);
            if (estadoSelect) estadoSelect.addEventListener('change', applyFilters);

            content.querySelectorAll('.admin-dept-detail-btn').forEach(function(btn){
                btn.addEventListener('click', function(){
                    const targetId = btn.getAttribute('data-target');
                    const detail = targetId ? document.getElementById(targetId) : null;
                    if (!detail) return;
                    detail.style.display = (detail.style.display === 'none' || detail.style.display === '') ? 'table-row' : 'none';
                });
            });

            applyFilters();
        }
    sidebarLinks.forEach(function(link){
        link.addEventListener('click', function(e){
            e.preventDefault();
            const section = link.getAttribute('data-admin-section') || 'panel';
            loadSection(section, true);
        });
    });

    window.addEventListener('popstate', function(ev){
        const section = (ev.state && ev.state.section) ? ev.state.section : 'panel';
        loadSection(section, false);
    });

    bindDepartamentosEditor();
    bindDepartamentoFilters();

    document.addEventListener('mouseover', function(event) {
        const item = event.target.closest('.report-legend [data-report-index]');
        if (!item) return;
        const row = item.closest('.report-chart-row');
        if (!row) return;
        row.classList.add('is-interactive');
        row.querySelectorAll('[data-report-index]').forEach(function(entry) {
            entry.classList.toggle('is-active', entry === item);
        });
    });

    document.addEventListener('focusin', function(event) {
        const item = event.target.closest('.report-legend [data-report-index]');
        if (!item) return;
        const row = item.closest('.report-chart-row');
        if (!row) return;
        row.classList.add('is-interactive');
        row.querySelectorAll('[data-report-index]').forEach(function(entry) {
            entry.classList.toggle('is-active', entry === item);
        });
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
