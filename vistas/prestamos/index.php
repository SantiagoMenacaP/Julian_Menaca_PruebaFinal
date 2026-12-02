<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$ok = $_GET['ok'] ?? '';
$correo = $_GET['correo'] ?? '';
$turnos = [1 => 'Mañana', 2 => 'Tarde', 3 => 'Noche'];
?>

<div class="page-header">
    <div>
        <h1>Préstamos</h1>
        <p class="text-muted mb-0">Consulta los préstamos, aprueba o rechaza solicitudes y revisa la cola de espera.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=prestamos_solicitar" class="btn btn-success">Solicitar préstamo</a>
        <a href="index.php?action=prestamos_devolver" class="btn btn-warning">Devolver préstamo</a>
        <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
    </div>
</div>

<?php if ($ok === '2'): ?>
    <?php if ($correo === '1'): ?>
    <div class="alert alert-success alert-auto" role="alert">
        Préstamo aprobado correctamente. Se envió la notificación al correo del aprendiz.
    </div>
    <?php else: ?>
    <div class="alert alert-warning alert-auto" role="alert">
        Préstamo aprobado correctamente, pero no se pudo enviar el correo de notificación.
    </div>
    <?php endif; ?>
<?php elseif ($ok === '3'): ?>
    <?php if ($correo === '1'): ?>
    <div class="alert alert-success alert-auto" role="alert">
        Préstamo rechazado correctamente. Se envió la notificación al correo del aprendiz.
    </div>
    <?php else: ?>
    <div class="alert alert-warning alert-auto" role="alert">
        Préstamo rechazado correctamente, pero no se pudo enviar el correo de notificación.
    </div>
    <?php endif; ?>
<?php elseif ($ok === '5'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Préstamo devuelto correctamente. El equipo volvió a estar disponible.
</div>
<?php elseif ($ok === '0'): ?>
<div class="alert alert-danger alert-auto" role="alert">
    No se pudo procesar el préstamo. Inténtalo nuevamente.
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Historial de préstamos</span>
        <span class="text-muted-soft small"><?= count($prestamos) ?> registro(s)</span>
    </div>

    <?php if (empty($prestamos)): ?>
    <div class="empty-state m-3">
        <h2 class="h5 mb-2">No hay préstamos registrados</h2>
        <p class="mb-0">Cuando se solicite un préstamo, aparecerá en esta lista.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Préstamo</th>
                    <th>Aprendiz</th>
                    <th>Equipo</th>
                    <th>Fechas</th>
                    <th>Horas</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prestamos as $prestamo): ?>
                <?php
                    $estado = (string) ($prestamo['estado_nombre'] ?? '');
                    $fechaPrestamo = !empty($prestamo['fecha_prestamo'])
                        ? date('d/m/Y H:i', strtotime((string) $prestamo['fecha_prestamo']))
                        : '—';
                    $fechaLimite = !empty($prestamo['fecha_limite'])
                        ? date('d/m/Y H:i', strtotime((string) $prestamo['fecha_limite']))
                        : '—';
                    $fechaDevolucion = !empty($prestamo['fecha_devolucion'])
                        ? date('d/m/Y H:i', strtotime((string) $prestamo['fecha_devolucion']))
                        : null;
                    $turno = $prestamo['turno'] !== null
                        ? ($turnos[(int) $prestamo['turno']] ?? 'Turno ' . (int) $prestamo['turno'])
                        : 'Sin turno';
                ?>
                <tr>
                    <td>
                        <strong>#<?= (int) $prestamo['id_prestamo'] ?></strong>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($prestamo['nombres_aprendiz']) ?></strong>
                        <div class="text-muted-soft small"><?= htmlspecialchars((string) $prestamo['documento']) ?></div>
                        <div class="text-muted-soft small"><?= htmlspecialchars($prestamo['correo_apre']) ?></div>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($prestamo['serial_pc']) ?></strong>
                        <div class="text-muted-soft small">
                            <?= htmlspecialchars(trim(($prestamo['marca_pc'] ?? '') . ' ' . ($prestamo['model_pc'] ?? ''))) ?>
                        </div>
                    </td>
                    <td>
                        <div class="small"><span class="text-muted-soft">Prestado:</span> <?= htmlspecialchars($fechaPrestamo) ?></div>
                        <div class="small"><span class="text-muted-soft">Límite:</span> <?= htmlspecialchars($fechaLimite) ?></div>
                        <?php if ($fechaDevolucion !== null): ?>
                        <div class="small"><span class="text-muted-soft">Devuelto:</span> <?= htmlspecialchars($fechaDevolucion) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= (int) $prestamo['horas_soli'] ?> h</strong>
                        <div class="text-muted-soft small"><?= htmlspecialchars($turno) ?></div>
                    </td>
                    <td>
                        <span class="badge-estado estado-<?= htmlspecialchars(strtolower($estado)) ?>">
                            <?= htmlspecialchars(ucfirst($estado)) ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <?php if ($estado === 'pendiente'): ?>
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <a href="index.php?action=prestamos_aprobar&id=<?= (int) $prestamo['id_prestamo'] ?>"
                               class="btn btn-success btn-sm"
                               data-confirm="¿Aprobar el préstamo #<?= (int) $prestamo['id_prestamo'] ?> de <?= htmlspecialchars($prestamo['nombres_aprendiz']) ?>?">
                                Aprobar
                            </a>
                            <a href="index.php?action=prestamos_rechazar&id=<?= (int) $prestamo['id_prestamo'] ?>"
                               class="btn btn-outline-danger btn-sm"
                               data-confirm="¿Rechazar el préstamo #<?= (int) $prestamo['id_prestamo'] ?> de <?= htmlspecialchars($prestamo['nombres_aprendiz']) ?>?">
                                Rechazar
                            </a>
                        </div>
                        <?php else: ?>
                        <span class="text-muted-soft small">Sin acciones pendientes</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Cola de espera</span>
        <span class="text-muted-soft small"><?= count($cola) ?> aprendiz(ces)</span>
    </div>

    <?php if (empty($cola)): ?>
    <div class="empty-state m-3">
        <h2 class="h5 mb-2">No hay aprendices en espera</h2>
        <p class="mb-0">La cola aparecerá cuando no haya equipos disponibles.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Turno de espera</th>
                    <th>Aprendiz</th>
                    <th>Equipo</th>
                    <th>Solicitado</th>
                    <th>Aviso</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cola as $espera): ?>
                <?php
                    $fechaSolicitud = !empty($espera['fecha_soli'])
                        ? date('d/m/Y H:i', strtotime((string) $espera['fecha_soli']))
                        : '—';
                    $fechaAviso = !empty($espera['fecha_aviso'])
                        ? date('d/m/Y H:i', strtotime((string) $espera['fecha_aviso']))
                        : null;
                ?>
                <tr>
                    <td><strong>#<?= (int) $espera['id_cola'] ?></strong></td>
                    <td>
                        <strong><?= htmlspecialchars($espera['nombres_aprendiz']) ?></strong>
                        <div class="text-muted-soft small"><?= htmlspecialchars((string) $espera['documento']) ?></div>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($espera['serial_pc']) ?></strong>
                        <div class="text-muted-soft small">
                            <?= htmlspecialchars(trim(($espera['marca_pc'] ?? '') . ' ' . ($espera['model_pc'] ?? ''))) ?>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($fechaSolicitud) ?></td>
                    <td>
                        <?php if ($fechaAviso !== null): ?>
                        <span class="badge-estado estado-aprobado">Avisado</span>
                        <div class="text-muted-soft small mt-1"><?= htmlspecialchars($fechaAviso) ?></div>
                        <?php else: ?>
                        <span class="badge-estado estado-pendiente">En espera</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
