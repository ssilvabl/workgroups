<?php include '../app/views/layouts/header.php'; ?>

<h2>Mensajería Interna</h2>

<div style="display: grid; grid-template-columns: 300px 1fr; gap: 2rem; margin-bottom: 2rem;">
    <div class="card" style="padding: 0; height: fit-content;">
        <div style="padding: 1.5rem;">
            <h3 style="margin-bottom: 1rem;">Buscar colaborador</h3>
            <input type="text" placeholder="Buscar usuario..." style="width: 100%; margin-bottom: 1rem;">
            <ul style="list-style: none;">
                <li style="padding: 0.5rem; cursor: pointer; border-radius: 4px;">Juan Pérez</li>
                <li style="padding: 0.5rem; cursor: pointer; border-radius: 4px;">Laura Gómez</li>
                <li style="padding: 0.5rem; cursor: pointer; border-radius: 4px;">Andrea Ruiz</li>
                <li style="padding: 0.5rem; cursor: pointer; border-radius: 4px;">Carlos Martínez</li>
            </ul>
            <h3 style="margin-top: 2rem; margin-bottom: 1rem;">Canales Grupales</h3>
            <ul style="list-style: none;">
                <li style="padding: 0.5rem; cursor: pointer;">Marketing</li>
                <li style="padding: 0.5rem; cursor: pointer;">Recursos Humanos</li>
                <li style="padding: 0.5rem; cursor: pointer;">Tecnología</li>
                <li style="padding: 0.5rem; cursor: pointer;">Diseño</li>
            </ul>
        </div>
    </div>
    
    <div>
        <div class="card" style="background: white; padding: 1.5rem;">
            <h3>Canal General</h3>
            <div style="max-height: 300px; overflow-y: auto; margin-bottom: 1rem;">
                <div style="margin-bottom: 1rem;">
                    <strong>Juan:</strong>
                    <p>¿Quién asistirá a la capacitación de mañana?</p>
                </div>
                <div>
                    <strong>Andrea:</strong>
                    <p>Yo asistiré de manera virtual.</p>
                </div>
            </div>
            <form method="POST">
                <input type="text" name="mensaje" placeholder="Escribe un mensaje..." style="width: 100%; padding: 0.75rem; margin-bottom: 0.5rem;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">Enviar</button>
            </form>
        </div>
    </div>
</div>

<?php include '../app/views/layouts/footer.php'; ?>
