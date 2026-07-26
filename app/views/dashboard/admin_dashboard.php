<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>
<?php $adminSection = $adminSection ?? 'panel'; ?>

<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Administrador</h3>
        <a class="sidebar-item <?php echo ($adminSection === 'panel') ? 'active' : ''; ?>" data-admin-section="panel" href="<?php echo BASE_URL; ?>?page=dashboard&section=panel"><span>Panel General</span></a>
        <a class="sidebar-item" href="<?php echo BASE_URL; ?>?page=usuarios"><span>Gestión de Usuarios</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'reportes') ? 'active' : ''; ?>" data-admin-section="reportes" href="<?php echo BASE_URL; ?>?page=dashboard&section=reportes"><span>Reportes</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'solicitudes') ? 'active' : ''; ?>" data-admin-section="solicitudes" href="<?php echo BASE_URL; ?>?page=dashboard&section=solicitudes"><span>Solicitudes</span></a>
        <a class="sidebar-item <?php echo ($adminSection === 'configuracion') ? 'active' : ''; ?>" data-admin-section="configuracion" href="<?php echo BASE_URL; ?>?page=dashboard&section=configuracion"><span>Configuración</span></a>
    </aside>
    
    <div class="main-content" id="adminContent">
        <?php require __DIR__ . '/admin_sections.php'; ?>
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
            const section = link.getAttribute('data-admin-section') || 'panel';
            loadSection(section, true);
        });
    });

    window.addEventListener('popstate', function(ev){
        const section = (ev.state && ev.state.section) ? ev.state.section : 'panel';
        loadSection(section, false);
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
