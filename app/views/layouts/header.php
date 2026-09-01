<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WorkGroups - Plataforma Colaborativa Empresarial</title>
    <link rel="icon" type="image/png" href="<?php echo rtrim(BASE_URL, '/') . '/public/img/favicon.png'; ?>">
    <link rel="shortcut icon" href="<?php echo rtrim(BASE_URL, '/') . '/public/img/favicon.png'; ?>">
    <link rel="stylesheet" href="<?php echo rtrim(BASE_URL, '/') . '/public/css/style.css'; ?>">
</head>
<?php
// Determina clase de tema para el body: usar la sesión si está, si no fallback por defecto.
$bodyClass = '';
if (!empty($_SESSION['tema'])) {
    if ($_SESSION['tema'] === 'oscuro') $bodyClass = 'theme-dark';
} else {
    // No hay tema en sesión; usar claro por defecto.
    $bodyClass = '';
}
$activePalette = get_active_palette();
?>
<style>
    :root {
        --primary-color: <?php echo htmlspecialchars($activePalette['primary_color'] ?? '#313640'); ?>;
        --primary-hover: <?php echo htmlspecialchars($activePalette['primary_color'] ?? '#313640'); ?>;
        --secondary-color: <?php echo htmlspecialchars($activePalette['secondary_color'] ?? '#5B83A6'); ?>;
        --secondary-hover: <?php echo htmlspecialchars($activePalette['secondary_color'] ?? '#5B83A6'); ?>;
        --light-bg: <?php echo htmlspecialchars($activePalette['light_bg'] ?? '#BFBAB8'); ?>;
        --surface-color: <?php echo htmlspecialchars($activePalette['surface_color'] ?? '#F3F2F1'); ?>;
        --text-color: <?php echo htmlspecialchars($activePalette['text_color'] ?? '#0D0D0D'); ?>;
        --border-color: <?php echo htmlspecialchars($activePalette['border_color'] ?? '#8697A6'); ?>;
        --page-bg: <?php echo htmlspecialchars($activePalette['page_bg'] ?? '#FFFFFF'); ?>;
    }
    body {
        background-color: var(--page-bg);
    }
</style>
<script>
(function(){
    function applyPalette(palette) {
        if (!palette) return;
        var root = document.documentElement;
        var map = {
            '--primary-color': palette.primary_color || '#313640',
            '--primary-hover': palette.primary_color || '#313640',
            '--secondary-color': palette.secondary_color || '#5B83A6',
            '--secondary-hover': palette.secondary_color || '#5B83A6',
            '--light-bg': palette.light_bg || '#BFBAB8',
            '--surface-color': palette.surface_color || '#F3F2F1',
            '--text-color': palette.text_color || '#0D0D0D',
            '--border-color': palette.border_color || '#8697A6',
            '--page-bg': palette.page_bg || '#FFFFFF'
        };
        Object.keys(map).forEach(function(key) {
            root.style.setProperty(key, map[key]);
        });
        if (document.body) {
            document.body.style.backgroundColor = map['--page-bg'];
        }
    }

    function refreshPalette() {
        fetch('<?php echo BASE_URL; ?>?page=dashboard&ajax=palette&_ts=' + Date.now(), {
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(resp){
            if (!resp.ok) return null;
            return resp.json();
        }).then(function(data){
            if (data && data.success && data.palette) {
                applyPalette(data.palette);
            }
        }).catch(function(){
            // Silenciar error de polling de paleta.
        });
    }

    refreshPalette();
    setInterval(refreshPalette, 5000);
})();
</script>
<body class="<?php echo $bodyClass; ?>">
    <nav class="navbar">
        <div class="navbar-brand"><a href="<?php echo BASE_URL; ?>?page=inicio" style="color:inherit;text-decoration:none;">WorkGroups</a></div>
        <ul class="navbar-nav navbar-nav-center">
            <li><a href="<?php echo BASE_URL; ?>?page=inicio">Inicio</a></li>
            <?php if (!isset($_SESSION['usuario_id']) || (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'administrador')): ?>
                <li><a href="<?php echo BASE_URL; ?>?page=planes">Planes</a></li>
            <?php endif; ?>
            <?php if (!isset($_SESSION['usuario_id'])): ?>
                <li><a href="<?php echo BASE_URL; ?>?page=contacto">Contacto</a></li>
                <li><a class="nav-login-pill" href="<?php echo BASE_URL; ?>?page=login">Iniciar Sesión</a></li>
            <?php else: ?>
                <li><a href="<?php echo BASE_URL; ?>?page=dashboard"><?php echo (($_SESSION['usuario_rol'] ?? '') === 'colaborador') ? 'Ajustes' : 'Dashboard'; ?></a></li>
            <?php endif; ?>
        </ul>
        <div class="navbar-end">
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>?page=logout" style="display:inline;">
                    <?php echo csrf_field(); ?>
                    <button type="submit" id="logoutLink" class="logout-icon-btn" title="Cerrar sesión" aria-label="Cerrar sesión"><span class="logout-icon">⏻</span></button>
                </form>
            <?php endif; ?>
        </div>
    </nav>
    
    <div class="container">
