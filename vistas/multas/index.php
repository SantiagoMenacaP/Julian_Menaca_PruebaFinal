<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$multas = $multas ?? [];
$usuario = $usuario ?? null;
$total = (float) ($total ?? 0);
$totalRegistros = count($multas);
$totalHorasNormales = 0;
$totalHorasFds = 0;

foreach ($multas as $multa) {
    $totalHorasNormales += (int) $multa['h_normales'];
    $totalHorasFds += (int) $multa['h_fds'];
}
?>

<div class="page-header">
    <div>
        <h1><?= $usuario ? 'Multas del aprendiz' : 'Multas' ?></h1>
        <p class="text-muted mb-0">
            <?php if ($usuario): ?>
            <?= htmlspecialchars($usuario['nombres_aprendiz']) ?> · Documento <?= htmlspecialchars((string) $usuario['documento']) ?>
            <?php else: ?>
            Consulta las multas generadas por devoluciones tardías.
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=usuarios_index" class="btn btn-outline-primary">Volver a usuarios</a>
        <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
    </div>
</div>

<?php if ($usuario): ?>
<div class="alert alert-info" role="alert">
    Mostrando únicamente las multas asociadas al documento <?= htmlspecialchars((string) $usuario['documento']) ?>.
</div>
<?php endif; ?>

<div class="alert alert-secondary" role="alert">
    Regla de cálculo: se cobra cada hora iniciada después de la fecha límite. Horas de lunes a viernes: $20.000. Horas de sábado y domingo: $10.000.
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted-soft small">Total multado</div>
                <div class="h3 mb-0 text-danger">
                    $ <?= htmlspecialchars(number_format($total, 0, ',', '.')) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted-soft small">Multas registradas</div>
                <div class="h3 mb-0"><?= $totalRegistros ?></div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted-soft small">Horas acumuladas</div>
                <div class="h5 mb-1"><?= $totalHorasNormales ?> h normales</div>
                <div class="text-muted-soft small"><?= $totalHorasFds ?> h de fin de semana</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><?= $usuario ? 'Detalle de multas del aprendiz' : 'Detalle de multas' ?></span>
        <span class="text-muted-soft small"><?= $totalRegistros ?> registro(s)</span>
    </div>

    <?php if (empty($multas)): ?>
    <div class="empty-state m-3">
        <h2 class="h5 mb-2">No hay multas registradas</h2>
        <p class="mb-0">
            <?php if ($usuario): ?>
            Este aprendiz no tiene multas asociadas.
            <?php else: ?>
            Las multas aparecerán cuando se devuelva un equipo después de la fecha límite.
            <?php endif; ?>
        </p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Multa</th>
                    <th>Aprendiz</th>
                    <th>Préstamo</th>
                    <th>Equipo</th>
                    <th>Horas</th>
                    <th>Total</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($multas as $multa): ?>
                <?php
                    $nombre = (string) ($multa['nombres_aprendiz'] ?? $usuario['nombres_aprendiz'] ?? 'Aprendiz');
                    $documento = (string) ($multa['documento'] ?? $usuario['documento'] ?? '');
                    $correo = (string) ($multa['correo_apre'] ?? $usuario['correo_apre'] ?? '');
                    $serial = (string) ($multa['serial_pc'] ?? '');
                    $horasNormales = (int) $multa['h_normales'];
                    $horasFds = (int) $multa['h_fds'];
                    $totalMulta = (float) $multa['total_multa'];
                    $fecha = !empty($multa['fecha_gen'])
                        ? date('d/m/Y H:i', strtotime((string) $multa['fecha_gen']))
                        : '—';
                ?>
                <tr>
                    <td>
                        <strong>#<?= (int) $multa['id_multa'] ?></strong>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($nombre) ?></strong>
                        <?php if ($documento !== ''): ?>
                        <div class="text-muted-soft small"><?= htmlspecialchars($documento) ?></div>
                        <?php endif; ?>
                        <?php if ($correo !== ''): ?>
                        <div class="text-muted-soft small"><?= htmlspecialchars($correo) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong>#<?= (int) $multa['id_prestamo'] ?></strong>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($serial !== '' ? $serial : '—') ?></strong>
                    </td>
                    <td>
                        <div class="small"><span class="text-muted-soft">Normales:</span> <?= $horasNormales ?> h</div>
                        <div class="small"><span class="text-muted-soft">Fin de semana:</span> <?= $horasFds ?> h</div>
                    </td>
                    <td>
                        <span class="text-danger fw-semibold">
                            $ <?= htmlspecialchars(number_format($totalMulta, 0, ',', '.')) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($fecha) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
