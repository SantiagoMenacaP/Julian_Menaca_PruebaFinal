<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$serial = $_POST['serial_pc'] ?? '';
$idTipo = (string) ($_POST['id_tipo_pc'] ?? '');
$marca = $_POST['marca_pc'] ?? '';
$modelo = $_POST['model_pc'] ?? '';
$idAmbiente = (string) ($_POST['id_ambiente'] ?? '');
$estado = $_POST['estado_pc'] ?? 'disponible';
?>

<div class="page-header">
    <div>
        <h1>Crear equipo</h1>
        <p class="text-muted mb-0">Registra un nuevo equipo para asignarlo posteriormente a un préstamo.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=equipos_index" class="btn btn-outline-primary">Volver al listado</a>
        <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
    </div>
</div>

<?php if (!empty($error)): ?>
<div class="alert alert-danger" role="alert">
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-4">
                <form method="post" action="index.php?action=equipos_crear" data-loading>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="serial_pc" class="form-label">Serial</label>
                            <input type="text"
                                   class="form-control"
                                   id="serial_pc"
                                   name="serial_pc"
                                   value="<?= htmlspecialchars((string) $serial) ?>"
                                   maxlength="100"
                                   autocomplete="off"
                                   placeholder="Ej. PC-001"
                                   required
                                   autofocus>
                        </div>

                        <div class="col-md-6">
                            <label for="id_tipo_pc" class="form-label">Tipo de PC</label>
                            <select class="form-select" id="id_tipo_pc" name="id_tipo_pc" required>
                                <option value="">Selecciona un tipo</option>
                                <?php foreach ($tipos_pc as $tipo): ?>
                                <option value="<?= (int) $tipo['id_tipo_pc'] ?>"
                                    <?= $idTipo === (string) $tipo['id_tipo_pc'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tipo['nom_tipo_pc']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="marca_pc" class="form-label">Marca</label>
                            <input type="text"
                                   class="form-control"
                                   id="marca_pc"
                                   name="marca_pc"
                                   value="<?= htmlspecialchars((string) $marca) ?>"
                                   maxlength="100"
                                   placeholder="Ej. Lenovo"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="model_pc" class="form-label">Modelo</label>
                            <input type="text"
                                   class="form-control"
                                   id="model_pc"
                                   name="model_pc"
                                   value="<?= htmlspecialchars((string) $modelo) ?>"
                                   maxlength="100"
                                   placeholder="Ej. ThinkPad E14"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="id_ambiente" class="form-label">Ambiente</label>
                            <select class="form-select" id="id_ambiente" name="id_ambiente" required>
                                <option value="">Selecciona un ambiente</option>
                                <?php foreach ($ambientes as $ambiente): ?>
                                <option value="<?= (int) $ambiente['id_ambiente'] ?>"
                                    <?= $idAmbiente === (string) $ambiente['id_ambiente'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ambiente['nom_ambiente']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="estado_pc" class="form-label">Estado inicial</label>
                            <select class="form-select" id="estado_pc" name="estado_pc" required>
                                <option value="disponible" <?= $estado === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                                <option value="mantenimiento" <?= $estado === 'mantenimiento' ? 'selected' : '' ?>>Mantenimiento</option>
                            </select>
                            <div class="form-text">El estado <strong>prestado</strong> se asigna automáticamente al solicitar un préstamo.</div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-success">Guardar equipo</button>
                        <a href="index.php?action=equipos_index" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Consideraciones</div>
            <div class="card-body">
                <ul class="mb-0 ps-3">
                    <li class="mb-2">El serial debe ser único.</li>
                    <li class="mb-2">Solo se permiten los tipos Portátil, Escritorio y Todo en uno.</li>
                    <li class="mb-2">Un equipo en mantenimiento no se asigna automáticamente.</li>
                    <li>Un equipo prestado solo vuelve a estar disponible cuando se devuelve.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
