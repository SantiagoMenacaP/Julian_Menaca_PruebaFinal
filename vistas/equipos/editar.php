<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$serial = (string) ($equipo['serial_pc'] ?? '');
$idTipo = (string) ($equipo['id_tipo_pc'] ?? '');
$marca = (string) ($equipo['marca_pc'] ?? '');
$modelo = (string) ($equipo['model_pc'] ?? '');
$idAmbiente = (string) ($equipo['id_ambiente'] ?? '');
$estadoActual = (string) ($equipo['estado_pc'] ?? 'disponible');
?>

<div class="page-header">
    <div>
        <h1>Editar equipo</h1>
        <p class="text-muted mb-0">Actualiza los datos del equipo seleccionado.</p>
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
                <form method="post"
                      action="index.php?action=equipos_editar&serial=<?= rawurlencode($serial) ?>"
                      data-loading>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="serial_pc" class="form-label">Serial</label>
                            <input type="text"
                                   class="form-control"
                                   id="serial_pc"
                                   value="<?= htmlspecialchars($serial) ?>"
                                   readonly>
                            <div class="form-text">El serial no se puede modificar.</div>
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
                                   value="<?= htmlspecialchars($marca) ?>"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="model_pc" class="form-label">Modelo</label>
                            <input type="text"
                                   class="form-control"
                                   id="model_pc"
                                   name="model_pc"
                                   value="<?= htmlspecialchars($modelo) ?>"
                                   maxlength="100"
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
                            <label for="estado_pc" class="form-label">Estado</label>
                            <?php if ($estadoBloqueado): ?>
                            <input type="text"
                                   class="form-control"
                                   id="estado_pc"
                                   value="<?= htmlspecialchars(ucfirst($estadoActual)) ?>"
                                   readonly>
                            <input type="hidden" name="estado_pc" value="<?= htmlspecialchars($estadoActual) ?>">
                            <div class="form-text">
                                El estado <strong>prestado</strong> se controla automáticamente y no se puede cambiar manualmente.
                            </div>
                            <?php else: ?>
                            <select class="form-select" id="estado_pc" name="estado_pc" required>
                                <option value="disponible" <?= $estadoActual === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                                <option value="mantenimiento" <?= $estadoActual === 'mantenimiento' ? 'selected' : '' ?>>Mantenimiento</option>
                            </select>
                            <div class="form-text">El estado <strong>prestado</strong> se asigna automáticamente.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-success">Guardar cambios</button>
                        <a href="index.php?action=equipos_index" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Estado del equipo</div>
            <div class="card-body">
                <span class="badge-estado estado-<?= htmlspecialchars($estadoActual) ?>">
                    <?= htmlspecialchars(ucfirst($estadoActual)) ?>
                </span>
                <p class="mt-3 mb-0 text-muted-soft">
                    <?php if ($estadoBloqueado): ?>
                    Este equipo está asociado a un préstamo activo. Para cambiar su estado, primero debe registrarse la devolución.
                    <?php else: ?>
                    Los estados manuales permitidos son disponible y mantenimiento.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
