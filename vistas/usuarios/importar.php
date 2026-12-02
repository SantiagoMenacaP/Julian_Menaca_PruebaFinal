<?php require_once __DIR__ . '/../header.php'; ?>

<?php
$error = $error ?? '';
?>

<div class="page-header">
    <div>
        <h1>Importar usuarios</h1>
        <p class="text-muted mb-0">Los aprendices se registran únicamente mediante un archivo CSV.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=usuarios_index" class="btn btn-outline-primary">Volver al listado</a>
        <a href="index.php?action=menu" class="btn btn-outline-secondary">Volver al menú</a>
    </div>
</div>

<?php if ($error !== ''): ?>
<div class="alert alert-danger" role="alert">
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body p-4">
                <form method="post"
                      action="index.php?action=usuarios_importar_post"
                      enctype="multipart/form-data"
                      data-loading>
                    <div class="mb-4">
                        <label for="csv" class="form-label">Archivo CSV</label>
                        <input type="file"
                               class="form-control"
                               id="csv"
                               name="csv"
                               accept=".csv,text/csv"
                               required>
                        <div class="form-text">
                            Tamaño máximo: 2 MB. El archivo debe estar codificado en UTF-8.
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-success">Importar usuarios</button>
                        <a href="index.php?action=usuarios_index" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">Ejemplo de archivo</div>
            <div class="card-body">
                <pre class="mb-0"><code>documento,nombres_aprendiz,correo_apre,contrasena,tel_apre,ficha
1105465660,Ana Pérez,ana.perez@example.com,clave123,3001234567,3311947</code></pre>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Columnas del CSV</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-3">
                        <thead>
                            <tr>
                                <th>Columna</th>
                                <th>Requerida</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>documento</code></td>
                                <td>Sí</td>
                            </tr>
                            <tr>
                                <td><code>nombres_aprendiz</code></td>
                                <td>Sí</td>
                            </tr>
                            <tr>
                                <td><code>correo_apre</code></td>
                                <td>Sí</td>
                            </tr>
                            <tr>
                                <td><code>contrasena</code></td>
                                <td>Sí</td>
                            </tr>
                            <tr>
                                <td><code>tel_apre</code></td>
                                <td>No</td>
                            </tr>
                            <tr>
                                <td><code>ficha</code></td>
                                <td>No</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <ul class="mb-0 ps-3">
                    <li class="mb-2">La primera fila debe contener los nombres de las columnas.</li>
                    <li class="mb-2">Los documentos y correos no pueden estar repetidos.</li>
                    <li class="mb-2">La contraseña debe tener al menos 6 caracteres.</li>
                    <li class="mb-2">Si se indica una ficha, debe existir previamente en la tabla <code>formacion</code>.</li>
                    <li>Si una fila presenta un error, no se importa ninguna fila del archivo.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../footer.php'; ?>
