<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<?php if (isset($_SESSION['usuario_id'])): 
    $conn = get_db_connection();
    $departamentosHome = [];
    $empresaIdHome = (int) ($_SESSION['empresa_id'] ?? 0);
    if ($empresaIdHome > 0 && table_is_usable($conn, 'departamentos')) {
        $stmtDepartamentos = $conn->prepare("SELECT d.id, d.nombre, d.responsable, d.estado, d.empresa_id, COALESCE(u.nombre_empresa, 'Empresa') AS empresa_nombre, 
            (SELECT GROUP_CONCAT(CONCAT(u2.nombre_completo, CASE WHEN u2.correo IS NOT NULL AND u2.correo != '' THEN CONCAT(' <', u2.correo, '>') ELSE '' END) ORDER BY u2.nombre_completo SEPARATOR ' | ') FROM usuarios u2 WHERE u2.departamento_id = d.id) AS colaboradores,
            (SELECT GROUP_CONCAT(CONCAT(e.nombre, CASE WHEN e.correo IS NOT NULL AND e.correo != '' THEN CONCAT(' <', e.correo, '>') ELSE '' END) ORDER BY e.nombre SEPARATOR ' | ') FROM empleados e WHERE e.departamento_id = d.id) AS empleados
            FROM departamentos d
            LEFT JOIN usuarios u ON u.id = d.empresa_id
            WHERE d.empresa_id = ?
            ORDER BY d.nombre ASC");
        if ($stmtDepartamentos) {
            $stmtDepartamentos->bind_param('i', $empresaIdHome);
            $stmtDepartamentos->execute();
            $resDepartamentos = $stmtDepartamentos->get_result();
            $departamentosHome = $resDepartamentos ? $resDepartamentos->fetch_all(MYSQLI_ASSOC) : [];
            $stmtDepartamentos->close();
        }
    }
    $departamentosHomeEstado = [];
    foreach ($departamentosHome as $departamentoHome) {
        $estadoKey = strtolower((string) ($departamentoHome['estado'] ?? 'activo'));
        if (!isset($departamentosHomeEstado[$estadoKey])) {
            $departamentosHomeEstado[$estadoKey] = 0;
        }
        $departamentosHomeEstado[$estadoKey]++;
    }

    $homeSectionUnread = [
        'publicaciones' => 0,
        'eventos' => 0,
        'documentos' => 0,
    ];

    $publicacionesMaxId = 0;
    $rowMaxPublicaciones = $conn->query('SELECT COALESCE(MAX(id), 0) AS max_id FROM publicaciones');
    if ($rowMaxPublicaciones) {
        $publicacionesMaxId = (int) ($rowMaxPublicaciones->fetch_assoc()['max_id'] ?? 0);
    }
    $publicacionesLastSeen = get_section_last_seen_id($conn, (int) ($_SESSION['usuario_id'] ?? 0), 'publicaciones', $publicacionesMaxId);
    $rowUnreadPublicaciones = $conn->query('SELECT COUNT(*) AS total FROM publicaciones WHERE id > ' . (int) $publicacionesLastSeen);
    if ($rowUnreadPublicaciones) {
        $homeSectionUnread['publicaciones'] = (int) ($rowUnreadPublicaciones->fetch_assoc()['total'] ?? 0);
    }

    $eventosMaxId = 0;
    if ($empresaIdHome > 0) {
        $stmtEventosMax = $conn->prepare('SELECT COALESCE(MAX(id), 0) AS max_id FROM eventos WHERE empresa_id = ?');
        if ($stmtEventosMax) {
            $stmtEventosMax->bind_param('i', $empresaIdHome);
            $stmtEventosMax->execute();
            $eventosMaxId = (int) ($stmtEventosMax->get_result()->fetch_assoc()['max_id'] ?? 0);
            $stmtEventosMax->close();
        }
    }
    $eventosLastSeen = get_section_last_seen_id($conn, (int) ($_SESSION['usuario_id'] ?? 0), 'eventos', $eventosMaxId);
    if ($empresaIdHome > 0) {
        $stmtEventosUnread = $conn->prepare('SELECT COUNT(*) AS total FROM eventos WHERE empresa_id = ? AND id > ?');
        if ($stmtEventosUnread) {
            $stmtEventosUnread->bind_param('ii', $empresaIdHome, $eventosLastSeen);
            $stmtEventosUnread->execute();
            $homeSectionUnread['eventos'] = (int) ($stmtEventosUnread->get_result()->fetch_assoc()['total'] ?? 0);
            $stmtEventosUnread->close();
        }
    }

    $documentosMaxId = 0;
    if ($empresaIdHome > 0) {
        $stmtDocumentosMax = $conn->prepare('SELECT COALESCE(MAX(id), 0) AS max_id FROM documentos WHERE visibilidad = ? OR (visibilidad = ? AND empresa_id = ?)');
        if ($stmtDocumentosMax) {
            $visWorkgroup = 'workgroup';
            $visEmpresa = 'empresa';
            $stmtDocumentosMax->bind_param('ssi', $visWorkgroup, $visEmpresa, $empresaIdHome);
            $stmtDocumentosMax->execute();
            $documentosMaxId = (int) ($stmtDocumentosMax->get_result()->fetch_assoc()['max_id'] ?? 0);
            $stmtDocumentosMax->close();
        }
    }
    $documentosLastSeen = get_section_last_seen_id($conn, (int) ($_SESSION['usuario_id'] ?? 0), 'documentos', $documentosMaxId);
    if ($empresaIdHome > 0) {
        $stmtDocumentosUnread = $conn->prepare('SELECT COUNT(*) AS total FROM documentos WHERE (visibilidad = ? OR (visibilidad = ? AND empresa_id = ?)) AND id > ?');
        if ($stmtDocumentosUnread) {
            $visWorkgroup = 'workgroup';
            $visEmpresa = 'empresa';
            $stmtDocumentosUnread->bind_param('ssii', $visWorkgroup, $visEmpresa, $empresaIdHome, $documentosLastSeen);
            $stmtDocumentosUnread->execute();
            $homeSectionUnread['documentos'] = (int) ($stmtDocumentosUnread->get_result()->fetch_assoc()['total'] ?? 0);
            $stmtDocumentosUnread->close();
        }
    }
?>

<div class="home-fluid-shell">
<div id="homeToastContainer" class="toast-container" aria-live="polite" aria-atomic="true"></div>
<div class="dashboard-layout home-dashboard-layout">
    <aside class="sidebar">
        <h3 style="padding: 1rem 1.5rem; color: white;">Menú</h3>
        <a class="sidebar-item active" href="javascript:;" id="sidebarPublicaciones"><span>Publicaciones</span><span id="sidebarPublicacionesBadge" class="sidebar-count-badge" style="display:<?php echo !empty($homeSectionUnread['publicaciones']) ? 'inline-flex' : 'none'; ?>;"><?php echo !empty($homeSectionUnread['publicaciones']) ? (int) $homeSectionUnread['publicaciones'] : ''; ?></span></a>
        <a class="sidebar-item" href="javascript:;" id="sidebarMensajes"><span>Mensajes</span><span id="sidebarMessagesBadge" class="sidebar-count-badge" style="display:none;"></span></a>
        <a class="sidebar-item" href="javascript:;" id="sidebarEventos"><span>Eventos</span><span id="sidebarEventosBadge" class="sidebar-count-badge" style="display:<?php echo !empty($homeSectionUnread['eventos']) ? 'inline-flex' : 'none'; ?>;"><?php echo !empty($homeSectionUnread['eventos']) ? (int) $homeSectionUnread['eventos'] : ''; ?></span></a>
        <a class="sidebar-item" href="javascript:;" id="sidebarDocumentos"><span>Documentos</span><span id="sidebarDocumentosBadge" class="sidebar-count-badge" style="display:<?php echo !empty($homeSectionUnread['documentos']) ? 'inline-flex' : 'none'; ?>;"><?php echo !empty($homeSectionUnread['documentos']) ? (int) $homeSectionUnread['documentos'] : ''; ?></span></a>
        <a class="sidebar-item" href="javascript:;" id="sidebarDepartamentos"><span>Dependencias</span></a>
    </aside>

    <div class="main-content">
        <!-- Sección de Publicaciones -->
        <div id="publicacionesSection" style="display:block;">
            <div class="card">
                <form id="homePublicarForm">
                    <div class="form-group">
                        <input type="text" id="home_titulo" name="titulo" placeholder="Título" required>
                    </div>
                    <div class="form-group">
                        <textarea id="home_contenido" name="contenido" placeholder="¿Qué quieres compartir hoy?" required></textarea>
                    </div>
                    <input type="hidden" id="home_categoria" name="categoria" value="General">
                    <button type="submit" class="btn btn-primary">Publicar</button>
                </form>
            </div>

            <div style="margin-bottom:1rem;display:flex;gap:0.5rem;flex-wrap:wrap;">
                <button id="filterTodas" class="btn btn-primary">Todas</button>
                <button id="filterPropias" class="btn">Propias</button>
            </div>

            <div id="homePublicacionesList">
                <div id="homePublicacionesEmpty" class="card" style="display:none;">No hay publicaciones para mostrar.</div>
                <div id="homePublicacionesLoading" style="text-align:center;color:#6c778b;padding:0.8rem;display:none;">Cargando publicaciones...</div>
                <div id="homePublicacionesSentinel" style="height:1px;"></div>
            </div>
        </div>

        <!-- Sección de Mensajes -->
        <div id="mensajesSection" style="display:none;">
            <div style="text-align:center;color:#999;padding:2rem;">Cargando mensajes...</div>
        </div>

        <!-- Sección de Eventos -->
        <div id="eventosSection" style="display:none;">
            <div class="card">
                <form id="homeEventoForm">
                    <div class="form-group">
                        <input type="text" id="home_evento_nombre" name="nombre" placeholder="Nombre del evento" required>
                    </div>
                    <div class="form-group">
                        <textarea id="home_evento_descripcion" name="descripcion" placeholder="Descripción del evento" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="home_evento_fecha">Fecha</label>
                        <input type="datetime-local" id="home_evento_fecha" name="fecha" required>
                    </div>
                    <div class="form-group">
                        <input type="text" id="home_evento_ubicacion" name="ubicacion" placeholder="Ubicación (opcional)">
                    </div>
                    <button type="submit" class="btn btn-primary">Crear Evento</button>
                </form>
            </div>

            <div id="homeEventosList">
                <div class="card">Cargando eventos...</div>
            </div>
        </div>

        <!-- Seccion de Documentos -->
        <div id="documentosSection" style="display:none;">
            <!-- En colaborador se oculta el formulario: solo lectura -->
            <?php if (($_SESSION['usuario_rol'] ?? '') !== 'colaborador'): ?>
                <div class="card">
                    <form id="homeDocumentoForm">
                        <div class="form-group">
                            <input type="text" id="home_doc_nombre" name="nombre" placeholder="Nombre del documento" required>
                        </div>
                        <div class="form-group">
                            <input type="text" id="home_doc_area" name="area" placeholder="Area" required>
                        </div>
                        <div class="form-group">
                            <input type="date" id="home_doc_fecha" name="fecha" required>
                        </div>
                        <div class="form-group">
                            <label for="home_doc_visibilidad">Visibilidad</label>
                            <select id="home_doc_visibilidad" name="visibilidad" style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;">
                                <option value="empresa">Empresa: <?php echo htmlspecialchars($_SESSION['nombre_empresa'] ?? 'Empresa'); ?></option>
                                <option value="workgroup">Workgroups (todas las empresas)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Contenido enriquecido</label>
                            <div id="homeDocToolbar" style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.5rem;">
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="bold"><strong>B</strong></button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="italic"><em>I</em></button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="underline"><u>U</u></button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="insertUnorderedList">Lista</button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="insertOrderedList">Numerada</button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="formatBlock" data-value="h2">Titulo</button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="formatBlock" data-value="p">Parrafo</button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="justifyLeft">Izq</button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="justifyCenter">Centro</button>
                                <button type="button" class="btn doc-toolbar-btn" data-cmd="justifyRight">Der</button>
                                <select class="doc-font-size" style="padding:0.25rem;border:1px solid #ccc;border-radius:4px;">
                                    <option value="3">Tamano</option>
                                    <option value="1">10px</option>
                                    <option value="2">13px</option>
                                    <option value="3">16px</option>
                                    <option value="4">18px</option>
                                    <option value="5">24px</option>
                                </select>
                                <input type="color" class="doc-color" value="#1f4e79" title="Color de texto" style="width:34px;height:34px;border:1px solid #ccc;border-radius:4px;padding:0;">
                                <button type="button" class="btn doc-link-btn">Enlace</button>
                                <button type="button" class="btn doc-unlink-btn">Quitar enlace</button>
                            </div>
                            <div id="home_doc_editor" contenteditable="true" style="min-height:180px;border:1px solid #ccc;border-radius:6px;padding:0.75rem;background:#fff;"></div>
                            <textarea id="home_doc_contenido_html" name="contenido_html" style="display:none;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Crear Documento</button>
                    </form>
                </div>
            <?php endif; ?>

            <div style="margin-bottom:1rem;display:flex;gap:0.5rem;">
                <button id="docFilterEmpresa" class="btn btn-primary">Empresa: <?php echo htmlspecialchars($_SESSION['nombre_empresa'] ?? 'Empresa'); ?></button>
                <button id="docFilterWorkgroup" class="btn">Workgroups</button>
            </div>

            <div id="homeDocumentosList">
                <div class="card">Cargando documentos...</div>
            </div>
        </div>

        <!-- Sección de Departamentos -->
        <div id="departamentosSection" style="display:none;">
            <div class="card">
                <h2 style="margin-top:0;">Dependencias</h2>
                <p style="margin-bottom:0;">Consulta los equipos, colaboradores y empleados asociados a cada departamento.</p>
            </div>

            <div class="grid" style="margin-top:1rem;">
                <div class="card">
                    <div class="card-title">Total departamentos</div>
                    <h3 style="margin:0;"> <?php echo count($departamentosHome); ?></h3>
                </div>
                <div class="card">
                    <div class="card-title">Activos</div>
                    <h3 style="margin:0;"> <?php echo (int) ($departamentosHomeEstado['activo'] ?? 0); ?></h3>
                </div>
                <div class="card">
                    <div class="card-title">Inactivos</div>
                    <h3 style="margin:0;"> <?php echo (int) ($departamentosHomeEstado['inactivo'] ?? 0); ?></h3>
                </div>
            </div>

            <div class="card" style="margin-top:1rem;">
                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center;">
                    <div class="form-group" style="margin:0;min-width:220px;flex:1;">
                        <label for="homeDepartamentosSearch">Buscar departamento</label>
                        <input type="text" id="homeDepartamentosSearch" placeholder="Escribe un nombre, responsable o empresa">
                    </div>
                    <div class="form-group" style="margin:0;min-width:220px;flex:1;">
                        <label for="homeDepartamentosFilter">Filtrar estado</label>
                        <select id="homeDepartamentosFilter">
                            <option value="all">Todos</option>
                            <option value="activo">Activos</option>
                            <option value="inactivo">Inactivos</option>
                        </select>
                    </div>
                </div>
            </div>

            <?php if (!empty($departamentosHome)): foreach ($departamentosHome as $departamentoHome): ?>
                <div class="card home-departamento-card" data-departamento-name="<?php echo htmlspecialchars(strtolower($departamentoHome['nombre'] ?? '')); ?>" data-departamento-responsable="<?php echo htmlspecialchars(strtolower($departamentoHome['responsable'] ?? '')); ?>" data-departamento-empresa="<?php echo htmlspecialchars(strtolower($departamentoHome['empresa_nombre'] ?? '')); ?>" data-departamento-estado="<?php echo htmlspecialchars(strtolower($departamentoHome['estado'] ?? 'activo')); ?>" style="margin-top:1rem;">
                    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:flex-start;">
                        <div>
                            <h3 style="margin:0 0 0.35rem 0;"><?php echo htmlspecialchars($departamentoHome['nombre'] ?? 'Departamento'); ?></h3>
                            <div style="color:#666;">Empresa: <?php echo htmlspecialchars($departamentoHome['empresa_nombre'] ?? 'Empresa'); ?></div>
                            <div style="color:#666;">Responsable: <?php echo htmlspecialchars($departamentoHome['responsable'] ?? '-'); ?></div>
                            <div style="color:#666;">Estado: <?php echo htmlspecialchars($departamentoHome['estado'] ?? 'Activo'); ?></div>
                        </div>
                        <button type="button" class="btn btn-secondary homeDeptToggle" style="align-self:flex-start;">Ver detalle</button>
                    </div>
                    <div class="homeDeptDetail" style="display:none;margin-top:1rem;">
                        <div class="grid">
                            <div class="card" style="margin:0;">
                                <div class="card-title">Colaboradores</div>
                                <p style="margin-bottom:0;word-break:break-word;"><?php echo htmlspecialchars($departamentoHome['colaboradores'] ?: 'Sin colaboradores asignados'); ?></p>
                            </div>
                            <div class="card" style="margin:0;">
                                <div class="card-title">Empleados</div>
                                <p style="margin-bottom:0;word-break:break-word;"><?php echo htmlspecialchars($departamentoHome['empleados'] ?: 'Sin empleados asignados'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="card" style="margin-top:1rem;">No hay departamentos registrados para esta empresa.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>

<!-- Modal para editar publicación -->
<div id="editModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;justify-content:center;align-items:center;">
    <div class="card" style="max-width:600px;width:90%;max-height:80vh;overflow-y:auto;">
        <h3>Editar Publicación</h3>
        <form id="editForm">
            <input type="hidden" id="editPubId" name="pub_id">
            <div class="form-group">
                <label for="editTitulo">Título</label>
                <input type="text" id="editTitulo" name="titulo" required>
            </div>
            <div class="form-group">
                <label for="editCategoria">Categoría</label>
                <input type="text" id="editCategoria" name="categoria" value="General">
            </div>
            <div class="form-group">
                <label for="editContenido">Contenido</label>
                <textarea id="editContenido" name="contenido" rows="6" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Guardar</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('editModal').style.display='none';">Cancelar</button>
        </form>
    </div>
</div>

<?php else: ?>

<div class="hero">
    <h1>Centraliza toda la comunicación de tu empresa</h1>
    <p>WorkGroups es una plataforma colaborativa diseñada para empresas e instituciones que desean gestionar información, noticias, eventos y comunicación interna desde un único lugar.</p>
    <a href="<?php echo BASE_URL; ?>?page=login" class="btn btn-primary">Iniciar sesión</a>
</div>

<div class="grid">
    <div class="card">
        <div class="card-title">Gestión de Empleados</div>
        <p>Administra tu equipo de trabajo de manera centralizada con roles y permisos personalizados.</p>
    </div>
    <div class="card">
        <div class="card-title">Eventos Empresariales</div>
        <p>Organiza y comunica eventos internos con tus colaboradores en tiempo real.</p>
    </div>
    <div class="card">
        <div class="card-title">Gestión Documental</div>
        <p>Almacena y organiza documentos importantes por áreas y departamentos.</p>
    </div>
</div>

<div class="grid">
    <div class="card">
        <div class="card-title">Mensajería Interna</div>
        <p>Comunicación directa y por canales con tu equipo en tiempo real.</p>
    </div>
    <div class="card">
        <div class="card-title">Dashboard Personalizado</div>
        <p>Visualización rápida de noticias, colaboradores activos y eventos próximos.</p>
    </div>
    <div class="card">
        <div class="card-title">Seguridad Empresarial</div>
        <p>Gestión de permisos y roles para proteger la información sensible.</p>
    </div>
</div>

<?php endif; ?>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>

<script>
(function(){
    const form = document.getElementById('homePublicarForm');
    const list = document.getElementById('homePublicacionesList');
    const filterPropias = document.getElementById('filterPropias');
    const filterTodas = document.getElementById('filterTodas');
    const currentUserId = <?php echo (int)($_SESSION['usuario_id'] ?? 0); ?>;
    const currentUser = '<?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Tú'); ?>';
    const currentUserRole = '<?php echo htmlspecialchars($_SESSION['usuario_rol'] ?? 'colaborador'); ?>';
    const currentCompanyName = <?php echo json_encode($_SESSION['nombre_empresa'] ?? 'Empresa'); ?>;
    const csrfToken = <?php echo json_encode(csrf_token()); ?>;
    const sidebarButtons = {
        publicaciones: document.getElementById('sidebarPublicaciones'),
        mensajes: document.getElementById('sidebarMensajes'),
        eventos: document.getElementById('sidebarEventos'),
        documentos: document.getElementById('sidebarDocumentos'),
        departamentos: document.getElementById('sidebarDepartamentos')
    };
    const sectionDivs = {
        publicaciones: document.getElementById('publicacionesSection'),
        mensajes: document.getElementById('mensajesSection'),
        eventos: document.getElementById('eventosSection'),
        documentos: document.getElementById('documentosSection'),
        departamentos: document.getElementById('departamentosSection')
    };
    if (!form || !list || !filterPropias || !filterTodas || !sidebarButtons.publicaciones) {
        return;
    }

    const sidebarBadgeIds = {
        publicaciones: 'sidebarPublicacionesBadge',
        mensajes: 'sidebarMessagesBadge',
        eventos: 'sidebarEventosBadge',
        documentos: 'sidebarDocumentosBadge'
    };
    let filterMode = 'todas';
    let docFilterMode = 'empresa';
    let documentosCache = [];
    let currentSection = 'publicaciones';
    let publicacionesOffset = 0;
    let publicacionesHasMore = true;
    let publicacionesLoading = false;
    let publicacionesObserver = null;
    let publicacionesScrollReady = false;
    let publicacionesRefreshTimer = null;
    let activeChat = { type: '', id: '', key: '', name: '' };
    let previousUnreadSnapshot = { general: 0, group: {}, private: {} };
    let currentNotificationState = { group: {}, private: {} };
    let messagesCounterPrimed = false;
    let notificationMonitorInterval = null;

    window.addEventListener('scroll', function(){
        if (window.scrollY > 80) {
            publicacionesScrollReady = true;
        }
    }, { passive: true });

    const departamentosSearch = document.getElementById('homeDepartamentosSearch');
    const departamentosFilter = document.getElementById('homeDepartamentosFilter');

    // Sidebar navigation
    sidebarButtons.publicaciones.addEventListener('click', function(e){
        e.preventDefault();
        switchSection('publicaciones');
    });
    sidebarButtons.mensajes.addEventListener('click', function(e){
        e.preventDefault();
        switchSection('mensajes');
    });
    sidebarButtons.eventos.addEventListener('click', function(e){
        e.preventDefault();
        switchSection('eventos');
    });
    sidebarButtons.documentos.addEventListener('click', function(e){
        e.preventDefault();
        switchSection('documentos');
    });
    sidebarButtons.departamentos.addEventListener('click', function(e){
        e.preventDefault();
        switchSection('departamentos');
    });

    function applyHomeDepartamentosFilter() {
        const term = (departamentosSearch ? departamentosSearch.value.trim().toLowerCase() : '');
        const state = departamentosFilter ? departamentosFilter.value : 'all';
        document.querySelectorAll('.home-departamento-card').forEach(function(card){
            const name = card.getAttribute('data-departamento-name') || '';
            const responsable = card.getAttribute('data-departamento-responsable') || '';
            const empresa = card.getAttribute('data-departamento-empresa') || '';
            const estado = card.getAttribute('data-departamento-estado') || '';
            const matchesText = !term || name.indexOf(term) !== -1 || responsable.indexOf(term) !== -1 || empresa.indexOf(term) !== -1;
            const matchesState = state === 'all' || estado === state;
            card.style.display = (matchesText && matchesState) ? '' : 'none';
        });
    }

    if (departamentosSearch) {
        departamentosSearch.addEventListener('input', applyHomeDepartamentosFilter);
    }
    if (departamentosFilter) {
        departamentosFilter.addEventListener('change', applyHomeDepartamentosFilter);
    }

    document.addEventListener('click', function(e){
        const toggle = e.target.closest('.homeDeptToggle');
        if (!toggle) return;
        const card = toggle.closest('.home-departamento-card');
        if (!card) return;
        const detail = card.querySelector('.homeDeptDetail');
        if (!detail) return;
        const isHidden = detail.style.display === 'none' || detail.style.display === '';
        detail.style.display = isHidden ? 'block' : 'none';
        toggle.textContent = isHidden ? 'Ocultar detalle' : 'Ver detalle';
    });

    function switchSection(section) {
        Object.keys(sectionDivs).forEach(function(key){
            if (sectionDivs[key]) {
                sectionDivs[key].style.display = (key === section) ? 'block' : 'none';
            }
        });
        Object.keys(sidebarButtons).forEach(function(key){
            sidebarButtons[key].classList.remove('active');
        });
        sidebarButtons[section].classList.add('active');
        currentSection = section;

        if (section === 'mensajes') {
            stopPublicacionesInfiniteScroll();
            loadMessages();
        } else if (section === 'eventos') {
            stopPublicacionesInfiniteScroll();
            loadEventos();
        } else if (section === 'documentos') {
            stopPublicacionesInfiniteScroll();
            loadDocumentos();
        } else if (section === 'departamentos') {
            stopPublicacionesInfiniteScroll();
            stopPolling();
            refreshMessagesCounters();
            applyHomeDepartamentosFilter();
        } else if (section === 'publicaciones') {
            stopPolling();
            stopPublicacionesAutoRefresh();
            startPublicacionesInfiniteScroll();
            startPublicacionesAutoRefresh();
        } else {
            stopPublicacionesInfiniteScroll();
            stopPublicacionesAutoRefresh();
            stopPolling();
        }
    }

    function renderPublicationCard(p) {
        const createdBy = p && p.creado_por_nombre ? p.creado_por_nombre : 'Anonimo';
        const createdAt = p && p.fecha_creacion ? p.fecha_creacion : '';
        const creatorId = parseInt((p && p.creado_por_id) || 0, 10);
        const pubId = parseInt((p && p.id) || 0, 10);
        const isOwner = creatorId === currentUserId;
        const safeTitle = escapeHtml((p && p.titulo) || 'Sin titulo');
        const safeContent = nl2br(escapeHtml((p && p.contenido) || ''));

        return '<div class="card pub-item" data-creator-id="' + creatorId + '" data-pub-id="' + pubId + '">' +
            '<div style="font-weight:600; margin-bottom:6px">' + safeTitle + '</div>' +
            '<div style="font-size:0.85rem;color:#555;margin-bottom:8px;"><strong>Por:</strong> ' + escapeHtml(createdBy) + '</div>' +
            '<div style="color:#444; margin-bottom:8px">' + safeContent + '</div>' +
            '<div style="font-size:0.85rem;color:#666;margin-bottom:8px;">Publicado: ' + escapeHtml(createdAt) + '</div>' +
            '<div class="crud-actions" style="display:' + (isOwner ? 'flex' : 'none') + ';">' +
            '<a href="javascript:;" class="btn btn-secondary btn-sm editBtn" data-pub-id="' + pubId + '">Editar</a>' +
            '<a href="javascript:;" class="btn btn-danger btn-sm deleteBtn" data-pub-id="' + pubId + '">Eliminar</a>' +
            '</div>' +
            '</div>';
    }

    function setPublicacionesLoading(isLoading) {
        const loading = document.getElementById('homePublicacionesLoading');
        if (loading) {
            loading.style.display = isLoading ? 'block' : 'none';
        }
    }

    function updatePublicacionesEmptyState() {
        const empty = document.getElementById('homePublicacionesEmpty');
        if (!empty) return;
        const itemsCount = list.querySelectorAll('.pub-item').length;
        empty.style.display = itemsCount === 0 && !publicacionesLoading ? '' : 'none';
    }

    function fetchPublicacionesChunk(resetList) {
        if (publicacionesLoading) return;
        if (!publicacionesHasMore && !resetList) return;

        publicacionesLoading = true;
        setPublicacionesLoading(true);

        if (resetList) {
            publicacionesOffset = 0;
            publicacionesHasMore = true;
            list.querySelectorAll('.pub-item').forEach(function(node){ node.remove(); });
        }

        const query = '?page=publicaciones&action=list&limit=5&offset=' + publicacionesOffset + '&scope=' + encodeURIComponent(filterMode);
        fetch('<?php echo BASE_URL; ?>' + query, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store'
        }).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (!data || !data.success) {
                throw new Error('No se pudieron cargar publicaciones.');
            }

            const rows = Array.isArray(data.publicaciones) ? data.publicaciones : [];
            if (rows.length > 0) {
                const html = rows.map(renderPublicationCard).join('');
                const sentinel = document.getElementById('homePublicacionesSentinel');
                sentinel.insertAdjacentHTML('beforebegin', html);
            }

            publicacionesOffset = parseInt(data.offset || publicacionesOffset, 10);
            publicacionesHasMore = !!data.has_more;
            window.__homePublicacionesTotalCount = parseInt(data.total_count || 0, 10);
            if (resetList) {
                markSectionAsSeen('publicaciones');
            }
            updatePublicacionesEmptyState();
        }).catch(function(err){
            console.error(err);
        }).finally(function(){
            publicacionesLoading = false;
            setPublicacionesLoading(false);
            updatePublicacionesEmptyState();
        });
    }

    function startPublicacionesInfiniteScroll() {
        const sentinel = document.getElementById('homePublicacionesSentinel');
        if (!sentinel) return;

        if (publicacionesObserver) {
            publicacionesObserver.disconnect();
        }

        publicacionesObserver = new IntersectionObserver(function(entries){
            entries.forEach(function(entry){
                if (entry.isIntersecting && currentSection === 'publicaciones') {
                    if (publicacionesOffset === 0 || publicacionesScrollReady) {
                        fetchPublicacionesChunk(false);
                    }
                }
            });
        }, { root: null, rootMargin: '180px 0px', threshold: 0.01 });

        publicacionesObserver.observe(sentinel);
        publicacionesScrollReady = true;
        fetchPublicacionesChunk(true);
    }

    function stopPublicacionesInfiniteScroll() {
        if (publicacionesObserver) {
            publicacionesObserver.disconnect();
            publicacionesObserver = null;
        }
    }

    function startPublicacionesAutoRefresh() {
        if (publicacionesRefreshTimer) {
            return;
        }
        publicacionesRefreshTimer = setInterval(function() {
            if (document.hidden) {
                return;
            }
            if (currentSection === 'publicaciones' && !publicacionesLoading) {
                fetchPublicacionesChunk(false);
            }
        }, 5000);
    }

    function stopPublicacionesAutoRefresh() {
        if (publicacionesRefreshTimer) {
            clearInterval(publicacionesRefreshTimer);
            publicacionesRefreshTimer = null;
        }
    }

    function updateMessagesBadge(count) {
        const badge = document.getElementById('sidebarMessagesBadge');
        if (!badge) return;
        const total = Math.max(0, parseInt(count || 0, 10));
        if (total > 0) {
            badge.textContent = total > 99 ? '99+' : String(total);
            badge.style.display = 'inline-flex';
        } else {
            badge.textContent = '';
            badge.style.display = 'none';
        }
    }

    function updateSectionBadge(section, count) {
        const badge = document.getElementById(sidebarBadgeIds[section]);
        if (!badge) return;
        const total = Math.max(0, parseInt(count || 0, 10));
        if (total > 0) {
            badge.textContent = total > 99 ? '99+' : String(total);
            badge.style.display = 'inline-flex';
        } else {
            badge.textContent = '';
            badge.style.display = 'none';
        }
    }

    function shortPreview(text) {
        const clean = String(text || '').replace(/\s+/g, ' ').trim();
        if (!clean) {
            return '';
        }
        return clean.length > 86 ? clean.slice(0, 86).trim() + '...' : clean;
    }

    function getToastContainer() {
        let container = document.getElementById('homeToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'homeToastContainer';
            container.className = 'toast-container';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-atomic', 'true');
            document.body.appendChild(container);
        }
        return container;
    }

    function showToast(title, message) {
        const container = getToastContainer();
        const toast = document.createElement('div');
        toast.className = 'app-toast';
        toast.innerHTML = '<div class="app-toast__icon">✦</div>' +
            '<div class="app-toast__body"><strong>' + escapeHtml(title || 'Notificación') + '</strong><p>' + escapeHtml(message || '') + '</p></div>' +
            '<button type="button" class="app-toast__close" aria-label="Cerrar">×</button>';
        const closeToast = function() {
            toast.classList.add('is-hiding');
            setTimeout(function(){
                toast.remove();
            }, 220);
        };
        toast.querySelector('.app-toast__close').addEventListener('click', closeToast);
        container.appendChild(toast);
        requestAnimationFrame(function(){
            toast.classList.add('is-visible');
        });
        setTimeout(closeToast, 5000);
    }

    function updateNotificationToggleUI(button, enabled) {
        if (!button) return;
        button.dataset.enabled = enabled ? '1' : '0';
        button.classList.toggle('is-enabled', !!enabled);
        button.classList.toggle('is-disabled', !enabled);
        button.textContent = enabled ? '🔔' : '🔕';
        button.title = enabled ? 'Notificaciones activas' : 'Activar notificaciones';
        button.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    }

    function buildChatToastTitle(chatType, item) {
        if (chatType === 'group') {
            return 'Grupo: ' + (item.nombre || 'Grupo');
        }
        if (chatType === 'private') {
            return 'Chat: ' + (item.nombre || 'Privado');
        }
        return 'Mensajes';
    }

    function isActiveChat(chatType, identifier) {
        if (activeChat.type !== chatType) return false;
        if (chatType === 'group') {
            return String(activeChat.id) === String(identifier);
        }
        if (chatType === 'private') {
            return String(activeChat.key) === String(identifier);
        }
        return false;
    }

    function updateChatUnreadBadge(chatType, identifier, count) {
        const key = chatType + '-' + String(identifier);
        const badge = document.querySelector('[data-chat-badge="' + key.replace(/"/g, '\\"') + '"]');
        if (!badge) return;
        const total = Math.max(0, parseInt(count || 0, 10));
        if (total > 0) {
            badge.textContent = total > 99 ? '99+' : String(total);
            badge.style.display = 'inline-flex';
        } else {
            badge.textContent = '';
            badge.style.display = 'none';
        }
    }

    function refreshMessagesCounters() {
        fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=messages&_ts=' + Date.now(), { cache: 'no-store' }).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (!data || !data.success) return;
            updateMessagesBadge(data.unread_total || 0);
            updateSectionBadge('mensajes', data.unread_total || 0);

            const currentGroupSnapshot = {};
            const shouldNotify = messagesCounterPrimed;
            (data.grupos || []).forEach(function(grupo){
                updateChatUnreadBadge('group', grupo.id, grupo.unread_count || 0);
                currentGroupSnapshot[String(grupo.id)] = parseInt(grupo.unread_count || 0, 10);
                currentNotificationState.group[String(grupo.id)] = !!grupo.notification_enabled;
                const previous = parseInt(previousUnreadSnapshot.group[String(grupo.id)] || 0, 10);
                const current = parseInt(grupo.unread_count || 0, 10);
                if (shouldNotify && current > previous && !isActiveChat('group', grupo.id) && grupo.notification_enabled) {
                    const lastMessage = grupo.last_message || {};
                    const preview = shortPreview(lastMessage.preview || 'Nuevo mensaje en el grupo');
                    showToast(buildChatToastTitle('group', grupo), preview || 'Nuevo mensaje en el grupo');
                }
            });

            const currentPrivateSnapshot = {};
            (data.privados || []).forEach(function(privado){
                updateChatUnreadBadge('private', privado.chat_key, privado.unread_count || 0);
                currentPrivateSnapshot[String(privado.chat_key)] = parseInt(privado.unread_count || 0, 10);
                currentNotificationState.private[String(privado.chat_key)] = !!privado.notification_enabled;
                const previous = parseInt(previousUnreadSnapshot.private[String(privado.chat_key)] || 0, 10);
                const current = parseInt(privado.unread_count || 0, 10);
                if (shouldNotify && current > previous && !isActiveChat('private', privado.chat_key) && privado.notification_enabled) {
                    const lastMessage = privado.last_message || {};
                    const preview = shortPreview(lastMessage.preview || 'Nuevo mensaje privado');
                    showToast(buildChatToastTitle('private', privado), preview || 'Nuevo mensaje privado');
                }
            });

            previousUnreadSnapshot.general = parseInt(data.general_unread || 0, 10);
            previousUnreadSnapshot.group = currentGroupSnapshot;
            previousUnreadSnapshot.private = currentPrivateSnapshot;
            messagesCounterPrimed = true;
        }).catch(function(err){
            console.error(err);
        });
    }

    function startNotificationMonitor() {
        stopNotificationMonitor();
        notificationMonitorInterval = setInterval(function(){
            refreshMessagesCounters();
        }, 4000);
    }

    function stopNotificationMonitor() {
        if (notificationMonitorInterval) {
            clearInterval(notificationMonitorInterval);
            notificationMonitorInterval = null;
        }
    }

    refreshMessagesCounters();
    startNotificationMonitor();
    startPublicacionesInfiniteScroll();
    startPublicacionesAutoRefresh();
    fetchPublicacionesChunk(true);
    setInterval(function(){
        if (!document.hidden) {
            refreshMessagesCounters();
            if (currentSection === 'publicaciones' && !publicacionesLoading) {
                fetchPublicacionesChunk(false);
            }
        }
    }, 5000);

    function loadMessages() {
        const mensajesSection = document.getElementById('mensajesSection');
        mensajesSection.innerHTML = '<div style="text-align:center;color:#999;padding:2rem;">Cargando mensajes...</div>';
        
        stopPolling();
        lastMessageCount = 0;
        activeChat = { type: '', id: '', key: '', name: '' };
        
        fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=messages').then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success) {
                renderMessagesSection(data);
                updateMessagesBadge(data.unread_total || 0);
                (data.grupos || []).forEach(function(grupo){
                    updateChatUnreadBadge('group', grupo.id, grupo.unread_count || 0);
                });
                (data.privados || []).forEach(function(privado){
                    updateChatUnreadBadge('private', privado.chat_key, privado.unread_count || 0);
                });
            } else {
                mensajesSection.innerHTML = '<div class="card" style="color:#c33;">Error al cargar mensajes.</div>';
            }
        }).catch(function(err){
            console.error(err);
            mensajesSection.innerHTML = '<div class="card" style="color:#c33;">Error al cargar mensajes.</div>';
        });
    }

    function markSectionAsSeen(section) {
        const endpoints = {
            publicaciones: '<?php echo BASE_URL; ?>?page=publicaciones&action=markSeen',
            eventos: '<?php echo BASE_URL; ?>?page=eventos&ajax=seen',
            documentos: '<?php echo BASE_URL; ?>?page=documentos&ajax=seen'
        };
        const endpoint = endpoints[section];
        if (!endpoint) return;

        const fd = new FormData();
        fd.append('csrf_token', csrfToken);

        fetch(endpoint, { method: 'POST', body: fd, cache: 'no-store' }).then(function(resp){
            return resp.json();
        }).then(function(result){
            if (result && result.success) {
                updateSectionBadge(section, 0);
            }
        }).catch(function(err){
            console.error(err);
        });
    }

    function renderMessagesSection(data) {
        const mensajesSection = document.getElementById('mensajesSection');
        const grupos = data.grupos || [];
        const privados = data.privados || [];

        let html = '<div class="messages-layout">';
        
        // Sidebar de mensajes
        html += '<aside class="card messages-sidebar" style="max-height:600px;overflow-y:auto;">';
        html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">';
        html += '<h4 style="margin:0;">Grupos</h4>';
        html += '<button id="btnNewGroup" class="btn btn-primary" style="padding:0.3rem 0.6rem;font-size:0.85rem;">+</button>';
        html += '</div>';
        html += '<ul style="list-style:none;padding:0;margin:0;" id="gruposList">';
        if (grupos.length > 0) {
            grupos.forEach(function(g){
                const notificationsEnabled = g.notification_enabled !== false;
                html += '<li style="padding:0.5rem;border-bottom:1px solid #eee;border-radius:4px;transition:background 0.2s;display:flex;justify-content:space-between;align-items:center;" class="msg-group-item" data-group-id="'+g.id+'" data-grupo-nombre="'+escapeAttr(g.nombre)+'" data-grupo-desc="'+escapeAttr(g.descripcion)+'">' +
                        '<div style="flex:1;cursor:pointer;padding:0.3rem;" class="group-link">' +
                        '<strong>'+escapeHtml(g.nombre)+'</strong>' +
                        '<span data-chat-badge="group-'+g.id+'" style="display:' + ((g.unread_count || 0) > 0 ? 'inline-flex' : 'none') + ';margin-left:0.5rem;background:#ffdd57;color:#1f1f1f;border-radius:999px;padding:0.1rem 0.45rem;font-size:0.72rem;font-weight:700;vertical-align:middle;">' + ((g.unread_count || 0) > 0 ? (g.unread_count > 99 ? '99+' : g.unread_count) : '') + '</span>' +
                        '<br><small style="color:#999;">'+g.miembros+' miembros</small></div>' +
                        '<button type="button" class="chat-notification-toggle" data-chat-type="group" data-chat-id="'+g.id+'" data-chat-key="" data-enabled="' + (notificationsEnabled ? '1' : '0') + '" title="Notificaciones" aria-label="Notificaciones"></button>' +
                        '<div style="display:flex;gap:0.3rem;">' +
                        '<button class="group-edit-btn" style="padding:0.2rem 0.4rem;font-size:0.7rem;background:#007bff;color:white;border:none;border-radius:3px;cursor:pointer;">✎</button>' +
                        '<button class="group-delete-btn" style="padding:0.2rem 0.4rem;font-size:0.7rem;background:#dc3545;color:white;border:none;border-radius:3px;cursor:pointer;">✕</button>' +
                        '</div></li>';
            });
        } else {
            html += '<li style="padding:0.5rem;color:#999;">No hay grupos</li>';
        }
        html += '</ul>';

        html += '<h4 style="margin-top:1rem;">Chats Privados</h4>';
        html += '<input type="text" id="searchPrivateUsers" placeholder="Buscar usuario..." style="width:100%;padding:0.5rem;margin-bottom:0.5rem;border:1px solid #ccc;border-radius:4px;font-size:0.9rem;" />';
        html += '<ul style="list-style:none;padding:0;margin:0;max-height:200px;overflow-y:auto;" id="privateUsersList">';
        if (privados.length > 0) {
            privados.forEach(function(p){
                const notificationsEnabled = p.notification_enabled !== false;
                html += '<li style="padding:0.5rem;border-bottom:1px solid #eee;cursor:pointer;border-radius:4px;transition:background 0.2s;" class="msg-private-item" data-chat-key="'+escapeAttr(p.chat_key)+'" data-partner-name="'+escapeAttr(p.nombre)+'">' +
                        '<strong>'+escapeHtml(p.nombre)+'</strong>' +
                        '<span data-chat-badge="private-'+escapeAttr(p.chat_key)+'" style="display:' + ((p.unread_count || 0) > 0 ? 'inline-flex' : 'none') + ';margin-left:0.5rem;background:#ffdd57;color:#1f1f1f;border-radius:999px;padding:0.1rem 0.45rem;font-size:0.72rem;font-weight:700;vertical-align:middle;">' + ((p.unread_count || 0) > 0 ? (p.unread_count > 99 ? '99+' : p.unread_count) : '') + '</span>' +
                        '<br><small style="color:#999;">Chat privado</small>' +
                        '<button type="button" class="chat-notification-toggle" data-chat-type="private" data-chat-id="0" data-chat-key="'+escapeAttr(p.chat_key)+'" data-enabled="' + (notificationsEnabled ? '1' : '0') + '" title="Notificaciones" aria-label="Notificaciones"></button></li>';
            });
        } else {
            html += '<li style="padding:0.5rem;color:#999;">No hay chats</li>';
        }
        html += '</ul>';
        html += '<ul style="list-style:none;padding:0;margin:0.5rem 0 0 0;max-height:150px;overflow-y:auto;" id="searchResultsList"></ul>';
        html += '</aside>';

        // Área de chat
        html += '<div class="card messages-main" style="display:flex;flex-direction:column;max-height:600px;">';
        html += '<h4 id="chatTitle">Selecciona un chat</h4>';
        html += '<div id="chatFeed" style="flex:1;overflow-y:auto;border:1px solid #eee;padding:1rem;margin-bottom:1rem;background:#f9f9f9;">';
        html += '<div style="text-align:center;color:#999;padding:2rem 0;">Elige un grupo o un chat privado para comenzar.</div>';
        html += '</div>';
        
        html += '<form id="chatForm" style="display:flex;gap:0.5rem;">' +
            '<input type="text" id="chatInput" placeholder="Selecciona un chat para escribir..." disabled style="flex:1;padding:0.5rem;border:1px solid #ccc;border-radius:4px;" />' +
            '<button type="submit" id="chatSendBtn" class="btn btn-primary" style="padding:0.5rem 1rem;" disabled>Enviar</button>' +
            '<input type="hidden" id="chatType" value="" />' +
                '<input type="hidden" id="chatId" value="0" />' +
                '<input type="hidden" id="chatKey" value="" />' +
                '</form>';
        html += '</div>';
        html += '</div>';

        mensajesSection.innerHTML = html;

        // Event listeners para grupos
        document.querySelectorAll('.msg-group-item').forEach(function(el){
            el.onmouseover = function(){ this.style.background = '#f0f0f0'; };
            el.onmouseout = function(){ this.style.background = 'transparent'; };
            
            const groupLink = el.querySelector('.group-link');
            groupLink.addEventListener('click', function(){
                const groupId = el.getAttribute('data-group-id');
                loadGroupMessages(groupId);
            });
            
            const editBtn = el.querySelector('.group-edit-btn');
            editBtn.addEventListener('click', function(e){
                e.stopPropagation();
                const groupId = el.getAttribute('data-group-id');
                const nombre = el.getAttribute('data-grupo-nombre');
                const desc = el.getAttribute('data-grupo-desc');
                showEditGroupModal(groupId, nombre, desc);
            });
            
            const deleteBtn = el.querySelector('.group-delete-btn');
            deleteBtn.addEventListener('click', function(e){
                e.stopPropagation();
                const groupId = el.getAttribute('data-group-id');
                deleteGroup(groupId);
            });
        });

        // Event listener para botón crear grupo
        const btnNewGroup = document.getElementById('btnNewGroup');
        if (btnNewGroup) {
            btnNewGroup.addEventListener('click', function(e){
                e.preventDefault();
                e.stopPropagation();
                showCreateGroupModal();
            });
        }

        // Event listeners para chats privados existentes
        document.querySelectorAll('.msg-private-item').forEach(function(el){
            el.onmouseover = function(){ this.style.background = '#f0f0f0'; };
            el.onmouseout = function(){ this.style.background = 'transparent'; };
            el.addEventListener('click', function(){
                const chatKey = this.getAttribute('data-chat-key');
                loadPrivateMessages(chatKey);
            });
        });

        document.querySelectorAll('.chat-notification-toggle').forEach(function(button){
            updateNotificationToggleUI(button, button.getAttribute('data-enabled') === '1');
            button.addEventListener('click', function(e){
                e.preventDefault();
                e.stopPropagation();

                const chatType = button.getAttribute('data-chat-type');
                const chatId = button.getAttribute('data-chat-id') || '0';
                const chatKey = button.getAttribute('data-chat-key') || '';
                const fd = new FormData();
                fd.append('chat_type', chatType);
                fd.append('chat_id', chatId);
                fd.append('chat_key', chatKey);
                fd.append('csrf_token', csrfToken);

                fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=toggleNotifications', { method: 'POST', body: fd }).then(function(resp){
                    return resp.json();
                }).then(function(result){
                    if (result && result.success) {
                        updateNotificationToggleUI(button, !!result.enabled);
                    }
                }).catch(function(err){
                    console.error(err);
                });
            });
        });

        // Event listeners para búsqueda de usuarios
        document.getElementById('searchPrivateUsers').addEventListener('input', function(){
            const q = this.value.trim();
            if (q.length > 0) {
                searchUsersForPrivateChat(q);
            } else {
                document.getElementById('searchResultsList').innerHTML = '';
            }
        });

        // Event listener para enviar mensajes
        document.getElementById('chatForm').addEventListener('submit', function(e){
            e.preventDefault();
            sendMessage();
        });
    }

    function searchUsersForPrivateChat(query) {
        fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=users&q=' + encodeURIComponent(query)).then(function(resp){
            return resp.json();
        }).then(function(users){
            const searchList = document.getElementById('searchResultsList');
            searchList.innerHTML = '';
            if (users.length > 0) {
                users.forEach(function(user){
                    const li = document.createElement('li');
                    li.style.cssText = 'padding:0.5rem;border-bottom:1px solid #eee;cursor:pointer;border-radius:4px;transition:background 0.2s;';
                    
                    const strong = document.createElement('strong');
                    strong.textContent = user.nombre_completo;
                    li.appendChild(strong);
                    
                    li.appendChild(document.createElement('br'));
                    
                    const small = document.createElement('small');
                    small.style.color = '#999';
                    small.textContent = user.correo;
                    li.appendChild(small);
                    
                    li.onmouseover = function(){ this.style.background = '#f0f0f0'; };
                    li.onmouseout = function(){ this.style.background = 'transparent'; };
                    li.onclick = function(){
                        startPrivateChat(user.id, user.nombre_completo);
                    };
                    searchList.appendChild(li);
                });
            }
        }).catch(function(err){
            console.error(err);
        });
    }

    function startPrivateChat(userId, userName) {
        fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=startPrivateChat&usuario_id=' + userId).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success) {
                document.getElementById('searchPrivateUsers').value = '';
                document.getElementById('searchResultsList').innerHTML = '';
                loadPrivateMessages(data.chat_key);
            }
        }).catch(function(err){
            console.error(err);
        });
    }

    function showCreateGroupModal() {
        console.log('Abriendo modal crear grupo...');
        const modal = document.createElement('div');
        modal.id = 'createGroupModal';
        modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:3000;display:flex;justify-content:center;align-items:center;';
        
        let currentMembers = [];
        
        const cardDiv = document.createElement('div');
        cardDiv.className = 'card';
        cardDiv.style.cssText = 'width:80%;max-width:500px;max-height:80vh;overflow-y:auto;padding:1.5rem;';
        cardDiv.innerHTML = '<h3>Crear Grupo</h3>' +
                        '<form id="createGroupForm" style="display:contents;">' +
                        '<div class="form-group">' +
                        '<label>Nombre del grupo</label>' +
                        '<input type="text" name="nombre" required style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;">' +
                        '</div>' +
                        '<div class="form-group">' +
                        '<label>Descripción</label>' +
                        '<textarea name="descripcion" style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;height:80px;"></textarea>' +
                        '</div>' +
                        '<div class="form-group">' +
                        '<label>Seleccionar miembros</label>' +
                        '<input type="text" id="searchMembersInput" placeholder="Buscar usuario..." style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;margin-bottom:0.5rem;">' +
                        '<ul id="membersList" style="list-style:none;padding:0.5rem;margin:0;border:1px solid #ccc;border-radius:4px;max-height:150px;overflow-y:auto;background:white;"></ul>' +
                        '</div>' +
                        '<div id="selectedMembers" style="margin-bottom:1rem;"></div>' +
                        '</form>';
        
        const buttonsDiv = document.createElement('div');
        buttonsDiv.style.cssText = 'display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem;';
        
        const submitBtn = document.createElement('button');
        submitBtn.type = 'submit';
        submitBtn.className = 'btn btn-primary';
        submitBtn.textContent = 'Crear Grupo';
        submitBtn.style.cssText = 'padding:0.5rem 1rem;background:#007bff;color:white;border:none;border-radius:4px;cursor:pointer;';
        
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn btn-secondary';
        cancelBtn.textContent = 'Cancelar';
        cancelBtn.style.cssText = 'padding:0.5rem 1rem;background:#6c757d;color:white;border:none;border-radius:4px;cursor:pointer;';
        cancelBtn.onclick = function(){ modal.remove(); };
        
        buttonsDiv.appendChild(submitBtn);
        buttonsDiv.appendChild(cancelBtn);
        cardDiv.appendChild(buttonsDiv);
        
        modal.appendChild(cardDiv);
        document.body.appendChild(modal);
        
        modal.onclick = function(e){
            if (e.target === modal) modal.remove();
        };

        const renderSelectedMembers = function() {
            const selectedDiv = document.getElementById('selectedMembers');
            selectedDiv.innerHTML = '';
            if (currentMembers.length > 0) {
                const strong = document.createElement('strong');
                strong.textContent = 'Miembros seleccionados:';
                selectedDiv.appendChild(strong);
                selectedDiv.appendChild(document.createElement('br'));
                
                currentMembers.forEach(function(m, idx){
                    const tag = document.createElement('span');
                    tag.style.cssText = 'display:inline-block;background:#007bff;color:white;padding:0.3rem 0.6rem;border-radius:3px;margin:0.2rem 0.2rem 0.2rem 0;font-size:0.9rem;';
                    tag.appendChild(document.createTextNode(m.nombre_completo || 'Usuario'));
                    const removeBtn = document.createElement('span');
                    removeBtn.style.cssText = 'cursor:pointer;margin-left:0.5rem;font-weight:bold;';
                    removeBtn.setAttribute('data-idx', String(idx));
                    removeBtn.textContent = '✕';
                    removeBtn.onclick = function(e){
                        e.stopPropagation();
                        currentMembers.splice(idx, 1);
                        renderSelectedMembers();
                    };
                    tag.appendChild(document.createTextNode(' '));
                    tag.appendChild(removeBtn);
                    selectedDiv.appendChild(tag);
                });
            }
            
            // Update hidden inputs
            let memberIds = currentMembers.map(m => m.id);
            const form = document.getElementById('createGroupForm');
            if (form) {
                form.querySelectorAll('input[name="miembros[]"]').forEach(el => el.remove());
                memberIds.forEach(id => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'miembros[]';
                    input.value = id;
                    form.appendChild(input);
                });
            }
        };

        const searchInput = document.getElementById('searchMembersInput');
        if (searchInput) {
            searchInput.addEventListener('input', function(){
                const q = this.value.trim();
                const membersList = document.getElementById('membersList');
                if (q.length > 0) {
                    fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=users&q=' + encodeURIComponent(q)).then(function(resp){
                        return resp.json();
                    }).then(function(users){
                        membersList.innerHTML = '';
                        users.forEach(function(user){
                            if (!currentMembers.find(m => m.id === user.id)) {
                                const li = document.createElement('li');
                                li.style.cssText = 'padding:0.5rem;border-bottom:1px solid #eee;cursor:pointer;font-size:0.9rem;';
                                li.textContent = (user.nombre_completo || 'Usuario') + ' (' + (user.correo || '') + ')';
                                li.onmouseover = function(){ this.style.background = '#f5f5f5'; };
                                li.onmouseout = function(){ this.style.background = 'transparent'; };
                                li.onclick = function(){
                                    currentMembers.push(user);
                                    renderSelectedMembers();
                                    membersList.innerHTML = '';
                                    searchInput.value = '';
                                };
                                membersList.appendChild(li);
                            }
                        });
                    }).catch(function(err){
                        console.error('Error buscando usuarios:', err);
                    });
                } else {
                    membersList.innerHTML = '';
                }
            });
        }

        const form = document.getElementById('createGroupForm');
        if (form) {
            submitBtn.addEventListener('click', function(e){
                e.preventDefault();
                const nombre = form.querySelector('input[name="nombre"]').value.trim();
                const descripcion = form.querySelector('textarea[name="descripcion"]').value.trim();
                
                if (!nombre) {
                    alert('Por favor ingresa un nombre para el grupo');
                    return;
                }
                
                const fd = new FormData();
                fd.append('nombre', nombre);
                fd.append('descripcion', descripcion);
                fd.append('csrf_token', csrfToken);
                currentMembers.forEach(m => fd.append('miembros[]', m.id));
                
                fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=createGroup', { method: 'POST', body: fd }).then(function(resp){
                    return resp.json();
                }).then(function(data){
                    if (data.success) {
                        console.log('Grupo creado exitosamente');
                        modal.remove();
                        loadMessages();
                    } else {
                        alert('Error: ' + (data.error || 'No se pudo crear el grupo'));
                    }
                }).catch(function(err){
                    console.error('Error al crear grupo:', err);
                    alert('Error al crear el grupo');
                });
            });
        }
    }

    function showEditGroupModal(grupoId, nombre, descripcion) {
        const modal = document.createElement('div');
        modal.id = 'editGroupModal';
        modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:3000;display:flex;justify-content:center;align-items:center;';
        
        let editMembers = [];
        
        const cardDiv = document.createElement('div');
        cardDiv.className = 'card';
        cardDiv.style.cssText = 'width:80%;max-width:500px;max-height:80vh;overflow-y:auto;padding:1.5rem;';
        cardDiv.innerHTML = '<h3>Editar Grupo</h3>' +
                        '<form id="editGroupForm" style="display:contents;">' +
                        '<input type="hidden" name="id" value="'+grupoId+'">' +
                        '<div class="form-group">' +
                        '<label>Nombre del grupo</label>' +
                        '<input type="text" name="nombre" value="'+escapeAttr(nombre)+'" required style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;">' +
                        '</div>' +
                        '<div class="form-group">' +
                        '<label>Descripción</label>' +
                        '<textarea name="descripcion" style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;height:80px;">'+escapeHtml(descripcion)+'</textarea>' +
                        '</div>' +
                        '<div class="form-group">' +
                        '<label>Seleccionar miembros</label>' +
                        '<input type="text" id="editSearchMembers" placeholder="Buscar usuario..." style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;margin-bottom:0.5rem;">' +
                        '<ul id="editMembersList" style="list-style:none;padding:0.5rem;margin:0;border:1px solid #ccc;border-radius:4px;max-height:150px;overflow-y:auto;background:white;"></ul>' +
                        '</div>' +
                        '<div id="editSelectedMembers" style="margin-bottom:1rem;"></div>' +
                        '</form>';
        
        const buttonsDiv = document.createElement('div');
        buttonsDiv.style.cssText = 'display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem;';
        
        const submitBtn = document.createElement('button');
        submitBtn.type = 'submit';
        submitBtn.className = 'btn btn-primary';
        submitBtn.textContent = 'Guardar';
        submitBtn.style.cssText = 'padding:0.5rem 1rem;background:#007bff;color:white;border:none;border-radius:4px;cursor:pointer;';
        
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn btn-secondary';
        cancelBtn.textContent = 'Cancelar';
        cancelBtn.style.cssText = 'padding:0.5rem 1rem;background:#6c757d;color:white;border:none;border-radius:4px;cursor:pointer;';
        cancelBtn.onclick = function(){ modal.remove(); };
        
        buttonsDiv.appendChild(submitBtn);
        buttonsDiv.appendChild(cancelBtn);
        cardDiv.appendChild(buttonsDiv);
        
        modal.appendChild(cardDiv);
        document.body.appendChild(modal);
        
        modal.onclick = function(e){
            if (e.target === modal) modal.remove();
        };

        const renderEditSelectedMembers = function() {
            const selectedDiv = document.getElementById('editSelectedMembers');
            selectedDiv.innerHTML = '';
            if (editMembers.length > 0) {
                const strong = document.createElement('strong');
                strong.textContent = 'Miembros seleccionados:';
                selectedDiv.appendChild(strong);
                selectedDiv.appendChild(document.createElement('br'));
                
                editMembers.forEach(function(m, idx){
                    const tag = document.createElement('span');
                    tag.style.cssText = 'display:inline-block;background:#007bff;color:white;padding:0.3rem 0.6rem;border-radius:3px;margin:0.2rem 0.2rem 0.2rem 0;font-size:0.9rem;';
                    tag.appendChild(document.createTextNode(m.nombre_completo || 'Usuario'));
                    const removeBtn = document.createElement('span');
                    removeBtn.style.cssText = 'cursor:pointer;margin-left:0.5rem;font-weight:bold;';
                    removeBtn.setAttribute('data-idx', String(idx));
                    removeBtn.textContent = '✕';
                    removeBtn.onclick = function(e){
                        e.stopPropagation();
                        editMembers.splice(idx, 1);
                        renderEditSelectedMembers();
                    };
                    tag.appendChild(document.createTextNode(' '));
                    tag.appendChild(removeBtn);
                    selectedDiv.appendChild(tag);
                });
            }
            
            // Update hidden inputs
            let memberIds = editMembers.map(m => m.id);
            const form = document.getElementById('editGroupForm');
            if (form) {
                form.querySelectorAll('input[name="miembros[]"]').forEach(el => el.remove());
                memberIds.forEach(id => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'miembros[]';
                    input.value = id;
                    form.appendChild(input);
                });
            }
        };

        const searchInput = document.getElementById('editSearchMembers');
        if (searchInput) {
            searchInput.addEventListener('input', function(){
                const q = this.value.trim();
                const membersList = document.getElementById('editMembersList');
                if (q.length > 0) {
                    fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=users&q=' + encodeURIComponent(q)).then(function(resp){
                        return resp.json();
                    }).then(function(users){
                        membersList.innerHTML = '';
                        users.forEach(function(user){
                            if (!editMembers.find(m => m.id === user.id)) {
                                const li = document.createElement('li');
                                li.style.cssText = 'padding:0.5rem;border-bottom:1px solid #eee;cursor:pointer;font-size:0.9rem;';
                                li.textContent = (user.nombre_completo || 'Usuario') + ' (' + (user.correo || '') + ')';
                                li.onmouseover = function(){ this.style.background = '#f5f5f5'; };
                                li.onmouseout = function(){ this.style.background = 'transparent'; };
                                li.onclick = function(){
                                    editMembers.push(user);
                                    renderEditSelectedMembers();
                                    membersList.innerHTML = '';
                                    searchInput.value = '';
                                };
                                membersList.appendChild(li);
                            }
                        });
                    }).catch(function(err){
                        console.error('Error buscando usuarios:', err);
                    });
                } else {
                    membersList.innerHTML = '';
                }
            });
        }

        const form = document.getElementById('editGroupForm');
        if (form) {
            submitBtn.addEventListener('click', function(e){
                e.preventDefault();
                const nombre_input = form.querySelector('input[name="nombre"]').value.trim();
                const descripcion_input = form.querySelector('textarea[name="descripcion"]').value.trim();
                
                if (!nombre_input) {
                    alert('Por favor ingresa un nombre para el grupo');
                    return;
                }
                
                const fd = new FormData();
                fd.append('id', grupoId);
                fd.append('nombre', nombre_input);
                fd.append('descripcion', descripcion_input);
                fd.append('csrf_token', csrfToken);
                editMembers.forEach(m => fd.append('miembros[]', m.id));
                
                fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=editGroup', { method: 'POST', body: fd }).then(function(resp){
                    return resp.json();
                }).then(function(data){
                    if (data.success) {
                        modal.remove();
                        loadMessages();
                    } else {
                        alert('Error: ' + (data.error || 'No se pudo actualizar el grupo'));
                    }
                }).catch(function(err){
                    console.error('Error al actualizar grupo:', err);
                    alert('Error al actualizar el grupo');
                });
            });
        }
    }

    function deleteGroup(grupoId) {
        if (confirm('¿Eliminar este grupo?')) {
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=deleteGroup&id=' + grupoId, { method: 'POST', body: fd }).then(function(resp){
                return resp.json();
            }).then(function(data){
                if (data.success) {
                    loadMessages();
                } else {
                    alert('Error: ' + (data.error || 'No se pudo eliminar el grupo'));
                }
            }).catch(function(err){
                console.error(err);
                alert('Error al eliminar el grupo');
            });
        }
    }

    // Variable global para controlar el polling
    let pollingInterval = null;
    let lastMessageCount = 0;

    function startPolling() {
        stopPolling();
        
        pollingInterval = setInterval(function(){
            const chatType = document.getElementById('chatType').value;
            const chatId = document.getElementById('chatId').value;
            const chatKey = document.getElementById('chatKey').value;
            
            if (chatType === 'group' && chatId) {
                fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=group&id=' + chatId).then(function(resp){
                    return resp.json();
                }).then(function(data){
                    if (data.success && data.mensajes) {
                        if (data.mensajes.length !== lastMessageCount) {
                            lastMessageCount = data.mensajes.length;
                            renderChatMessages(data.mensajes, data.usuario_id);
                        }
                    }
                }).catch(function(err){
                    console.error('Error en polling:', err);
                });
            } else if (chatType === 'private' && chatKey) {
                fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=private&chat_key=' + encodeURIComponent(chatKey)).then(function(resp){
                    return resp.json();
                }).then(function(data){
                    if (data.success && data.mensajes) {
                        if (data.mensajes.length !== lastMessageCount) {
                            lastMessageCount = data.mensajes.length;
                            renderChatMessages(data.mensajes, data.usuario_id);
                        }
                    }
                }).catch(function(err){
                    console.error('Error en polling:', err);
                });
            } else if (chatType === 'general') {
                fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=messages').then(function(resp){
                    return resp.json();
                }).then(function(data){
                    if (data.success && data.mensajes) {
                        if (data.mensajes.length !== lastMessageCount) {
                            lastMessageCount = data.mensajes.length;
                            renderChatMessages(data.mensajes, data.usuario_id);
                        }
                    }
                }).catch(function(err){
                    console.error('Error en polling:', err);
                });
            }
        }, 2000);
    }

    function stopPolling() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
            pollingInterval = null;
        }
    }

    function setChatComposerEnabled(enabled) {
        const input = document.getElementById('chatInput');
        const sendBtn = document.getElementById('chatSendBtn');
        if (!input || !sendBtn) return;

        input.disabled = !enabled;
        sendBtn.disabled = !enabled;
        input.placeholder = enabled ? 'Escribe un mensaje...' : 'Selecciona un chat para escribir...';
    }

    function loadGroupMessages(groupId) {
        const chatFeed = document.getElementById('chatFeed');
        if (!chatFeed) return;
        
        stopPolling();
        lastMessageCount = 0;
        
        chatFeed.innerHTML = '<div style="text-align:center;color:#999;padding:2rem;">Cargando...</div>';
        
        fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=group&id=' + groupId).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success) {
                document.getElementById('chatTitle').textContent = data.grupo.nombre || 'Grupo';
                document.getElementById('chatType').value = 'group';
                document.getElementById('chatId').value = groupId;
                document.getElementById('chatKey').value = '';
                setChatComposerEnabled(true);
                activeChat = { type: 'group', id: String(groupId), key: '', name: data.grupo.nombre || 'Grupo' };
                lastMessageCount = data.mensajes ? data.mensajes.length : 0;
                renderChatMessages(data.mensajes, data.usuario_id);
                updateChatUnreadBadge('group', groupId, 0);
                refreshMessagesCounters();
                startPolling();
            } else {
                chatFeed.innerHTML = '<div class="card" style="color:#c33;">Error al cargar mensajes.</div>';
            }
        }).catch(function(err){
            console.error(err);
            chatFeed.innerHTML = '<div class="card" style="color:#c33;">Error al cargar mensajes.</div>';
        });
    }

    function loadPrivateMessages(chatKey) {
        const chatFeed = document.getElementById('chatFeed');
        if (!chatFeed) return;
        
        stopPolling();
        lastMessageCount = 0;
        
        chatFeed.innerHTML = '<div style="text-align:center;color:#999;padding:2rem;">Cargando...</div>';
        
        fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=private&chat_key=' + encodeURIComponent(chatKey)).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success) {
                document.getElementById('chatTitle').textContent = data.partner_name || 'Chat privado';
                document.getElementById('chatType').value = 'private';
                document.getElementById('chatId').value = '0';
                document.getElementById('chatKey').value = data.chat_key;
                setChatComposerEnabled(true);
                activeChat = { type: 'private', id: '', key: String(data.chat_key || chatKey), name: data.partner_name || 'Chat privado' };
                lastMessageCount = data.mensajes ? data.mensajes.length : 0;
                renderChatMessages(data.mensajes, data.usuario_id);
                updateChatUnreadBadge('private', data.chat_key, 0);
                refreshMessagesCounters();
                startPolling();
            } else {
                chatFeed.innerHTML = '<div class="card" style="color:#c33;">Error al cargar mensajes.</div>';
            }
        }).catch(function(err){
            console.error(err);
            chatFeed.innerHTML = '<div class="card" style="color:#c33;">Error al cargar mensajes.</div>';
        });
    }

    function renderChatMessages(mensajes, usuarioId) {
        const chatFeed = document.getElementById('chatFeed');
        let html = '';
        
        if (mensajes.length > 0) {
            mensajes.forEach(function(m){
                const isMe = m.usuario_id == usuarioId;
                html += '<div style="display:flex;justify-content:'+(isMe ? 'flex-end' : 'flex-start')+';margin-bottom:0.5rem;">' +
                        '<div style="max-width:70%;background:'+(isMe ? '#dcf8c6' : '#f1f0f0')+';padding:0.5rem;border-radius:6px;">' +
                        '<strong style="font-size:0.85rem;">'+escapeHtml(m.usuario)+'</strong><br>' +
                        escapeHtml(m.contenido).replace(/\n/g,'<br>') +
                    '<br><small style="color:#999;font-size:0.75rem;">'+escapeHtml(m.fecha_creacion || '')+'</small></div></div>';
            });
        } else {
            html = '<div style="text-align:center;color:#999;">No hay mensajes</div>';
        }
        
        chatFeed.innerHTML = html;
        chatFeed.scrollTop = chatFeed.scrollHeight;
    }

    function sendMessage() {
        const input = document.getElementById('chatInput');
        const contenido = input.value.trim();
        if (!contenido) return;

        const chatType = document.getElementById('chatType').value;
        const chatId = document.getElementById('chatId').value;
        const chatKey = document.getElementById('chatKey').value;

        if (chatType !== 'group' && chatType !== 'private') {
            alert('Selecciona un grupo o chat privado para enviar mensajes.');
            return;
        }

        const fd = new FormData();
        fd.append('contenido', contenido);
        fd.append('chat_type', chatType);
        fd.append('chat_id', chatId);
        fd.append('chat_key', chatKey);
        fd.append('csrf_token', csrfToken);

        fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=send', { method: 'POST', body: fd }).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success) {
                input.value = '';
                // Recargar mensajes
                if (chatType === 'group') {
                    loadGroupMessages(chatId);
                } else if (chatType === 'private') {
                    loadPrivateMessages(chatKey);
                }
            } else {
                alert('Error: ' + (data.error || 'No se pudo enviar el mensaje'));
            }
        }).catch(function(err){
            console.error(err);
            alert('Error al enviar el mensaje');
        });
    }

    // Form submit for creating publications
    form.addEventListener('submit', function(e){
        e.preventDefault();
        const fd = new FormData();
        fd.append('titulo', document.getElementById('home_titulo').value);
        fd.append('contenido', document.getElementById('home_contenido').value);
        fd.append('categoria', document.getElementById('home_categoria').value);
        fd.append('csrf_token', csrfToken);
        fetch('<?php echo BASE_URL; ?>?page=publicaciones', { method: 'POST', body: fd }).then(function(resp){
            if (!resp.ok) throw new Error('Error al publicar');
            return resp.json();
        }).then(function(data){
            if (!data || !data.success || !data.publicacion) {
                throw new Error('No se pudo crear la publicación.');
            }

            const sentinel = document.getElementById('homePublicacionesSentinel');
            sentinel.insertAdjacentHTML('beforebegin', renderPublicationCard(data.publicacion));
            form.reset();
            updatePublicacionesEmptyState();
        }).catch(function(){ alert('No se pudo crear la publicación.'); });
    });

    // Filter "Propias"
    filterPropias.addEventListener('click', function(){
        filterMode = 'propias';
        filterPropias.className = 'btn btn-primary';
        filterTodas.className = 'btn';
        publicacionesScrollReady = false;
        fetchPublicacionesChunk(true);
    });

    // Filter "Todas"
    filterTodas.addEventListener('click', function(){
        filterMode = 'todas';
        filterTodas.className = 'btn btn-primary';
        filterPropias.className = 'btn';
        publicacionesScrollReady = false;
        fetchPublicacionesChunk(true);
    });

    // Edit modal: open and load data
    const editModal = document.getElementById('editModal');
    const editForm = document.getElementById('editForm');
    document.addEventListener('click', function(e){
        if (e.target.classList.contains('editBtn')) {
            const pubId = e.target.getAttribute('data-pub-id');
            fetch('<?php echo BASE_URL; ?>?page=publicaciones&action=editar&id=' + pubId).then(function(resp){
                return resp.json();
            }).then(function(data){
                document.getElementById('editPubId').value = data.id;
                document.getElementById('editTitulo').value = data.titulo;
                document.getElementById('editCategoria').value = data.categoria;
                document.getElementById('editContenido').value = data.contenido;
                editModal.style.display = 'flex';
            }).catch(function(){ alert('No se pudo cargar la publicación.'); });
        }
        if (e.target.classList.contains('deleteBtn')) {
            if (confirm('¿Eliminar esta publicación?')) {
                const pubId = e.target.getAttribute('data-pub-id');
                const fd = new FormData();
                fd.append('csrf_token', csrfToken);
                fetch('<?php echo BASE_URL; ?>?page=publicaciones&action=eliminar&id=' + pubId, { method: 'POST', body: fd }).then(function(resp){
                    return resp.json();
                }).then(function(data){
                    if (data.success) {
                        const item = document.querySelector('.pub-item[data-pub-id="' + pubId + '"]');
                        if (item) {
                            item.remove();
                        }
                        updatePublicacionesEmptyState();
                    } else {
                        alert('Error al eliminar.');
                    }
                }).catch(function(){ alert('Error al eliminar.'); });
            }
        }
    });

    // Edit form submit
    editForm.addEventListener('submit', function(e){
        e.preventDefault();
        const pubId = document.getElementById('editPubId').value;
        const fd = new FormData();
        fd.append('titulo', document.getElementById('editTitulo').value);
        fd.append('contenido', document.getElementById('editContenido').value);
        fd.append('categoria', document.getElementById('editCategoria').value);
        fd.append('csrf_token', csrfToken);
        fetch('<?php echo BASE_URL; ?>?page=publicaciones&action=editar&id=' + pubId, { method: 'POST', body: fd }).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success) {
                const card = document.querySelector('.pub-item[data-pub-id="' + pubId + '"]');
                if (card) {
                    const titleNode = card.querySelector('div:first-child');
                    if (titleNode) {
                        titleNode.textContent = document.getElementById('editTitulo').value;
                    }
                }
                editModal.style.display = 'none';
                alert('Publicación actualizada.');
            } else {
                alert('Error: ' + (data.error || 'No se pudo actualizar'));
            }
        }).catch(function(){ alert('Error al actualizar.'); });
    });

    // Initial publications load (default: Todas)
    startPublicacionesInfiniteScroll();

    // ===== DOCUMENTOS SECTION =====
    function parseJsonSafe(resp) {
        return resp.text().then(function(text){
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Respuesta no JSON:', text);
                throw e;
            }
        });
    }

    function initRichEditor(toolbarId, editorId, hiddenId) {
        const toolbar = document.getElementById(toolbarId);
        const editor = document.getElementById(editorId);
        const hidden = document.getElementById(hiddenId);
        if (!toolbar || !editor || !hidden) return;

        toolbar.querySelectorAll('.doc-toolbar-btn').forEach(function(btn){
            btn.addEventListener('click', function(){
                const cmd = this.getAttribute('data-cmd');
                const value = this.getAttribute('data-value') || null;
                editor.focus();
                document.execCommand(cmd, false, value);
                hidden.value = editor.innerHTML;
            });
        });

        const fontSize = toolbar.querySelector('.doc-font-size');
        if (fontSize) {
            fontSize.addEventListener('change', function(){
                editor.focus();
                document.execCommand('fontSize', false, this.value || '3');
                hidden.value = editor.innerHTML;
            });
        }

        const colorInput = toolbar.querySelector('.doc-color');
        if (colorInput) {
            colorInput.addEventListener('input', function(){
                editor.focus();
                document.execCommand('foreColor', false, this.value || '#1f4e79');
                hidden.value = editor.innerHTML;
            });
        }

        const linkBtn = toolbar.querySelector('.doc-link-btn');
        if (linkBtn) {
            linkBtn.addEventListener('click', function(){
                const raw = prompt('Ingresa la URL del enlace (ej: https://sitio.com):', 'https://');
                if (!raw) return;
                const url = raw.trim();
                if (!/^https?:\/\//i.test(url)) {
                    alert('La URL debe iniciar con http:// o https://');
                    return;
                }
                editor.focus();
                document.execCommand('createLink', false, url);
                hidden.value = editor.innerHTML;
            });
        }

        const unlinkBtn = toolbar.querySelector('.doc-unlink-btn');
        if (unlinkBtn) {
            unlinkBtn.addEventListener('click', function(){
                editor.focus();
                document.execCommand('unlink', false, null);
                hidden.value = editor.innerHTML;
            });
        }

        editor.addEventListener('input', function(){
            hidden.value = editor.innerHTML;
        });
    }

    initRichEditor('homeDocToolbar', 'home_doc_editor', 'home_doc_contenido_html');

    (function initDocumentoVisibilityUI(){
        const selectVis = document.getElementById('home_doc_visibilidad');
        if (!selectVis) return;

        // En rol empresa/colaborador solo se permite crear documentos de su empresa.
        if (currentUserRole !== 'administrador') {
            selectVis.value = 'empresa';
            const workgroupOption = selectVis.querySelector('option[value="workgroup"]');
            if (workgroupOption) {
                workgroupOption.disabled = true;
                workgroupOption.textContent = 'Workgroups (solo administradores)';
            }
        }
    })();

    function applyDocumentosFilter() {
        const list = document.getElementById('homeDocumentosList');
        if (!list) return;

        const filtered = documentosCache.filter(function(d){
            return (d.visibilidad || '') === docFilterMode;
        });
        renderDocumentos(filtered);

        const btnEmpresa = document.getElementById('docFilterEmpresa');
        const btnWorkgroup = document.getElementById('docFilterWorkgroup');
        if (btnEmpresa && btnWorkgroup) {
            if (docFilterMode === 'empresa') {
                btnEmpresa.className = 'btn btn-primary';
                btnWorkgroup.className = 'btn';
            } else {
                btnWorkgroup.className = 'btn btn-primary';
                btnEmpresa.className = 'btn';
            }
        }
    }

    const docFilterEmpresa = document.getElementById('docFilterEmpresa');
    const docFilterWorkgroup = document.getElementById('docFilterWorkgroup');
    if (docFilterEmpresa) {
        docFilterEmpresa.addEventListener('click', function(){
            docFilterMode = 'empresa';
            applyDocumentosFilter();
        });
    }
    if (docFilterWorkgroup) {
        docFilterWorkgroup.addEventListener('click', function(){
            docFilterMode = 'workgroup';
            applyDocumentosFilter();
        });
    }

    function loadDocumentos() {
        const list = document.getElementById('homeDocumentosList');
        if (!list) return;

        list.innerHTML = '<div class="card" style="text-align:center;color:#999;">Cargando documentos...</div>';
        fetch('<?php echo BASE_URL; ?>?page=documentos&ajax=list&_ts=' + Date.now(), { cache: 'no-store' }).then(function(resp){
            return parseJsonSafe(resp);
        }).then(function(data){
            if (data.success) {
                documentosCache = data.documentos || [];
                applyDocumentosFilter();
                markSectionAsSeen('documentos');
            } else {
                list.innerHTML = '<div class="card" style="color:#c33;">' + escapeHtml(data.error || 'Error al cargar documentos.') + '</div>';
            }
        }).catch(function(err){
            console.error(err);
            list.innerHTML = '<div class="card" style="color:#c33;">Error al cargar documentos.</div>';
        });
    }

    function renderDocumentos(documentos) {
        const list = document.getElementById('homeDocumentosList');
        if (!list) return;

        if (!documentos.length) {
            list.innerHTML = '<div class="card">No hay documentos.</div>';
            return;
        }

        let html = '';
        documentos.forEach(function(d){
            const visibilityLabel = (d.visibilidad === 'workgroup')
                ? 'Workgroups'
                : (currentUserRole === 'administrador' ? 'Empresa' : ('Empresa: ' + currentCompanyName));
            html += '<div class="card doc-item" data-doc-id="' + (d.id || 0) + '" style="margin-top:1rem;">' +
                '<div style="font-weight:600; margin-bottom:6px;">' + escapeHtml(d.nombre || '') + '</div>' +
                '<div style="font-size:0.85rem;color:#555;margin-bottom:6px;"><strong>Area:</strong> ' + escapeHtml(d.area || '') + '</div>' +
                '<div style="font-size:0.85rem;color:#555;margin-bottom:6px;"><strong>Fecha:</strong> ' + escapeHtml(d.fecha || '') + '</div>' +
                '<div style="font-size:0.85rem;color:#555;margin-bottom:6px;"><strong>Visibilidad:</strong> ' + escapeHtml(visibilityLabel) + '</div>' +
                '<div style="font-size:0.9rem;color:#444;margin-bottom:8px;">' + nl2br(escapeHtml(d.contenido_preview || 'Sin contenido')) + '</div>' +
                '<div style="display:flex;gap:0.5rem;flex-wrap:wrap;">' +
                '<a href="<?php echo BASE_URL; ?>?page=documentos&action=descargar&id=' + (d.id || 0) + '" target="_blank" class="btn btn-secondary btn-sm">PDF</a>' +
                (d.can_edit ? '<button type="button" class="btn btn-primary btn-sm doc-edit-btn" data-doc-id="' + (d.id || 0) + '">Editar</button>' : '') +
                (d.can_edit ? '<button type="button" class="btn btn-danger btn-sm doc-delete-btn" data-doc-id="' + (d.id || 0) + '">Eliminar</button>' : '') +
                '</div>' +
                '</div>';
        });

        list.innerHTML = html;
    }

    const homeDocumentoForm = document.getElementById('homeDocumentoForm');
    if (homeDocumentoForm) {
        homeDocumentoForm.addEventListener('submit', function(e){
            e.preventDefault();
            const fd = new FormData();
            fd.append('nombre', document.getElementById('home_doc_nombre').value.trim());
            fd.append('area', document.getElementById('home_doc_area').value.trim());
            fd.append('fecha', document.getElementById('home_doc_fecha').value.trim());
            fd.append('visibilidad', document.getElementById('home_doc_visibilidad').value);
            fd.append('contenido_html', document.getElementById('home_doc_contenido_html').value.trim());
            fd.append('csrf_token', csrfToken);

            fetch('<?php echo BASE_URL; ?>?page=documentos&ajax=create', { method: 'POST', body: fd }).then(function(resp){
                return parseJsonSafe(resp);
            }).then(function(data){
                if (data.success) {
                    homeDocumentoForm.reset();
                    document.getElementById('home_doc_editor').innerHTML = '';
                    document.getElementById('home_doc_contenido_html').value = '';
                    loadDocumentos();
                } else {
                    alert('Error: ' + (data.error || 'No se pudo crear el documento'));
                }
            }).catch(function(err){
                console.error(err);
                alert('Error al crear el documento.');
            });
        });
    }

    function openEditDocumentoModal(doc) {
        let modal = document.getElementById('docEditModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'docEditModal';
            modal.style.cssText = 'display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:3000;justify-content:center;align-items:center;';
            modal.innerHTML = '<div class="card" style="width:90%;max-width:760px;max-height:90vh;overflow-y:auto;">' +
                '<h3>Editar Documento</h3>' +
                '<form id="docEditForm">' +
                '<input type="hidden" id="doc_edit_id">' +
                '<div class="form-group"><input type="text" id="doc_edit_nombre" placeholder="Nombre del documento" required></div>' +
                '<div class="form-group"><input type="text" id="doc_edit_area" placeholder="Area" required></div>' +
                '<div class="form-group"><input type="date" id="doc_edit_fecha" required></div>' +
                '<div class="form-group"><label>Visibilidad</label><select id="doc_edit_visibilidad" style="width:100%;padding:0.5rem;border:1px solid #ccc;border-radius:4px;">' +
                '<option value="empresa">Empresa: ' + escapeHtml(currentCompanyName) + '</option>' +
                '<option value="workgroup">Workgroups (todas las empresas)</option>' +
                '</select></div>' +
                '<div class="form-group"><label>Contenido enriquecido</label>' +
                '<div id="docEditToolbar" style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.5rem;">' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="bold"><strong>B</strong></button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="italic"><em>I</em></button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="underline"><u>U</u></button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="insertUnorderedList">Lista</button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="insertOrderedList">Numerada</button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="formatBlock" data-value="h2">Titulo</button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="formatBlock" data-value="p">Parrafo</button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="justifyLeft">Izq</button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="justifyCenter">Centro</button>' +
                '<button type="button" class="btn doc-toolbar-btn" data-cmd="justifyRight">Der</button>' +
                '<select class="doc-font-size" style="padding:0.25rem;border:1px solid #ccc;border-radius:4px;">' +
                '<option value="3">Tamano</option>' +
                '<option value="1">10px</option>' +
                '<option value="2">13px</option>' +
                '<option value="3">16px</option>' +
                '<option value="4">18px</option>' +
                '<option value="5">24px</option>' +
                '</select>' +
                '<input type="color" class="doc-color" value="#1f4e79" title="Color de texto" style="width:34px;height:34px;border:1px solid #ccc;border-radius:4px;padding:0;">' +
                '<button type="button" class="btn doc-link-btn">Enlace</button>' +
                '<button type="button" class="btn doc-unlink-btn">Quitar enlace</button>' +
                '</div>' +
                '<div id="doc_edit_editor" contenteditable="true" style="min-height:180px;border:1px solid #ccc;border-radius:6px;padding:0.75rem;background:#fff;"></div>' +
                '<textarea id="doc_edit_contenido_html" style="display:none;"></textarea>' +
                '</div>' +
                '<div style="display:flex;gap:0.5rem;justify-content:flex-end;">' +
                '<button type="button" id="docEditCancel" class="btn btn-secondary">Cancelar</button>' +
                '<button type="submit" class="btn btn-primary">Guardar cambios</button>' +
                '</div>' +
                '</form>' +
                '</div>';
            document.body.appendChild(modal);

            initRichEditor('docEditToolbar', 'doc_edit_editor', 'doc_edit_contenido_html');

            modal.addEventListener('click', function(ev){
                if (ev.target === modal) {
                    modal.style.display = 'none';
                }
            });

            document.getElementById('docEditCancel').addEventListener('click', function(){
                modal.style.display = 'none';
            });

            document.getElementById('docEditForm').addEventListener('submit', function(ev){
                ev.preventDefault();
                const id = document.getElementById('doc_edit_id').value;
                const fd = new FormData();
                fd.append('nombre', document.getElementById('doc_edit_nombre').value.trim());
                fd.append('area', document.getElementById('doc_edit_area').value.trim());
                fd.append('fecha', document.getElementById('doc_edit_fecha').value.trim());
                fd.append('visibilidad', document.getElementById('doc_edit_visibilidad').value);
                fd.append('contenido_html', document.getElementById('doc_edit_contenido_html').value.trim());
                fd.append('csrf_token', csrfToken);

                fetch('<?php echo BASE_URL; ?>?page=documentos&ajax=update&id=' + encodeURIComponent(id), { method: 'POST', body: fd }).then(function(resp){
                    return parseJsonSafe(resp);
                }).then(function(data){
                    if (data.success) {
                        modal.style.display = 'none';
                        loadDocumentos();
                    } else {
                        alert('Error: ' + (data.error || 'No se pudo actualizar el documento'));
                    }
                }).catch(function(err){
                    console.error(err);
                    alert('Error al actualizar el documento.');
                });
            });
        }

        document.getElementById('doc_edit_id').value = doc.id || '';
        document.getElementById('doc_edit_nombre').value = doc.nombre || '';
        document.getElementById('doc_edit_area').value = doc.area || '';
        document.getElementById('doc_edit_fecha').value = doc.fecha || '';
        document.getElementById('doc_edit_visibilidad').value = doc.visibilidad || 'empresa';
        document.getElementById('doc_edit_editor').innerHTML = doc.contenido_html || '';
        document.getElementById('doc_edit_contenido_html').value = doc.contenido_html || '';
        modal.style.display = 'flex';
    }

    document.addEventListener('click', function(e){
        const editBtn = e.target.closest('.doc-edit-btn');
        if (editBtn) {
            const docId = editBtn.getAttribute('data-doc-id');
            fetch('<?php echo BASE_URL; ?>?page=documentos&ajax=get&id=' + encodeURIComponent(docId) + '&_ts=' + Date.now(), { cache: 'no-store' }).then(function(resp){
                return parseJsonSafe(resp);
            }).then(function(data){
                if (data.success && data.documento) {
                    openEditDocumentoModal(data.documento);
                } else {
                    alert('Error: ' + (data.error || 'No se pudo cargar el documento'));
                }
            }).catch(function(err){
                console.error(err);
                alert('Error al cargar el documento.');
            });
        }

        const deleteBtn = e.target.closest('.doc-delete-btn');
        if (deleteBtn) {
            const docId = deleteBtn.getAttribute('data-doc-id');
            if (!confirm('¿Eliminar este documento?')) return;

            const fd = new FormData();
            fd.append('csrf_token', csrfToken);

            fetch('<?php echo BASE_URL; ?>?page=documentos&ajax=delete&id=' + encodeURIComponent(docId) + '&_ts=' + Date.now(), {
                method: 'POST',
                cache: 'no-store',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(resp){
                return parseJsonSafe(resp);
            }).then(function(data){
                if (data.success) {
                    const card = document.querySelector('.doc-item[data-doc-id="' + docId + '"]');
                    if (card) {
                        card.remove();
                    }
                    const stillItems = document.querySelectorAll('.doc-item');
                    if (!stillItems.length) {
                        const list = document.getElementById('homeDocumentosList');
                        if (list) list.innerHTML = '<div class="card">No hay documentos.</div>';
                    }
                    // Refresca desde backend para sincronizar estado final.
                    loadDocumentos();
                } else {
                    alert('Error: ' + (data.error || 'No se pudo eliminar el documento'));
                }
            }).catch(function(err){
                console.error(err);
                alert('Error al eliminar el documento.');
            });
        }
    });

    // ===== EVENTOS SECTION =====
    function loadEventos() {
        const eventosList = document.getElementById('homeEventosList');
        eventosList.innerHTML = '<div class="card" style="text-align:center;color:#999;">Cargando eventos...</div>';
        
        fetch('<?php echo BASE_URL; ?>?page=eventos&ajax=list').then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success && data.eventos) {
                renderEventos(data.eventos);
                markSectionAsSeen('eventos');
            } else {
                eventosList.innerHTML = '<div class="card">No hay eventos.</div>';
            }
        }).catch(function(err){
            console.error(err);
            eventosList.innerHTML = '<div class="card" style="color:#c33;">Error al cargar eventos.</div>';
        });
    }

    function renderEventos(eventos) {
        const eventosList = document.getElementById('homeEventosList');
        let html = '';
        
        if (eventos.length > 0) {
            eventos.forEach(function(e){
                html += '<div class="card evento-item" data-creator-id="'+(e.creado_por_id||0)+'" data-evento-id="'+(e.id||0)+'" style="margin-top:1rem;">' +
                        '<div style="font-weight:600; margin-bottom:6px;">'+escapeHtml(e.nombre)+'</div>' +
                        '<div style="font-size:0.85rem;color:#555;margin-bottom:8px;"><strong>Por:</strong> '+escapeHtml(e.creado_por_nombre||'Anónimo')+'</div>' +
                        '<div style="color:#444; margin-bottom:8px;">'+nl2br(escapeHtml(e.descripcion))+'</div>' +
                        '<div style="font-size:0.85rem;color:#666;margin-bottom:8px;"><strong>📅 Fecha:</strong> '+escapeHtml(e.fecha)+'</div>' +
                        (e.ubicacion ? '<div style="font-size:0.85rem;color:#666;margin-bottom:8px;"><strong>📍 Ubicación:</strong> '+escapeHtml(e.ubicacion)+'</div>' : '') +
                        '<div style="font-size:0.85rem;color:#999;">Creado: '+escapeHtml(e.fecha_creacion)+'</div>' +
                        '<div class="evento-actions crud-actions" style="display:'+(((e.creado_por_id||0) === currentUserId) ? 'flex' : 'none')+';margin-top:1rem;">' +
                        '<a href="javascript:;" class="btn btn-secondary btn-sm editEventoBtn" data-evento-id="'+(e.id||0)+'">Editar</a>' +
                        '<a href="javascript:;" class="btn btn-danger btn-sm deleteEventoBtn" data-evento-id="'+(e.id||0)+'">Eliminar</a>' +
                        '</div></div>';
            });
        } else {
            html = '<div class="card">No hay eventos.</div>';
        }
        
        eventosList.innerHTML = html;
    }

    // Form submit for creating eventos
    const eventoForm = document.getElementById('homeEventoForm');
    if (eventoForm) {
        eventoForm.addEventListener('submit', function(e){
            e.preventDefault();
            const fd = new FormData();
            fd.append('nombre', document.getElementById('home_evento_nombre').value);
            fd.append('descripcion', document.getElementById('home_evento_descripcion').value);
            fd.append('fecha', document.getElementById('home_evento_fecha').value);
            fd.append('ubicacion', document.getElementById('home_evento_ubicacion').value);
            fd.append('csrf_token', csrfToken);
            
            fetch('<?php echo BASE_URL; ?>?page=eventos', { method: 'POST', body: fd }).then(function(resp){
                if (!resp.ok) throw new Error('Error al crear evento');
                return resp.json();
            }).then(function(data){
                if (data.success) {
                    eventoForm.reset();
                    loadEventos();
                } else {
                    alert('Error: ' + (data.error || 'No se pudo crear el evento'));
                }
            }).catch(function(err){
                console.error(err);
                alert('Error al crear el evento.');
            });
        });
    }

    // Edit evento modal
    const editEventoModal = document.createElement('div');
    editEventoModal.id = 'editEventoModal';
    editEventoModal.style.cssText = 'display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;justify-content:center;align-items:center;';
    editEventoModal.innerHTML = '<div class="card" style="max-width:600px;width:90%;max-height:80vh;overflow-y:auto;">' +
        '<h3>Editar Evento</h3>' +
        '<form id="editEventoForm">' +
        '<input type="hidden" id="editEventoId" name="evento_id">' +
        '<div class="form-group"><label>Nombre</label><input type="text" id="editEventoNombre" name="nombre" required></div>' +
        '<div class="form-group"><label>Descripción</label><textarea id="editEventoDescripcion" name="descripcion" rows="4" required></textarea></div>' +
        '<div class="form-group"><label>Fecha</label><input type="datetime-local" id="editEventoFecha" name="fecha" required></div>' +
        '<div class="form-group"><label>Ubicación</label><input type="text" id="editEventoUbicacion" name="ubicacion"></div>' +
        '<button type="submit" class="btn btn-primary">Guardar</button>' +
        '<button type="button" class="btn btn-secondary" style="margin-left:0.5rem;">Cancelar</button>' +
        '</form></div>';
    document.body.appendChild(editEventoModal);
    
    const editEventoForm = document.getElementById('editEventoForm');
    const editEventoCancel = editEventoModal.querySelector('button[type="button"]');
    editEventoCancel.addEventListener('click', function(){
        editEventoModal.style.display = 'none';
    });

    // Edit evento handler
    document.addEventListener('click', function(e){
        if (e.target.classList.contains('editEventoBtn')) {
            const eventoId = e.target.getAttribute('data-evento-id');
            fetch('<?php echo BASE_URL; ?>?page=eventos&ajax=obtener&id=' + eventoId).then(function(resp){
                return resp.json();
            }).then(function(data){
                if (data.success) {
                    document.getElementById('editEventoId').value = data.evento.id;
                    document.getElementById('editEventoNombre').value = data.evento.nombre;
                    document.getElementById('editEventoDescripcion').value = data.evento.descripcion;
                    document.getElementById('editEventoFecha').value = data.evento.fecha.replace(' ','T');
                    document.getElementById('editEventoUbicacion').value = data.evento.ubicacion||'';
                    editEventoModal.style.display = 'flex';
                } else {
                    alert('Error al cargar el evento.');
                }
            }).catch(function(err){
                console.error(err);
                alert('Error al cargar el evento.');
            });
        }
        if (e.target.classList.contains('deleteEventoBtn')) {
            if (confirm('¿Eliminar este evento?')) {
                const eventoId = e.target.getAttribute('data-evento-id');
                const fd = new FormData();
                fd.append('csrf_token', csrfToken);
                fetch('<?php echo BASE_URL; ?>?page=eventos&action=eliminar&id=' + eventoId, { method: 'POST', body: fd }).then(function(resp){
                    return resp.json();
                }).then(function(data){
                    if (data.success) {
                        document.querySelector('[data-evento-id="' + eventoId + '"]').closest('.evento-item').remove();
                        alert('Evento eliminado.');
                    } else {
                        alert('Error al eliminar.');
                    }
                }).catch(function(err){
                    console.error(err);
                    alert('Error al eliminar.');
                });
            }
        }
    });

    editEventoForm.addEventListener('submit', function(e){
        e.preventDefault();
        const eventoId = document.getElementById('editEventoId').value;
        const fd = new FormData();
        fd.append('nombre', document.getElementById('editEventoNombre').value);
        fd.append('descripcion', document.getElementById('editEventoDescripcion').value);
        fd.append('fecha', document.getElementById('editEventoFecha').value);
        fd.append('ubicacion', document.getElementById('editEventoUbicacion').value);
        fd.append('csrf_token', csrfToken);
        
        fetch('<?php echo BASE_URL; ?>?page=eventos&action=editar&id=' + eventoId, { method: 'POST', body: fd }).then(function(resp){
            return resp.json();
        }).then(function(data){
            if (data.success) {
                editEventoModal.style.display = 'none';
                loadEventos();
                alert('Evento actualizado.');
            } else {
                alert('Error: ' + (data.error || 'No se pudo actualizar el evento'));
            }
        }).catch(function(err){
            console.error(err);
            alert('Error al actualizar.');
        });
    });
    // ===== FIN EVENTOS SECTION =====

    function escapeHtml(s){ return String(s).replace(/[&<>\"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[m]; }); }
    function escapeAttr(s){ return String(s).replace(/"/g, '&quot;'); }
    function nl2br(s){ return s.replace(/\n/g,'<br>'); }
})();
</script>
