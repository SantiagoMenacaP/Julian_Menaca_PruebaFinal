<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$ok = $_GET['ok'] ?? '';
?>

<div class="page-header">
    <div>
        <h1>Equipos</h1>
        <p class="text-muted mb-0">Administra los equipos registrados y consulta su estado actual.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=equipos_crear" class="btn btn-success">Crear equipo</a>
        <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
    </div>
</div>

<?php if ($ok === '1'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Equipo creado correctamente.
</div>
<?php elseif ($ok === '2'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Equipo actualizado correctamente.
</div>
<?php elseif ($ok === '4'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Equipo eliminado correctamente.
</div>
<?php elseif ($ok === '0'): ?>
<div class="alert alert-danger alert-auto" role="alert">
    No se pudo eliminar el equipo. Verifica que no tenga préstamos asociados.
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Listado de equipos</span>
        <span class="text-muted-soft small"><?= count($equipos) ?> equipo(s)</span>
    </div>

    <?php if (empty($equipos)): ?>
    <div class="empty-state m-3">
        <h2 class="h5 mb-2">No hay equipos registrados</h2>
        <p class="mb-0">Crea el primer equipo para comenzar a gestionar préstamos.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Serial</th>
                    <th>Tipo</th>
                    <th>Marca y modelo</th>
                    <th>Ambiente</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($equipos as $equipo): ?>
                <?php
                    $serial = (string) $equipo['serial_pc'];
                    $estado = (string) $equipo['estado_pc'];
                ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($serial) ?></strong>
                    </td>
                    <td><?= htmlspecialchars($equipo['nom_tipo_pc']) ?></td>
                    <td>
                        <strong><?= htmlspecialchars($equipo['marca_pc']) ?></strong>
                        <div class="text-muted-soft small"><?= htmlspecialchars($equipo['model_pc']) ?></div>
                    </td>
                    <td><?= htmlspecialchars($equipo['nom_ambiente']) ?></td>
                    <td>
                        <span class="badge-estado estado-<?= htmlspecialchars($estado) ?>">
                            <?= htmlspecialchars(ucfirst($estado)) ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <a href="index.php?action=equipos_editar&serial=<?= rawurlencode($serial) ?>"
                               class="btn btn-outline-primary btn-sm">
                                Editar
                            </a>

                            <?php if ($estado === 'prestado'): ?>
                            <span class="btn btn-outline-secondary btn-sm disabled" aria-disabled="true">
                                En préstamo
                            </span>
                            <?php else: ?>
                            <a href="index.php?action=equipos_eliminar&serial=<?= rawurlencode($serial) ?>"
                               class="btn btn-outline-danger btn-sm"
                               data-confirm="¿Eliminar el equipo <?= htmlspecialchars($serial) ?>? Esta acción no se puede deshacer.">
                                Eliminar
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
