<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$ok = $_GET['ok'] ?? '';
?>

<div class="page-header">
    <div>
        <h1>Devolver préstamo</h1>
        <p class="text-muted mb-0">Busca un aprendiz por documento para consultar sus préstamos aprobados.</p>
    </div>
    <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
</div>

<?php if ($error !== null): ?>
<div class="alert alert-danger alert-auto" role="alert">
    <?= htmlspecialchars($error) ?>
</div>
<?php elseif ($ok === '0'): ?>
<div class="alert alert-danger alert-auto" role="alert">
    No se pudo registrar la devolución. Verifica el documento y vuelve a intentarlo.
</div>
<?php elseif ($ok === '5'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Préstamo devuelto correctamente. El equipo volvió a estar disponible.
    Si la devolución fue posterior a la fecha límite, se generó la multa automática.
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body p-4">
        <form method="get" action="index.php" class="row g-3 align-items-end" data-loading>
            <input type="hidden" name="action" value="prestamos_devolver">

            <div class="col-12 col-md-6">
                <label for="documento" class="form-label">Documento del aprendiz</label>
                <input type="text"
                       class="form-control"
                       id="documento"
                       name="documento"
                       value="<?= htmlspecialchars((string) $documentoRaw) ?>"
                       inputmode="numeric"
                       pattern="[0-9]+"
                       autocomplete="off"
                       placeholder="Ej. 1105465659"
                       required>
            </div>

            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-primary">
                    Buscar préstamos
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($usuario): ?>
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-muted-soft small">Aprendiz</div>
            <strong class="fs-5"><?= htmlspecialchars($usuario['nombres_aprendiz']) ?></strong>
            <div class="text-muted-soft small">
                Documento: <?= htmlspecialchars((string) $usuario['documento']) ?>
                &nbsp;|&nbsp; Correo: <?= htmlspecialchars($usuario['correo_apre']) ?>
            </div>
            <div class="text-muted-soft small">
                Ficha: <?= htmlspecialchars((string) ($usuario['ficha'] ?? 'Sin ficha')) ?>
                &nbsp;|&nbsp; Formación: <?= htmlspecialchars($usuario['formacion'] ?? 'Sin formación') ?>
            </div>
        </div>
        <span class="badge-estado <?= $usuario['estado_apre'] === 'activo' ? 'estado-disponible' : 'estado-inactivo' ?>">
            <?= htmlspecialchars(ucfirst((string) $usuario['estado_apre'])) ?>
        </span>
    </div>
</div>
<?php endif; ?>

<?php if (!$busquedaSolicitada): ?>
<div class="empty-state">
    <h2 class="h5 mb-2">Consulta los préstamos de un aprendiz</h2>
    <p class="mb-0">Ingresa el número de documento y presiona <strong>Buscar préstamos</strong>.</p>
</div>
<?php elseif ($usuario && empty($prestamos)): ?>
<div class="empty-state">
    <h2 class="h5 mb-2">Sin préstamos pendientes de devolución</h2>
    <p class="mb-0">Este aprendiz no tiene préstamos aprobados pendientes de devolución.</p>
</div>
<?php elseif ($usuario): ?>
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Préstamos aprobados pendientes de devolución</span>
        <span class="text-muted-soft small"><?= count($prestamos) ?> préstamo(s)</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Préstamo</th>
                    <th>Equipo</th>
                    <th>Fecha de préstamo</th>
                    <th>Fecha límite</th>
                    <th class="text-end">Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prestamos as $prestamo): ?>
                <?php
                    $fechaLimite = strtotime((string) $prestamo['fecha_limite']);
                    $vencido = $fechaLimite !== false && $fechaLimite < time();
                    $fechaPrestamo = !empty($prestamo['fecha_prestamo'])
                        ? date('d/m/Y H:i', strtotime((string) $prestamo['fecha_prestamo']))
                        : '—';
                    $fechaLimiteTexto = $fechaLimite !== false
                        ? date('d/m/Y H:i', $fechaLimite)
                        : '—';
                ?>
                <tr>
                    <td>
                        <strong>#<?= (int) $prestamo['id_prestamo'] ?></strong>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($prestamo['serial_pc']) ?></strong>
                        <div class="text-muted-soft small">
                            <?= htmlspecialchars(trim(($prestamo['marca_pc'] ?? '') . ' ' . ($prestamo['model_pc'] ?? ''))) ?>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($fechaPrestamo) ?></td>
                    <td>
                        <span class="<?= $vencido ? 'text-danger fw-semibold' : '' ?>">
                            <?= htmlspecialchars($fechaLimiteTexto) ?>
                        </span>
                        <?php if ($vencido): ?>
                        <div class="mt-1">
                            <span class="badge-estado estado-rechazado">Vencido</span>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <form method="post" action="index.php?action=prestamos_devolver_post" class="d-inline" data-loading>
                            <input type="hidden" name="id" value="<?= (int) $prestamo['id_prestamo'] ?>">
                            <input type="hidden" name="documento" value="<?= (int) $usuario['documento'] ?>">
                            <button type="submit"
                                    class="btn btn-warning btn-sm"
                                    data-confirm="¿Confirmas la devolución del equipo <?= htmlspecialchars($prestamo['serial_pc']) ?>?">
                                Devolver préstamo
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../footer.php'; ?>
