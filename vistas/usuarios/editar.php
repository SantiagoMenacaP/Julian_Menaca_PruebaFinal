<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$documento = (int) ($fila['documento'] ?? 0);
$nombre = (string) ($fila['nombres_aprendiz'] ?? '');
$correo = (string) ($fila['correo_apre'] ?? '');
$telefono = (string) ($fila['tel_apre'] ?? '');
$estado = (string) ($fila['estado_apre'] ?? 'activo');
$ficha = (string) ($fila['ficha'] ?? '');
?>

<div class="page-header">
    <div>
        <h1>Editar usuario</h1>
        <p class="text-muted mb-0">Actualiza los datos del aprendiz seleccionado.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=usuarios_index" class="btn btn-outline-primary">Volver al listado</a>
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
                      action="index.php?action=usuarios_editar&documento=<?= $documento ?>"
                      data-loading>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="documento" class="form-label">Documento</label>
                            <input type="text"
                                   class="form-control"
                                   id="documento"
                                   value="<?= htmlspecialchars((string) $documento) ?>"
                                   readonly>
                            <div class="form-text">El documento no se puede modificar.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="nombres_aprendiz" class="form-label">Nombres del aprendiz</label>
                            <input type="text"
                                   class="form-control"
                                   id="nombres_aprendiz"
                                   name="nombres_aprendiz"
                                   value="<?= htmlspecialchars($nombre) ?>"
                                   maxlength="150"
                                   autocomplete="name"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="correo_apre" class="form-label">Correo electrónico</label>
                            <input type="email"
                                   class="form-control"
                                   id="correo_apre"
                                   name="correo_apre"
                                   value="<?= htmlspecialchars($correo) ?>"
                                   maxlength="120"
                                   autocomplete="email"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="tel_apre" class="form-label">Teléfono</label>
                            <input type="text"
                                   class="form-control"
                                   id="tel_apre"
                                   name="tel_apre"
                                   value="<?= htmlspecialchars($telefono) ?>"
                                   maxlength="20"
                                   autocomplete="tel"
                                   placeholder="Opcional">
                        </div>

                        <div class="col-md-6">
                            <label for="estado_apre" class="form-label">Estado</label>
                            <select class="form-select" id="estado_apre" name="estado_apre" required>
                                <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                                <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="ficha" class="form-label">Ficha de formación</label>
                            <select class="form-select" id="ficha" name="ficha">
                                <option value="">Sin ficha asignada</option>
                                <?php foreach ($formaciones as $formacion): ?>
                                <?php
                                    $detalles = array_filter([
                                        (string) ($formacion['nom_n_forma'] ?? ''),
                                        (string) ($formacion['jornada_forma'] ?? ''),
                                        (string) ($formacion['nom_ambiente'] ?? ''),
                                    ], static fn ($valor) => $valor !== '');
                                    $etiqueta = $formacion['ficha'] . ' — ' . $formacion['nom_forma'];
                                    if ($detalles) {
                                        $etiqueta .= ' (' . implode(' · ', $detalles) . ')';
                                    }
                                ?>
                                <option value="<?= (int) $formacion['ficha'] ?>"
                                    <?= $ficha === (string) $formacion['ficha'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($etiqueta) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">La ficha debe existir previamente en el sistema.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label">Nueva contraseña</label>
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   minlength="6"
                                   autocomplete="new-password"
                                   placeholder="Dejar en blanco para conservar la actual">
                            <div class="form-text">Mínimo 6 caracteres. Solo se cambia si escribes una nueva.</div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-success">Guardar cambios</button>
                        <a href="index.php?action=usuarios_index" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Información del usuario</div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="text-muted-soft small">Rol</div>
                    <strong>Aprendiz</strong>
                </div>

                <div class="mb-3">
                    <div class="text-muted-soft small">Estado actual</div>
                    <?php if ($estado === 'activo'): ?>
                    <span class="badge-estado estado-disponible">Activo</span>
                    <?php else: ?>
                    <span class="badge-estado estado-inactivo">Inactivo</span>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="text-muted-soft small">Ficha actual</div>
                    <?php if ($ficha !== ''): ?>
                    <strong><?= htmlspecialchars($ficha) ?></strong>
                    <?php else: ?>
                    <span class="text-muted-soft">Sin ficha asignada</span>
                    <?php endif; ?>
                </div>

                <hr>

                <p class="mb-0 text-muted-soft">
                    El rol no se modifica desde esta pantalla. Los usuarios se crean únicamente mediante la importación CSV.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
