<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WorkGroups - Plataforma Colaborativa Empresarial</title>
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
?>
<body class="<?php echo $bodyClass; ?>">
    <nav class="navbar">
        <div class="navbar-brand"><a href="<?php echo BASE_URL; ?>?page=inicio" style="color:inherit;text-decoration:none;">WorkGroups</a></div>
        <ul class="navbar-nav">
            <li><a href="<?php echo BASE_URL; ?>?page=inicio">Inicio</a></li>
            <?php if (!isset($_SESSION['usuario_id']) || (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'administrador')): ?>
                <li><a href="<?php echo BASE_URL; ?>?page=planes">Planes</a></li>
            <?php endif; ?>
            <?php if (!isset($_SESSION['usuario_id'])): ?>
                <li><a href="<?php echo BASE_URL; ?>?page=contacto">Contacto</a></li>
            <?php endif; ?>
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <li><a href="<?php echo BASE_URL; ?>?page=dashboard"><?php echo (($_SESSION['usuario_rol'] ?? '') === 'colaborador') ? 'Ajustes' : 'Dashboard'; ?></a></li>
                <li>
                    <form method="POST" action="<?php echo BASE_URL; ?>?page=logout" style="display:inline;">
                        <?php echo csrf_field(); ?>
                        <button type="submit" id="logoutLink" style="background:none;border:none;color:inherit;padding:0;cursor:pointer;font:inherit;">Cerrar Sesión <span class="logout-icon">⏻</span></button>
                    </form>
                </li>
            <?php else: ?>
                <li><a href="<?php echo BASE_URL; ?>?page=login">Iniciar Sesión</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <div class="container">
