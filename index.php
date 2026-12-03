<?php
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/mailer.php';
require_once __DIR__ . '/models/Usuario.php';
require_once __DIR__ . '/models/Equipo.php';
require_once __DIR__ . '/models/Prestamo.php';
require_once __DIR__ . '/models/ColaEspera.php';
require_once __DIR__ . '/models/Multa.php';
require_once __DIR__ . '/models/Catalogo.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UsuarioController.php';
require_once __DIR__ . '/controllers/EquipoController.php';
require_once __DIR__ . '/controllers/PrestamoController.php';
require_once __DIR__ . '/controllers/MultaController.php';

$pdo = (new Database())->conectar();

$usuarioModel  = new Usuario($pdo);
$equiposModel  = new Equipo($pdo);
$colaModel     = new ColaEspera($pdo);
$multasModel   = new Multa($pdo);
$catalogosModel = new Catalogo($pdo);
$prestamoModel = new Prestamo($pdo, $equiposModel, $colaModel);

$authController      = new AuthController($usuarioModel);
$usuariosController  = new UsuarioController($usuarioModel, $multasModel, $catalogosModel);
$equiposController   = new EquipoController($equiposModel, $catalogosModel);
$prestamosController = new PrestamoController($prestamoModel, $usuarioModel, $colaModel);
$multasController    = new MultaController($multasModel, $usuarioModel);

$action = $_GET['action'] ?? 'login';

$publicas = ['login', 'login_post'];

if (!isset($_SESSION['usuario_id']) && !in_array($action, $publicas, true)) {
    header('Location: index.php?action=login');
    exit;
}

if (isset($_SESSION['usuario_id']) && ($_SESSION['rol'] ?? '') !== 'aprendiz') {
    session_destroy();
    header('Location: index.php?action=login');
    exit;
}

switch ($action) {
    case 'login':
        $authController->login();
        break;
    case 'login_post':
        $authController->loginPost();
        break;
    case 'logout':
        $authController->logout();
        break;

    case 'usuarios_index':
        $usuariosController->index();
        break;
    case 'usuarios_importar':
        $usuariosController->importar();
        break;
    case 'usuarios_importar_post':
        $usuariosController->importarPost();
        break;
    case 'usuarios_editar':
        $usuariosController->editar();
        break;
    case 'usuarios_eliminar':
        $usuariosController->eliminar();
        break;

    case 'multas_index':
        $multasController->index();
        break;

    case 'equipos_index':
        $equiposController->index();
        break;
    case 'equipos_crear':
        $equiposController->crear();
        break;
    case 'equipos_editar':
        $equiposController->editar();
        break;
    case 'equipos_eliminar':
        $equiposController->eliminar();
        break;

    case 'prestamos_index':
        $prestamosController->index();
        break;
    case 'prestamos_solicitar':
        $prestamosController->solicitar();
        break;
    case 'prestamos_solicitar_post':
        $prestamosController->solicitarPost();
        break;
    case 'prestamos_aprobar':
        $prestamosController->aprobar();
        break;
    case 'prestamos_rechazar':
        $prestamosController->rechazar();
        break;
    case 'prestamos_devolver':
        $prestamosController->devolver();
        break;
    case 'prestamos_devolver_post':
        $prestamosController->devolverPost();
        break;

    default:
        require_once __DIR__ . '/vistas/menu.php';
}
