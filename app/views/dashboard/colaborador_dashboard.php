<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>
<?php $colaboradorSection = $colaboradorSection ?? 'perfil'; ?>

<div class="home-fluid-shell">
<div class="dashboard-layout">
    <aside class="sidebar">
        <h3 style="color: white;">Ajustes</h3>
        <a class="sidebar-item <?php echo ($colaboradorSection === 'perfil') ? 'active' : ''; ?>" data-colaborador-section="perfil" href="<?php echo BASE_URL; ?>?page=dashboard&section=perfil"><span>Mi perfil</span></a>
        <a class="sidebar-item <?php echo ($colaboradorSection === 'soporte') ? 'active' : ''; ?>" data-colaborador-section="soporte" href="<?php echo BASE_URL; ?>?page=dashboard&section=soporte"><span>Soporte</span></a>
    </aside>

    <div class="main-content" id="colaboradorContent">
        <?php require __DIR__ . '/colaborador_sections.php'; ?>
    </div>
</div>
</div>

<script>
(function(){
    const sidebarLinks = document.querySelectorAll('[data-colaborador-section]');
    const content = document.getElementById('colaboradorContent');
    if (!content || !sidebarLinks.length) return;

    let isLoadingSection = false;

    function setActive(section) {
        sidebarLinks.forEach(function(link){
            const isActive = link.getAttribute('data-colaborador-section') === section;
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
            const section = link.getAttribute('data-colaborador-section') || 'perfil';
            loadSection(section, true);
        });
    });

    window.addEventListener('popstate', function(ev){
        const section = (ev.state && ev.state.section) ? ev.state.section : 'perfil';
        loadSection(section, false);
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
