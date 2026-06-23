<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WorkGroups - Plataforma Colaborativa Empresarial</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">WorkGroups</div>
        <ul class="navbar-nav">
            <li><a href="<?php echo BASE_URL; ?>?page=inicio">Inicio</a></li>
            <li><a href="<?php echo BASE_URL; ?>?page=planes">Planes</a></li>
            <li><a href="<?php echo BASE_URL; ?>?page=contacto">Contacto</a></li>
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <li><a href="<?php echo BASE_URL; ?>?page=dashboard">Dashboard</a></li>
                <li><a href="<?php echo BASE_URL; ?>?page=logout">Cerrar Sesión</a></li>
            <?php else: ?>
                <li><a href="<?php echo BASE_URL; ?>?page=login">Iniciar Sesión</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <div class="container">
