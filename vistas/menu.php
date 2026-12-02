<?php require_once __DIR__ . '/header.php'; ?>
<div class="text-center mb-4">
    <h1>Menú Principal</h1>
    <p class="text-muted">Selecciona una opción</p>
</div>

<div class="row g-3 justify-content-center">
    <div class="col-md-3">
        <a href="index.php?action=prestamos_index" class="btn btn-primary w-100 py-3">Préstamos</a>
    </div>
    <div class="col-md-3">
        <a href="index.php?action=equipos_index" class="btn btn-primary w-100 py-3">Equipos</a>
    </div>
    <div class="col-md-3">
        <a href="index.php?action=usuarios_index" class="btn btn-primary w-100 py-3">Usuarios</a>
    </div>
    <div class="col-md-3">
        <a href="index.php?action=prestamos_solicitar" class="btn btn-success w-100 py-3">Solicitar préstamo</a>
    </div>
    <div class="col-md-3">
        <a href="index.php?action=prestamos_devolver" class="btn btn-warning w-100 py-3">Devolver préstamo</a>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
