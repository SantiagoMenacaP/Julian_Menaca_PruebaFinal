<?php

class PrestamoController
{
    private Prestamo $model;
    private Usuario $usuarios;

    public function __construct(Prestamo $model, Usuario $usuarios)
    {
        $this->model = $model;
        $this->usuarios = $usuarios;
    }

    public function index()
    {
        $prestamos = $this->model->listar();
        require __DIR__ . '/../vistas/prestamos/index.php';
    }

    public function solicitar()
    {
        $documento = (string) ($_SESSION['documento'] ?? '');
        require __DIR__ . '/../vistas/prestamos/solicitar.php';
    }

    public function solicitarPost()
    {
        $documento = trim($_POST['documento'] ?? '');
        $documentoId = filter_var($documento, FILTER_VALIDATE_INT);
        $horas = filter_input(INPUT_POST, 'horas_soli', FILTER_VALIDATE_INT);
        $error = null;

        if ($documentoId === false || $documentoId < 1) {
            $error = 'Ingresa un número de documento válido.';
        } elseif ($horas === false || $horas === null || $horas < 1) {
            $error = 'Debes indicar una cantidad de horas válida.';
        } else {
            $usuario = $this->usuarios->obtenerPorDocumento((int) $documentoId);

            if (!$usuario) {
                $error = 'No existe un usuario registrado con ese documento.';
            } elseif ($usuario['estado_apre'] !== 'activo') {
                $error = 'El aprendiz no está activo.';
            } elseif (($usuario['rol'] ?? '') !== 'aprendiz') {
                $error = 'El usuario no tiene el rol de aprendiz.';
            } elseif ($this->model->tieneActivo((int) $documentoId)) {
                $error = 'El aprendiz ya tiene un préstamo activo o pendiente.';
            }
        }

        if ($error !== null) {
            require __DIR__ . '/../vistas/prestamos/solicitar.php';
            return;
        }

        try {
            $this->model->solicitarAutomatico((int) $documentoId, (int) $horas);
            header('Location: index.php?action=prestamos_solicitar&ok=1');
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
            $datos = $this->model->aprobar($id);
            $correoEnviado = $this->notificar($datos['correo'], $datos['nombre'], 'aprobado', $datos);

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
            $datos = $this->model->rechazar($id);
            $correoEnviado = $this->notificar($datos['correo'], $datos['nombre'], 'rechazado', $datos);

            header('Location: index.php?action=prestamos_index&ok=3&correo=' . ($correoEnviado ? 1 : 0));
            exit;
        } catch (Throwable $e) {
            header('Location: index.php?action=prestamos_index&ok=0');
            exit;
        }
    }

    public function eliminar()
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            header('Location: index.php?action=prestamos_index');
            exit;
        }

        try {
            $this->model->eliminar($id);
            header('Location: index.php?action=prestamos_index&ok=4');
            exit;
        } catch (Throwable $e) {
            header('Location: index.php?action=prestamos_index&ok=6');
            exit;
        }
    }

    public function devolver()
    {
        $documentoRaw = trim((string) ($_GET['documento'] ?? ($_SESSION['documento'] ?? '')));
        $busquedaSolicitada = array_key_exists('documento', $_GET);
        $prestamos = [];
        $usuario = null;
        $error = null;

        if ($busquedaSolicitada) {
            $documento = filter_var($documentoRaw, FILTER_VALIDATE_INT);

            if ($documentoRaw === '') {
                $error = 'Ingresa el número de documento del aprendiz.';
            } elseif ($documento === false || $documento < 1) {
                $error = 'Ingresa un número de documento válido.';
            } else {
                $usuario = $this->usuarios->obtenerPorDocumento((int) $documento);

                if (!$usuario) {
                    $error = 'No existe un usuario registrado con ese documento.';
                } else {
                    $prestamos = $this->model->listarAprobadosPorUsuario((int) $documento);
                }
            }
        }

        require __DIR__ . '/../vistas/prestamos/devolver.php';
    }

    public function devolverPost()
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $documento = filter_input(INPUT_POST, 'documento', FILTER_VALIDATE_INT);
        $destino = 'index.php?action=prestamos_devolver';

        if ($documento) {
            $destino .= '&documento=' . (int) $documento;
        }

        if (!$id || !$documento) {
            header('Location: ' . $destino . '&ok=0');
            exit;
        }

        try {
            $this->model->devolver($id, (int) $documento);
            header('Location: ' . $destino . '&ok=5');
            exit;
        } catch (Throwable $e) {
            header('Location: ' . $destino . '&ok=0');
            exit;
        }
    }

    private function notificar(string $correo, string $nombre, string $decision, array $prestamo): bool
    {
        try {
            notificarDecision($correo, $nombre, $decision, $prestamo);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}
