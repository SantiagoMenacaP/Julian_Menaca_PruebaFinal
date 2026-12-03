<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$ok = $_GET['ok'] ?? '';
$cantidadImportada = (int) ($_GET['n'] ?? 0);
?>

<div class="page-header">
    <div>
        <h1>Usuarios</h1>
        <p class="text-muted mb-0">Los aprendices solo se crean mediante la importación de un archivo CSV.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=usuarios_importar" class="btn btn-success">Importar CSV</a>
        <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
    </div>
</div>

<?php if ($ok === '3'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Se importaron <?= $cantidadImportada ?> usuario(s) correctamente.
</div>
<?php elseif ($ok === '2'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Usuario actualizado correctamente.
</div>
<?php elseif ($ok === '4'): ?>
<div class="alert alert-success alert-auto" role="alert">
    Usuario eliminado correctamente.
</div>
<?php elseif ($ok === '0'): ?>
<div class="alert alert-danger alert-auto" role="alert">
    No se pudo eliminar el usuario. Verifica que no tenga préstamos asociados.
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Listado de usuarios</span>
        <span class="text-muted-soft small"><?= count($usuarios) ?> usuario(s)</span>
    </div>

    <?php if (empty($usuarios)): ?>
    <div class="empty-state m-3">
        <h2 class="h5 mb-2">No hay usuarios registrados</h2>
        <p class="mb-0">Importa un archivo CSV para comenzar a registrar aprendices.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Documento</th>
                    <th>Aprendiz</th>
                    <th>Contacto</th>
                    <th>Formación</th>
                    <th>Estado</th>
                    <th>Multas</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $usuario): ?>
                <?php
                    $totalMultas = (float) ($usuario['total_multas'] ?? 0);
                    $estado = (string) ($usuario['estado_apre'] ?? '');
                ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars((string) $usuario['documento']) ?></strong>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($usuario['nombres_aprendiz']) ?></strong>
                        <div class="text-muted-soft small"><?= htmlspecialchars(ucfirst((string) ($usuario['rol'] ?? 'aprendiz'))) ?></div>
                    </td>
                    <td>
                        <div><?= htmlspecialchars($usuario['correo_apre']) ?></div>
                        <div class="text-muted-soft small">
                            <?= htmlspecialchars($usuario['tel_apre'] ?: 'Sin teléfono') ?>
                        </div>
                    </td>
                    <td>
                        <?php if (!empty($usuario['ficha'])): ?>
                        <strong><?= htmlspecialchars((string) $usuario['ficha']) ?></strong>
                        <div class="text-muted-soft small">
                            <?= htmlspecialchars($usuario['formacion'] ?? 'Sin formación') ?>
                        </div>
                        <?php else: ?>
                        <span class="text-muted-soft">Sin ficha</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($estado === 'activo'): ?>
                        <span class="badge-estado estado-disponible">Activo</span>
                        <?php else: ?>
                        <span class="badge-estado estado-inactivo">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="index.php?action=multas_index&documento=<?= (int) $usuario['documento'] ?>"
                           class="text-decoration-none"
                           title="Ver detalle de multas">
                            <?php if ($totalMultas > 0): ?>
                            <span class="text-danger fw-semibold">
                                $ <?= htmlspecialchars(number_format($totalMultas, 0, ',', '.')) ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted-soft">Sin multas</span>
                            <?php endif; ?>
                            <span class="d-block text-muted-soft small">Ver detalle</span>
                        </a>
                    </td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <a href="index.php?action=usuarios_editar&documento=<?= (int) $usuario['documento'] ?>"
                               class="btn btn-outline-primary btn-sm">
                                Editar
                            </a>
                            <a href="index.php?action=usuarios_eliminar&documento=<?= (int) $usuario['documento'] ?>"
                               class="btn btn-outline-danger btn-sm"
                               data-confirm="¿Eliminar al usuario <?= htmlspecialchars($usuario['nombres_aprendiz']) ?>? Esta acción no se puede deshacer.">
                                Eliminar
                            </a>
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
