<?php

class PrestamoController
{
    private Prestamo $model;
    private Usuario $usuarios;
    private ColaEspera $cola;

    public function __construct(Prestamo $model, Usuario $usuarios, ColaEspera $cola)
    {
        $this->model = $model;
        $this->usuarios = $usuarios;
        $this->cola = $cola;
    }

    public function index()
    {
        $prestamos = $this->model->listar();
        $cola = $this->cola->listar();
        require __DIR__ . '/../vistas/prestamos/index.php';
    }

    public function solicitar()
    {
        $documento = (int) ($_SESSION['usuario_id'] ?? 0);

        if ($this->model->tieneActivo($documento)) {
            $error = 'Ya tienes un préstamo activo o pendiente.';
        }

        require __DIR__ . '/../vistas/prestamos/solicitar.php';
    }

    public function solicitarPost()
    {
        $documento = (int) ($_SESSION['usuario_id'] ?? 0);
        $horas = filter_input(INPUT_POST, 'horas_soli', FILTER_VALIDATE_INT);
        $turno = filter_input(INPUT_POST, 'turno', FILTER_VALIDATE_INT);
        $turno = ($turno === false || $turno === null) ? null : (int) $turno;

        if ($horas === false || $horas === null || $horas < 1) {
            $error = 'Debes indicar una cantidad de horas válida.';
            require __DIR__ . '/../vistas/prestamos/solicitar.php';
            return;
        }

        try {
            $resultado = $this->model->solicitarAutomatico($documento, (int) $horas, $turno);
            header('Location: index.php?action=prestamos_index&ok=' . ($resultado === 'en_cola' ? 4 : 1));
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
            require __DIR__ . '/../vistas/prestamos/solicitar.php';
        }
    }

    public function aprobar()
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            header('Location: index.php?action=prestamos_index');
            exit;
        }

        try {
            $prestamo = $this->model->obtenerPorId($id);
            $datos = $this->model->aprobar($id);
            $equipo = $prestamo ? trim($prestamo['marca_pc'] . ' ' . $prestamo['model_pc']) : null;
            $correoEnviado = $this->notificar($datos['correo'], $datos['nombre'], 'aprobado', $equipo);

            header('Location: index.php?action=prestamos_index&ok=2&correo=' . ($correoEnviado ? 1 : 0));
            exit;
        } catch (Throwable $e) {
            header('Location: index.php?action=prestamos_index&ok=0');
            exit;
        }
    }

    public function rechazar()
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            header('Location: index.php?action=prestamos_index');
            exit;
        }

        try {
            $prestamo = $this->model->obtenerPorId($id);
            $datos = $this->model->rechazar($id);
            $equipo = $prestamo ? trim($prestamo['marca_pc'] . ' ' . $prestamo['model_pc']) : null;
            $correoEnviado = $this->notificar($datos['correo'], $datos['nombre'], 'rechazado', $equipo);

            header('Location: index.php?action=prestamos_index&ok=3&correo=' . ($correoEnviado ? 1 : 0));
            exit;
        } catch (Throwable $e) {
            header('Location: index.php?action=prestamos_index&ok=0');
            exit;
        }
    }

    public function devolver()
    {
        $documento = (int) ($_SESSION['usuario_id'] ?? 0);
        $prestamos = $this->model->listarAprobadosPorUsuario($documento);
        require __DIR__ . '/../vistas/prestamos/devolver.php';
    }

    public function devolverPost()
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $documento = (int) ($_SESSION['usuario_id'] ?? 0);

        if (!$id) {
            header('Location: index.php?action=prestamos_devolver');
            exit;
        }

        try {
            $this->model->devolver($id, $documento);
            header('Location: index.php?action=prestamos_index&ok=5');
            exit;
        } catch (Throwable $e) {
            header('Location: index.php?action=prestamos_devolver&ok=0');
            exit;
        }
    }

    private function notificar(string $correo, string $nombre, string $decision, ?string $equipo): bool
    {
        try {
            notificarDecision($correo, $nombre, $decision, $equipo);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}
