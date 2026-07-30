<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Mensajería Interna</h2>

<?php if (!empty($_SESSION['mensaje'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['mensaje']); unset($_SESSION['mensaje']); ?></div>
<?php endif; ?>

<?php if (!empty($createGroupError)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($createGroupError); ?></div>
<?php endif; ?>

<div class="social-shell">
    <aside class="social-sidebar card">
        <h3>Grupos</h3>
        <ul class="social-list">
            <?php foreach (($grupos ?? []) as $grupo): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>?page=mensajes&action=grupo&id=<?php echo (int)$grupo['id']; ?>">
                        <strong><?php echo htmlspecialchars($grupo['nombre']); ?></strong>
                        <span><?php echo (int)($grupo['miembros'] ?? 0); ?> miembros</span>
                    </a>
                </li>
            <?php endforeach; ?>
            <?php if (empty($grupos ?? [])): ?>
                <li>No hay grupos disponibles.</li>
            <?php endif; ?>
        </ul>

        <h3 style="margin-top: 1.5rem;">Crear grupo</h3>
        <form method="POST" action="<?php echo BASE_URL; ?>?page=mensajes&action=crear_grupo">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label>Nombre del grupo</label>
                <input type="text" name="group_nombre" required>
            </div>
            <div class="form-group">
                <label>Descripción</label>
                <textarea name="group_descripcion"></textarea>
            </div>
            <div class="form-group">
                <label>Miembros</label>
                <select name="group_miembros[]" multiple size="6">
                    <?php foreach (($usuarios ?? []) as $usuario): ?>
                        <option value="<?php echo (int)$usuario['id']; ?>"><?php echo htmlspecialchars($usuario['nombre_completo'] . ' (' . $usuario['correo'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Crear grupo</button>
        </form>

        <h3 style="margin-top: 1.5rem;">Chats privados</h3>
        <div class="form-group">
            <input type="search" id="userSearch" placeholder="Buscar usuarios o chats..." style="width:100%; padding:6px;" />
        </div>
        <ul class="social-list" id="privateList">
            <?php if (!empty($privados ?? [])): ?>
                <?php foreach (($privados ?? []) as $privado): ?>
                    <li>
                        <a href="<?php echo BASE_URL; ?>?page=mensajes&action=chat&chat_key=<?php echo urlencode($privado['chat_key']); ?>">
                            <strong><?php echo htmlspecialchars($privado['nombre']); ?></strong>
                            <span>Chat privado</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li id="noPrivate">No hay chats privados recientes.</li>
            <?php endif; ?>
        </ul>
    </aside>

    <section class="social-main card">
        <div class="social-header">
            <div>
                <h3><?php echo htmlspecialchars($chatLabel ?? 'General'); ?></h3>
                <?php if (!empty($grupo) && !empty($members)): ?>
                    <small>Miembros: <?php echo implode(', ', array_map('htmlspecialchars', array_column($members, 'nombre_completo'))); ?></small>
                <?php endif; ?>
            </div>
            <span>En tiempo real</span>
        </div>

        <div class="social-feed" id="chatFeed">
            <?php foreach (($mensajes ?? []) as $mensaje): ?>
                <?php $isMe = (isset($mensaje['usuario_id']) && $mensaje['usuario_id'] == ($_SESSION['usuario_id'] ?? 0)); ?>
                <article class="social-post <?php echo $isMe ? 'me' : 'them'; ?>" style="display:flex; justify-content:<?php echo $isMe ? 'flex-end' : 'flex-start'; ?>; margin-bottom:10px;">
                    <div style="max-width:80%;">
                        <strong><?php echo htmlspecialchars($mensaje['usuario']); ?></strong>
                        <p style="background:<?php echo $isMe ? '#dcf8c6' : '#f1f0f0'; ?>; padding:8px; border-radius:8px; margin:6px 0;">
                            <?php echo nl2br(htmlspecialchars($mensaje['contenido'])); ?>
                        </p>
                        <small><?php echo htmlspecialchars($mensaje['fecha_creacion'] ?? ''); ?></small>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <form method="POST" action="<?php echo BASE_URL; ?>?page=mensajes&action=enviar" class="social-form" id="chatForm" style="display:flex; gap:8px; align-items:center; margin-top:1rem;">
            <?php echo csrf_field(); ?>
            <input type="text" name="contenido" id="contenidoInput" placeholder="Escribe un mensaje..." required style="flex:1; padding:8px;">
            <input type="hidden" name="chat_type" value="<?php echo htmlspecialchars(($accion ?? '') === 'grupo' ? 'group' : ((($accion ?? '') === 'chat') ? 'private' : 'general')); ?>">
            <input type="hidden" name="chat_id" value="<?php echo htmlspecialchars($grupo['id'] ?? 0); ?>">
            <input type="hidden" name="chat_key" value="<?php echo htmlspecialchars($chatKey ?? ''); ?>">
            <input type="hidden" name="destino_id" id="destinoId" value="<?php echo htmlspecialchars($selectedPrivatePartnerId ?? 0); ?>">
            <button type="submit" class="btn btn-primary">Enviar</button>
        </form>

        <div id="chatStatus" class="alert alert-info" style="display:none; margin-top:1rem;"></div>
    </section>
</div>

<script>
(function() {
    const form = document.getElementById('chatForm');
    const feed = document.getElementById('chatFeed');
    const status = document.getElementById('chatStatus');
    const userSearch = document.getElementById('userSearch');
    const privateList = document.getElementById('privateList');

    let searchTimeout = null;
    if (userSearch) {
        userSearch.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const q = userSearch.value.trim();
            searchTimeout = setTimeout(() => {
                fetch('<?php echo BASE_URL; ?>?page=mensajes&ajax=users&q=' + encodeURIComponent(q))
                    .then(r => r.json())
                    .then(list => {
                        // Render results as private chat items
                        privateList.innerHTML = '';
                        if (!list || list.length === 0) {
                            privateList.innerHTML = '<li>No se encontraron usuarios.</li>';
                            return;
                        }
                        list.forEach(u => {
                            const li = document.createElement('li');
                            const a = document.createElement('a');
                            const strong = document.createElement('strong');
                            const span = document.createElement('span');
                            const ids = [<?php echo (int)($_SESSION['usuario_id'] ?? 0); ?>, u.id].sort((a,b)=>a-b).join('-');
                            a.href = '<?php echo BASE_URL; ?>?page=mensajes&action=chat&chat_key=' + encodeURIComponent(ids);
                            strong.textContent = u.nombre_completo || u.correo || 'Usuario';
                            span.style.marginLeft = '8px';
                            span.style.color = '#666';
                            span.textContent = u.correo || '';
                            a.appendChild(strong);
                            a.appendChild(span);
                            li.appendChild(a);
                            privateList.appendChild(li);
                        });
                    }).catch(()=>{
                        privateList.innerHTML = '<li>Error al buscar usuarios.</li>';
                    });
            }, 300);
        });
    }

    function showStatus(message, success) {
        status.textContent = message;
        status.className = 'alert ' + (success ? 'alert-success' : 'alert-danger');
        status.style.display = 'block';
        setTimeout(() => { status.style.display = 'none'; }, 4000);
    }

    form.addEventListener('submit', function(event) {
        event.preventDefault();
        const formData = new FormData(form);
        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        }).then(response => response.json()).then(data => {
            if (data.success) {
                const article = document.createElement('article');
                article.className = 'social-post me';
                article.style.display = 'flex';
                article.style.justifyContent = 'flex-end';
                article.style.marginBottom = '10px';
                const inner = document.createElement('div');
                const author = document.createElement('strong');
                const message = document.createElement('p');
                const timestamp = document.createElement('small');
                inner.style.maxWidth = '80%';
                author.textContent = data.usuario || 'Usuario';
                message.style.background = '#dcf8c6';
                message.style.padding = '8px';
                message.style.borderRadius = '8px';
                message.style.margin = '6px 0';
                message.innerHTML = data.contenido || '';
                timestamp.textContent = data.fecha || '';
                inner.appendChild(author);
                inner.appendChild(message);
                inner.appendChild(timestamp);
                article.appendChild(inner);
                feed.appendChild(article);
                form.reset();
                showStatus('Mensaje enviado correctamente.', true);
                feed.scrollTop = feed.scrollHeight;
            } else {
                showStatus('No se pudo enviar el mensaje. Intenta de nuevo.', false);
            }
        }).catch(() => {
            showStatus('Error de red. Intenta nuevamente.', false);
        });
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
