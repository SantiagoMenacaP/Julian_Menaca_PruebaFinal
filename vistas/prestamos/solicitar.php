<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$documento = $documento ?? '';
$horas = $_POST['horas_soli'] ?? '';
$turno = (string) ($_POST['turno'] ?? '');
?>

<div class="page-header">
    <div>
        <h1>Solicitar préstamo</h1>
        <p class="text-muted mb-0">Ingresa el documento del aprendiz y las horas requeridas.</p>
    </div>
    <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
</div>

<?php if (!empty($error)): ?>
<div class="alert alert-danger alert-auto" role="alert">
    <?= htmlspecialchars($error) ?>
</div>
<?php elseif (isset($_GET['ok']) && $_GET['ok'] === '1'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Préstamo solicitado correctamente. El equipo quedó pendiente de aprobación.
</div>
<?php elseif (isset($_GET['ok']) && $_GET['ok'] === '4'): ?>
<div class="alert alert-warning alert-auto" role="alert">
    No hay equipos disponibles en este momento. El aprendiz quedó registrado en la cola de espera.
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body p-4">
                <form method="post" action="index.php?action=prestamos_solicitar_post" data-loading>
                    <div class="mb-3">
                        <label for="documento" class="form-label">Documento del aprendiz</label>
                        <input type="text"
                               class="form-control"
                               id="documento"
                               name="documento"
                               value="<?= htmlspecialchars((string) $documento) ?>"
                               inputmode="numeric"
                               pattern="[0-9]+"
                               autocomplete="off"
                               placeholder="Ej. 1105465659"
                               required
                               autofocus>
                        <div class="form-text">El usuario debe existir, estar activo y tener el rol de aprendiz.</div>
                    </div>

                    <div class="mb-3">
                        <label for="horas_soli" class="form-label">Horas solicitadas</label>
                        <input type="number"
                               class="form-control"
                               id="horas_soli"
                               name="horas_soli"
                               value="<?= htmlspecialchars((string) $horas) ?>"
                               min="1"
                               step="1"
                               placeholder="Ej. 2"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="turno" class="form-label">Turno <span class="text-muted-soft">(opcional)</span></label>
                        <select class="form-select" id="turno" name="turno">
                            <option value="">Sin turno</option>
                            <option value="1" <?= $turno === '1' ? 'selected' : '' ?>>Mañana</option>
                            <option value="2" <?= $turno === '2' ? 'selected' : '' ?>>Tarde</option>
                            <option value="3" <?= $turno === '3' ? 'selected' : '' ?>>Noche</option>
                        </select>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-success">
                            Solicitar préstamo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Cómo funciona</div>
            <div class="card-body">
                <ol class="mb-3 ps-3">
                    <li class="mb-2">Se valida el documento y que el aprendiz esté activo.</li>
                    <li class="mb-2">Se asigna automáticamente un equipo disponible.</li>
                    <li class="mb-2">Si no hay equipos disponibles, el aprendiz entra a la cola de espera.</li>
                    <li>El préstamo queda pendiente hasta que se apruebe o rechace desde el listado de préstamos.</li>
                </ol>
                <p class="mb-0 text-muted-soft">
                    La aprobación o el rechazo se notificará al correo registrado del aprendiz.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
