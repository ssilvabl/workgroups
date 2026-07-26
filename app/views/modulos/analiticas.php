<?php require_once dirname(__DIR__) . '/layouts/header.php'; ?>

<h2>Analíticas</h2>

<div class="grid">
    <div class="card">
        <div class="card-title">Empleados</div>
        <p><?php echo (int)$empleados; ?></p>
    </div>
    <div class="card">
        <div class="card-title">Eventos</div>
        <p><?php echo (int)$eventos; ?></p>
    </div>
    <div class="card">
        <div class="card-title">Documentos</div>
        <p><?php echo (int)$documentos; ?></p>
    </div>
    <div class="card">
        <div class="card-title">Mensajes</div>
        <p><?php echo (int)$mensajes; ?></p>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
