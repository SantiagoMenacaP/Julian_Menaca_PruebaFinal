<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistema de Préstamo de Equipos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>
    <nav class="navbar navbar-dark bg-primary mb-4">
        <div class="container d-flex justify-content-between">
            <a class="navbar-brand" href="index.php?action=menu">Sistema de Préstamo de Equipos</a>
            <?php if (isset($_SESSION['usuario_nombre'])): ?>
            <span class="text-white">
                <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>
                (<?= htmlspecialchars($_SESSION['rol'] ?? 'aprendiz') ?>)
                &nbsp;|&nbsp;
                <a class="text-white" href="index.php?action=logout">Salir</a>
            </span>
            <?php endif; ?>
        </div>
    </nav>
    <main class="container">
