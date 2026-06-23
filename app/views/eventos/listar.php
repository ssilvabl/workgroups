<?php include '../app/views/layouts/header.php'; ?>

<h2>Eventos Empresariales</h2>

<a href="<?php echo BASE_URL; ?>?page=eventos&action=crear" class="btn btn-primary" style="margin-bottom: 1.5rem;">+ Nuevo Evento</a>

<div class="grid">
    <div class="card">
        <div class="card-title">Capacitación de Seguridad</div>
        <p><strong>Fecha:</strong> 15 de Junio</p>
        <p><strong>Ubicación:</strong> Sala Principal</p>
        <p>Recuerden asistir a la capacitación de seguridad informática.</p>
    </div>
    <div class="card">
        <div class="card-title">Integración Empresarial</div>
        <p><strong>Fecha:</strong> 22 de Junio</p>
        <p><strong>Ubicación:</strong> Zona Social</p>
        <p>Evento de integración para todos los colaboradores.</p>
    </div>
    <div class="card">
        <div class="card-title">Reunión General</div>
        <p><strong>Fecha:</strong> 30 de Junio</p>
        <p><strong>Ubicación:</strong> Virtual</p>
        <p>Reunión general de la empresa con todos los departamentos.</p>
    </div>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
